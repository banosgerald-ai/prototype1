// ================= ROUND-AWARE RESULTS =================

// GET CURRENT ROUND
let currentRound = Number(localStorage.getItem("currentRound"));
document.getElementById("roundNum").textContent = currentRound;

// STORAGE KEYS
const scoresKey = `round${currentRound}Scores`;
const nextContestantKey = `round${currentRound + 1}Contestants`;

// ELEMENTS
const resultsTable = document.getElementById("resultsTable");
const topNInput = document.getElementById("topN");
const confirmBtn = document.getElementById("confirmBtn");

// LOAD SCORES
let scores = JSON.parse(localStorage.getItem(scoresKey)) || [];

// SORT BY SCORE (DESC)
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

// ENABLE BUTTON WHEN VALID TOP N
topNInput.addEventListener("input", () => {
  const value = Number(topNInput.value);
  confirmBtn.disabled = value < 1 || value > scores.length;
});

// CONFIRM ADVANCEMENT
confirmBtn.addEventListener("click", () => {
  const topN = Number(topNInput.value);

  const qualified = scores
    .slice(0, topN)
    .map(s => s.contestant);

  // SAVE QUALIFIED CONTESTANTS FOR NEXT ROUND
  localStorage.setItem(nextContestantKey, JSON.stringify(qualified));

  // ADVANCE ROUND
  currentRound++;
  localStorage.setItem("currentRound", currentRound);

  // GO TO CRITERIA SETUP FOR NEXT ROUND
  window.location.href = "criteria-setup.html";
});
