document.getElementById("contestantForm")?.addEventListener("submit", function (e) {
  e.preventDefault();
  showMessage("Contestant added");
});

document.getElementById("criteriaForm")?.addEventListener("submit", function (e) {
  e.preventDefault();
  showMessage("Criteria added");
});
