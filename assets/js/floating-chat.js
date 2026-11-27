(() => {
  const root = document.getElementById("floating-chat-root");
  if (!root) return;

  const fab = document.getElementById("floating-chat-fab");
  const badge = document.getElementById("floating-chat-badge");
  const win = document.getElementById("floating-chat-window");
  const closeBtn = document.getElementById("floating-chat-close");
  const backBtn = document.getElementById("floating-chat-back");
  const titleEl = document.getElementById("floating-chat-title");
  const subtitleEl = document.getElementById("floating-chat-subtitle");
  const contactsView = document.getElementById("floating-chat-contacts");
  const threadView = document.getElementById("floating-chat-thread");
  const messagesEl = document.getElementById("floating-chat-messages");
  const statusEl = document.getElementById("floating-chat-status");
  const form = document.getElementById("floating-chat-form");
  const input = document.getElementById("floating-chat-input");
  const sendBtn = document.getElementById("floating-chat-send");
  const senderInput = document.getElementById("floating-chat-sender-id");
  const receiverInput = document.getElementById("floating-chat-receiver-id");

  let isOpen = false;
  let activeContact = null;
  let sending = false;
  let lastMessagesHtml = "";

  const setStatus = (msg) => {
    if (statusEl) statusEl.textContent = msg || "";
  };

  const escapeHtml = (str) =>
    String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");

  const updateBadge = (count) => {
    if (!badge) return;
    if (count > 0) {
      badge.textContent = count > 99 ? "99+" : String(count);
      badge.hidden = false;
    } else {
      badge.textContent = "0";
      badge.hidden = true;
    }
  };

  const renderContacts = (contacts) => {
    if (!contactsView) return;
    if (!contacts || contacts.length === 0) {
      contactsView.innerHTML =
        '<p class="floating-chat-empty">No contacts available right now.</p>';
      return;
    }

    contactsView.innerHTML = contacts
      .map((c) => {
        const initials = escapeHtml((c.name || "U").charAt(0).toUpperCase());
        const avatarHtml = c.avatar
          ? `<img src="${escapeHtml(c.avatar)}" alt="${escapeHtml(c.name)}">`
          : initials;
        const unreadHtml =
          c.unread_count > 0
            ? `<span class="floating-chat-contact-unread">${c.unread_count > 99 ? "99+" : c.unread_count}</span>`
            : "";
        const statusClass = c.online ? "online" : "";
        const statusText = c.online ? "Active" : "Offline";
        return `
          <button type="button" class="floating-chat-contact-item" data-user-id="${c.user_id}" data-user-name="${escapeHtml(c.name)}" data-user-online="${c.online ? "1" : "0"}">
            <span class="floating-chat-contact-avatar">${avatarHtml}</span>
            <span class="floating-chat-contact-info">
              <span class="floating-chat-contact-name">${escapeHtml(c.name)}</span>
              <span class="floating-chat-contact-meta">
                <span class="floating-chat-status-dot ${statusClass}"></span>
                <span>${statusText} &bull; ${escapeHtml(c.user_type || "Member")}</span>
              </span>
            </span>
            ${unreadHtml}
          </button>
        `;
      })
      .join("");
  };

  const pollWidgetData = async () => {
    try {
      const res = await fetch("chat-widget-data.php", { cache: "no-store" });
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok) return;
      if (senderInput && data.user_id) {
        senderInput.value = String(data.user_id);
      }
      updateBadge(Number(data.unread_total || 0));
      renderContacts(data.contacts || []);
    } catch (_err) {
      // Silent retry on next poll
    }
  };

  const refreshMessages = async () => {
    if (!isOpen || !activeContact || !messagesEl) return;
    try {
      const res = await fetch(
        `display.php?user_id=${encodeURIComponent(activeContact.id)}`,
        { cache: "no-store" }
      );
      if (!res.ok) throw new Error("Failed");
      const html = await res.text();
      const content =
        html.trim() ||
        '<p class="floating-chat-empty">No messages yet. Say hello!</p>';
      if (content !== lastMessagesHtml) {
        lastMessagesHtml = content;
        messagesEl.innerHTML = content;
        messagesEl.scrollTop = 0;
      }
    } catch (_err) {
      setStatus("Messages could not refresh. Retrying shortly.");
    }
  };

  const openContactList = () => {
    activeContact = null;
    lastMessagesHtml = "";
    if (backBtn) backBtn.hidden = true;
    if (titleEl) titleEl.textContent = "Messages";
    if (subtitleEl) subtitleEl.textContent = "H.O.P.E. Support Chat";
    if (contactsView) contactsView.hidden = false;
    if (threadView) threadView.hidden = true;
    setStatus("");
    pollWidgetData();
  };

  const openConversation = async (id, name, online) => {
    activeContact = { id, name, online };
    lastMessagesHtml = "";
    if (receiverInput) receiverInput.value = String(id);
    if (backBtn) backBtn.hidden = false;
    if (titleEl) titleEl.textContent = name;
    if (subtitleEl) subtitleEl.textContent = online ? "Active now" : "Offline";
    if (contactsView) contactsView.hidden = true;
    if (threadView) threadView.hidden = false;
    if (messagesEl) {
      messagesEl.innerHTML = '<p class="floating-chat-empty">Loading messages...</p>';
    }
    setStatus("");
    await refreshMessages();
    await pollWidgetData();
    if (input) input.focus();
  };

  const toggleWindow = (forceOpen) => {
    isOpen = typeof forceOpen === "boolean" ? forceOpen : !isOpen;
    if (win) win.classList.toggle("is-open", isOpen);
    if (fab) fab.setAttribute("aria-expanded", isOpen ? "true" : "false");
    if (isOpen) {
      if (activeContact) {
        refreshMessages();
      } else {
        pollWidgetData();
      }
    }
  };

  if (fab) {
    fab.addEventListener("click", () => toggleWindow());
  }
  if (closeBtn) {
    closeBtn.addEventListener("click", () => toggleWindow(false));
  }
  if (backBtn) {
    backBtn.addEventListener("click", openContactList);
  }

  if (contactsView) {
    contactsView.addEventListener("click", (event) => {
      const btn = event.target.closest(".floating-chat-contact-item");
      if (!btn) return;
      const id = Number(btn.dataset.userId || 0);
      const name = btn.dataset.userName || "Conversation";
      const online = btn.dataset.userOnline === "1";
      if (id > 0) openConversation(id, name, online);
    });
  }

  // Allow any [data-open-chat] button/card on dashboards to open the floating widget
  document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-open-chat]");
    if (!trigger) return;
    event.preventDefault();
    toggleWindow(true);
  });

  if (form) {
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (sending || !activeContact || !input || !input.value.trim()) return;

      sending = true;
      if (sendBtn) sendBtn.disabled = true;
      setStatus("Sending...");

      try {
        const res = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json",
          },
          cache: "no-store",
        });
        if (!res.ok) throw new Error("Send failed");
        const data = await res.json();
        if (!data.ok) throw new Error("Not saved");
        input.value = "";
        setStatus("Message sent.");
        await refreshMessages();
      } catch (_err) {
        setStatus("Message could not be sent. Please try again.");
      } finally {
        sending = false;
        if (sendBtn) sendBtn.disabled = false;
      }
    });
  }

  if (input && form) {
    input.addEventListener("keydown", (event) => {
      if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        form.requestSubmit();
      }
    });
  }

  pollWidgetData();
  window.setInterval(() => {
    pollWidgetData();
    if (isOpen && activeContact) {
      refreshMessages();
    }
  }, 2500);
})();
