// ================= ROUND-AWARE JUDGE SCORING =================

// GET URL PARAMS
const urlParams = new URLSearchParams(window.location.search);
const PAGEANT_ID = urlParams.get("pageant_id");
const ROUND_ID = urlParams.get("round_id");

// GET CURRENT ROUND
const currentRound = Number(localStorage.getItem("currentRound")) || 1;
document.getElementById("roundNum").textContent = currentRound;

// STORAGE KEYS
const criteriaKey = `round${currentRound}Criteria`;
const scoresKey = `round${currentRound}Scores`;

// LOAD CRITERIA ONLY FROM LOCALSTORAGE
const criteria = JSON.parse(localStorage.getItem(criteriaKey)) || [];

// STATE
let contestants = [];
let currentIndex = 0;
let scores = [];

// ELEMENTS
const contestantInfo = document.getElementById("contestantInfo");
const criteriaInputs = document.getElementById("criteriaInputs");
const form = document.getElementById("scoreForm");
const nextBtn = document.getElementById("nextContestantBtn");


// ========================================
// FETCH CONTESTANTS FROM BACKEND
// ========================================

async function fetchContestants() {
  try {
    const res = await fetch(
      `../backend/get_contestants.php?pageant_id=${PAGEANT_ID}&round_id=${ROUND_ID}`
    );

    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to load contestants.");
      return;
    }

    contestants = data.contestants || [];

    if (contestants.length === 0) {
      contestantInfo.innerHTML = "No contestants available.";
      form.style.display = "none";
      nextBtn.style.display = "none";
      return;
    }

    loadContestant();

  } catch (error) {
    console.error(error);
    alert("Failed to load contestants.");
  }
}


// ========================================
// LOAD CURRENT CONTESTANT
// ========================================

function loadContestant() {
  const c = contestants[currentIndex];

  contestantInfo.innerHTML = `
    <strong>#${c.contestant_number}</strong> - ${c.full_name}
  `;

  criteriaInputs.innerHTML = "";

  criteria.forEach(cr => {
    criteriaInputs.innerHTML += `
      <div style="margin-bottom: 15px;">
        <label>
          ${cr.name} (${cr.percent}%)
        </label>
        <input
          type="number"
          min="0"
          max="100"
          required
          class="form-control"
        >
      </div>
    `;
  });

  nextBtn.disabled = true;
}


// ========================================
// SUBMIT SCORE
// ========================================

form.addEventListener("submit", e => {
  e.preventDefault();

  const inputs = criteriaInputs.querySelectorAll("input");
  let total = 0;

  inputs.forEach(input => {
    total += Number(input.value);
  });

  scores.push({
    contestant: contestants[currentIndex],
    totalScore: total
  });

  nextBtn.disabled = false;
  form.reset();
});


// ========================================
// NEXT CONTESTANT
// ========================================

nextBtn.addEventListener("click", () => {
  currentIndex++;

  if (currentIndex < contestants.length) {
    loadContestant();
  } else {
    // SAVE SCORES FOR THIS ROUND
    localStorage.setItem(scoresKey, JSON.stringify(scores));

    // GO TO RESULTS
    window.location.href = "round-results.html";
  }
});


// ========================================
// START
// ========================================

fetchContestants();