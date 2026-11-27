(() => {
  const search = document.getElementById("user-prefix-filter");
  const role = document.getElementById("user-role-filter");
  const items = Array.from(document.querySelectorAll("[data-user-name][data-user-role]"));
  if (!search || !role || items.length === 0) return;

  const applyFilters = () => {
    const query = search.value.toLowerCase().trim();
    const selectedRole = role.value.toLowerCase();

    items.forEach((item) => {
      const name = (item.dataset.userName || "").toLowerCase();
      const userRole = (item.dataset.userRole || "").toLowerCase();
      item.hidden = !(name.startsWith(query) && (!selectedRole || userRole === selectedRole));
    });
  };

  search.addEventListener("input", applyFilters);
  role.addEventListener("change", applyFilters);
})();
