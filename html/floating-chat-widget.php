<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id'])) {
    return;
}
$floatingChatUserId = (int) $_SESSION['user_id'];
?>
<link rel="stylesheet" href="../assets/css/floating-chat.css">
<div id="floating-chat-root" class="floating-chat-root">
    <div id="floating-chat-window" class="floating-chat-window" role="dialog" aria-label="H.O.P.E. Chat">
        <div class="floating-chat-header">
            <div class="floating-chat-header-left">
                <button type="button" id="floating-chat-back" class="floating-chat-back" aria-label="Back to contacts" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </button>
                <div class="floating-chat-title-wrap">
                    <h3 id="floating-chat-title" class="floating-chat-title">Messages</h3>
                    <p id="floating-chat-subtitle" class="floating-chat-subtitle">H.O.P.E. Support Chat</p>
                </div>
            </div>
            <button type="button" id="floating-chat-close" class="floating-chat-close" aria-label="Close chat">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="floating-chat-body">
            <div id="floating-chat-contacts" class="floating-chat-contacts">
                <p class="floating-chat-empty">Loading contacts...</p>
            </div>

            <div id="floating-chat-thread" class="floating-chat-thread" hidden>
                <div id="floating-chat-messages" class="floating-chat-messages"></div>
                <div id="floating-chat-status" class="floating-chat-status" role="status" aria-live="polite"></div>
                <form id="floating-chat-form" class="floating-chat-form" method="POST" action="chat-message.php">
                    <input type="hidden" id="floating-chat-sender-id" name="sender_id" value="<?= $floatingChatUserId ?>">
                    <input type="hidden" id="floating-chat-receiver-id" name="receiver_id" value="">
                    <textarea id="floating-chat-input" name="typemessage" placeholder="Type a message..." maxlength="5000" required></textarea>
                    <button type="submit" id="floating-chat-send" class="floating-chat-send">Send</button>
                </form>
            </div>
        </div>
    </div>

    <button type="button" id="floating-chat-fab" class="floating-chat-fab" aria-label="Open chat" aria-expanded="false" aria-controls="floating-chat-window">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
        <span id="floating-chat-badge" class="floating-chat-badge" hidden>0</span>
    </button>
</div>
<script src="../assets/js/floating-chat.js" defer></script>
