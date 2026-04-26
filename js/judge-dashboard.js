document.addEventListener("DOMContentLoaded", () => {
  const menuBtn = document.querySelector("[data-judge-sidebar-toggle]");
  const sidebar = document.querySelector("[data-judge-sidebar]");

  if (!menuBtn || !sidebar) {
    return;
  }

  menuBtn.addEventListener("click", () => {
    sidebar.classList.toggle("show");
  });
});
