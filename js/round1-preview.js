const contestantList = document.getElementById("contestantList");
const judgeList = document.getElementById("judgeList");
const criteriaList = document.getElementById("criteriaList");
const criteriaTotal = document.getElementById("criteriaTotal");
const startBtn = document.getElementById("startRoundBtn");

// GET DATA (prototype storage)
const contestants = JSON.parse(localStorage.getItem("contestants")) || [];
const judges = JSON.parse(localStorage.getItem("judges")) || [];
const criteria = JSON.parse(localStorage.getItem("round1Criteria")) || [];

// RENDER CONTESTANTS
contestants.forEach(c => {
  contestantList.innerHTML += `
    <tr>
      <td>${c.number}</td>
      <td>${c.name}</td>
      <td>${c.representing || "-"}</td>
    </tr>
  `;
});

// RENDER JUDGES
judges.forEach(j => {
  judgeList.innerHTML += `<li>${j.name}</li>`;
});

// RENDER CRITERIA
let total = 0;
criteria.forEach(c => {
  total += Number(c.percent);
  criteriaList.innerHTML += `
    <tr>
      <td>${c.name}</td>
      <td>${c.percent}%</td>
    </tr>
  `;
});
criteriaTotal.textContent = total;

// VALIDATION BEFORE START
if (
  contestants.length >= 2 &&
  judges.length >= 1 &&
  criteria.length >= 1 &&
  total === 100
) {
  startBtn.disabled = false;
}

// START ROUND
startBtn.addEventListener("click", () => {
  localStorage.setItem("round1Status", "ONGOING");
  window.location.href = "judge-login.html";
});
