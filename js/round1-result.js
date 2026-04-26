// ================= LOAD SCORES =================
const scores = JSON.parse(localStorage.getItem("round1Scores")) || [];
const resultsTable = document.getElementById("resultsTable");
const confirmBtn = document.getElementById("confirmBtn");
const topNInput = document.getElementById("topN");

// SORT DESCENDING
scores.sort((a, b) => b.totalScore - a.totalScore);

// RENDER RESULTS
scores.forEach((s, index) => {
  resultsTable.innerHTML += `
    <tr>
      <td>${index + 1}</td>
      <td>#${s.contestant.number} - ${s.contestant.name}</td>
      <td>${s.totalScore}</td>
    </tr>
  `;
});

// ENABLE BUTTON WHEN VALID INPUT
topNInput.addEventListener("input", () => {
  const value = Number(topNInput.value);
  confirmBtn.disabled = value < 1 || value > scores.length;
});

// CONFIRM TOP N
confirmBtn.addEventListener("click", () => {
  const topN = Number(topNInput.value);

  const qualified = scores
    .slice(0, topN)
    .map(s => s.contestant);

  // SAVE QUALIFIED FOR ROUND 2
  localStorage.setItem("round2Contestants", JSON.stringify(qualified));

  // LOCK ROUND 1
  localStorage.setItem("round1Status", "COMPLETED");

  // GO TO NEXT ROUND SETUP
  window.location.href = "criteria-setup-round2.html";
});
