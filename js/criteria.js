const urlParams = new URLSearchParams(window.location.search);
const PAGEANT_ID = urlParams.get("pageant_id");
const FROM_DASHBOARD = urlParams.get("from") === "dashboard";

const qualificationSettings = document.getElementById("qualificationSettings");
const createRoundBtn = document.getElementById("createRoundBtn");
const finishBtn = document.getElementById("finishSetupBtn");
const roundContainer = document.getElementById("roundContainer");

let roundList = document.getElementById("roundList");
let statusText = document.getElementById("criteriaStatus");
let rounds = [];

if (roundContainer && !statusText) {
  statusText = document.createElement("p");
  statusText.id = "criteriaStatus";
  roundContainer.prepend(statusText);
}

if (roundContainer && !roundList) {
  roundList = document.createElement("div");
  roundList.id = "roundList";
  roundContainer.appendChild(roundList);
}

if (finishBtn && FROM_DASHBOARD) {
  finishBtn.textContent = "Save and Return to Dashboard";
}

function getHighestRoundOrder() {
  return rounds.reduce((max, round) => Math.max(max, Number(round.round_order)), 0);
}

function hasIncompleteRound() {
  return rounds.some(round => Number(round.total_percentage) !== 100);
}

function updateStatus() {
  if (!statusText) return;

  if (rounds.length === 0) {
    statusText.textContent = "No rounds created yet.";
    return;
  }

  const incomplete = rounds.filter(round => Number(round.total_percentage) !== 100).length;

  if (incomplete > 0) {
    statusText.textContent = `${incomplete} round(s) still need to reach 100% before setup can be finished.`;
  } else {
    statusText.textContent = FROM_DASHBOARD
      ? "All changes are saved automatically. You can return to the dashboard anytime."
      : "All rounds are complete. You can finish setup or keep editing criteria.";
  }
}

function renderRounds() {
  if (!roundList) return;

  roundList.innerHTML = "";

  if (rounds.length === 0) {
    updateStatus();
    return;
  }

  rounds.forEach(round => {
    const total = Number(round.total_percentage);
    const isComplete = total === 100;
    const criteriaItems = round.criteria.map(criteria => `
      <li class="criteria-item">
        <span>${criteria.name} - ${Number(criteria.percentage)}%</span>
        <button type="button" class="delete-btn" onclick="deleteCriteria(${criteria.id})">Delete</button>
      </li>
    `).join("");

    const roundBox = document.createElement("div");
    roundBox.className = "round-box";
    roundBox.innerHTML = `
     <div class="round-header">
    <h3>
        ${round.name}
        (Total: <span id="total_${round.id}">${total}</span>%)
    </h3>

    <div class="round-actions">
        <span class="round-badge ${isComplete ? "complete" : "incomplete"}">
            ${isComplete ? "Complete" : `Remaining ${100 - total}%`}
        </span>

        <button
            type="button"
            class="delete-btn"
            onclick="deleteRound(${round.id})"
        >
            Delete Round
        </button>
    </div>
</div>

      <div class="criteria-form-row">
        <input type="text" id="name_${round.id}" placeholder="Criteria Name" ${isComplete ? "disabled" : ""}>
        <input type="number" id="percent_${round.id}" placeholder="Percent" min="1" max="100" ${isComplete ? "disabled" : ""}>
        <button type="button" onclick="addCriteria(${round.id})" ${isComplete ? "disabled" : ""}>Add Criteria</button>
      </div>

      <ul id="list_${round.id}" class="criteria-list">
        ${criteriaItems || '<li class="empty-criteria">No criteria yet for this round.</li>'}
      </ul>
      <div class="qualification-inside">
    <label class="form-label">
        Number of contestants qualified for Round ${Number(round.round_order) + 1}
    </label>

  <input
    type="number"
    class="form-control qualified-count-input"
    data-round-id="${round.id}"
    min="1"
    placeholder="Enter Top N"
    value="${round.qualified_count || ''}"
    onchange="saveRoundQualifiedCount(${round.id}, this.value)"
>
</div>
    `;


    roundList.appendChild(roundBox);
  });

  updateStatus();
}

async function loadRounds() {
  if (!PAGEANT_ID) {
    alert("Pageant ID missing.");
    return;
  }

  try {
    const res = await fetch(`../backend/get_rounds_criteria.php?pageant_id=${PAGEANT_ID}`);
    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to load criteria.");
      return;
    }

    rounds = data.rounds || [];
    renderRounds();
  } catch (error) {
    console.error(error);
    alert("Failed to load criteria.");
  }
}

createRoundBtn?.addEventListener("click", async () => {
  if (qualificationSettings) {
    qualificationSettings.classList.add("show");
  }
  if (hasIncompleteRound()) {
    alert("Finish incomplete rounds first. Each round must total 100%.");
    return;
  }

  const nextRoundOrder = getHighestRoundOrder() + 1;
  const formData = new FormData();
  formData.append("pageant_id", PAGEANT_ID);
  formData.append("round_number", nextRoundOrder);
  formData.append("round_name", `Round ${nextRoundOrder}`);

  try {
    const res = await fetch("../backend/add_round.php", {
      method: "POST",
      body: formData
    });
    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to create round.");
      return;
    }

    await loadRounds();
  } catch (error) {
    console.error(error);
    alert("Failed to create round.");
  }
});

async function addCriteria(roundId) {
  const round = rounds.find(item => Number(item.id) === Number(roundId));
  if (!round) {
    alert("Round not found.");
    return;
  }

  const nameInput = document.getElementById(`name_${roundId}`);
  const percentInput = document.getElementById(`percent_${roundId}`);

  const name = nameInput.value.trim();
  const percent = parseInt(percentInput.value, 10);
  const currentTotal = Number(round.total_percentage);

  if (!name || !percent) {
    alert("Fill criteria fields.");
    return;
  }

  if (currentTotal + percent > 100) {
    alert(`Cannot exceed 100%. Current total is ${currentTotal}%.`);
    return;
  }

  const formData = new FormData();
  formData.append("round_id", roundId);
  formData.append("name", name);
  formData.append("percentage", percent);

  try {
    const res = await fetch("../backend/add_criteria.php", {
      method: "POST",
      body: formData
    });
    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to add criteria.");
      return;
    }

    await loadRounds();
  } catch (error) {
    console.error(error);
    alert("Failed to add criteria.");
  }
}

async function deleteCriteria(criteriaId) {
  if (!confirm("Delete this criteria?")) return;

  try {
    const res = await fetch(`../backend/delete_criteria.php?id=${criteriaId}`);
    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to delete criteria.");
      return;
    }

    await loadRounds();
  } catch (error) {
    console.error(error);
    alert("Failed to delete criteria.");
  }
}

finishBtn?.addEventListener("click", async () => {
  if (FROM_DASHBOARD) {
    window.location.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
    return;
  }

  if (rounds.length === 0) {
    alert("Create at least one round before finishing setup.");
    return;
  }

  if (hasIncompleteRound()) {
    alert("Every round must total 100% before you can finish setup.");
    return;
  }

  const invalidRound = rounds.find((round, index) => {
    const isLastRound = index === rounds.length - 1;
    return !isLastRound && (!Number.isInteger(Number(round.qualified_count)) || Number(round.qualified_count) < 1);
  });

  if (invalidRound) {
    alert(`Please set how many contestants qualify from ${invalidRound.name} before finishing setup.`);
    return;
  }

  window.location.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}&setup=done`;
});

async function deleteRound(roundId) {
  if (!confirm("Delete this round and all its criteria?")) return;

  try {
    const res = await fetch(`../backend/delete_round.php?id=${roundId}`);
    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to delete round.");
      return;
    }

    await loadRounds();

  } catch (error) {
    console.error(error);
    alert("Failed to delete round.");
  }
}
async function saveRoundQualifiedCount(roundId, value) {
  const qualifiedCount = parseInt(value, 10);

  if (!qualifiedCount || qualifiedCount < 1) {
    return;
  }

  const formData = new FormData();
  formData.append("round_id", roundId);
  formData.append("qualified_count", qualifiedCount);

  try {
    const res = await fetch("../backend/save_round_qualified_count.php", {
      method: "POST",
      body: formData
    });

    const data = await res.json();

    if (!data.success) {
      alert(data.message || "Failed to save qualified count.");
      return;
    }

    const targetRound = rounds.find(round => Number(round.id) === Number(roundId));
    if (targetRound) {
      targetRound.qualified_count = qualifiedCount;
    }

  } catch (error) {
    console.error(error);
    alert("Failed to save qualified count.");
  }
}
document.addEventListener("DOMContentLoaded", loadRounds);
