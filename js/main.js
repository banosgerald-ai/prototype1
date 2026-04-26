// Get input value
function getValue(id) {
  const el = document.getElementById(id);
  return el ? el.value.trim() : "";
}

// Simple alert
function showMessage(msg) {
  alert(msg);
}
document.addEventListener("DOMContentLoaded", function () {
  const menuBtn = document.getElementById("menuBtn");
  const sidebar = document.querySelector(".sidebar");

  if (menuBtn && sidebar) {
    menuBtn.addEventListener("click", function () {
      sidebar.classList.toggle("active");
    });
  }
});
