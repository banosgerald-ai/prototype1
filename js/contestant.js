const contestantForm = document.getElementById("contestantForm");
const contestantTableBody = document.getElementById("contestantTableBody");
const nextStepBtn = document.getElementById("nextStepBtn");
const backBtn = document.getElementById("backBtn");
const contestantPhotoInput = document.getElementById("contestantPhoto");

function escapeHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function updatePrimaryButton(contestantCount) {
    if (FROM_DASHBOARD) {
        nextStepBtn.disabled = false;
        nextStepBtn.textContent = "Save and Return to Dashboard";
        return;
    }

    nextStepBtn.disabled = contestantCount < 1;
    nextStepBtn.textContent = "Next: Judges Setup";
}

function goBack() {
    if (FROM_DASHBOARD) {
        window.location.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
        return;
    }

    window.location.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
}

document.addEventListener("DOMContentLoaded", function () {
    if (!PAGEANT_ID) {
        alert("Pageant ID missing");
        return;
    }

    backBtn.textContent = FROM_DASHBOARD ? "Back to Dashboard" : "Back to Dashboard";
    loadContestants();
});

function loadContestants() {
fetch(`../backend/get_all_contestants.php?pageant_id=${PAGEANT_ID}`)
    .then(res => res.json())
    .then(data => {
        contestantTableBody.innerHTML = "";

        if (!data.success || data.contestants.length === 0) {
            contestantTableBody.innerHTML = `
                <tr>
                    <td colspan="7">No contestants yet.</td>
                </tr>`;

            updatePrimaryButton(0);
            return;
        }

        data.contestants.forEach(c => {
            const photoCell = c.photo_url
                ? `<img src="${escapeHtml(c.photo_url)}" alt="${escapeHtml(c.full_name)}" class="contestant-thumb">`
                : `<div class="thumb-placeholder">No photo</div>`;

            contestantTableBody.innerHTML += `
                <tr>
                    <td>${c.contestant_number}</td>
                    <td>${photoCell}</td>
                    <td>${escapeHtml(c.full_name)}</td>
                    <td>${escapeHtml(c.nickname ?? "")}</td>
                    <td>${escapeHtml(c.age ?? "")}</td>
                    <td>${escapeHtml(c.representing ?? "")}</td>
                    <td>
                        <button onclick="deleteContestant(${c.id})">Delete</button>
                    </td>
                </tr>
            `;
        });

        updatePrimaryButton(data.contestants.length);
    })
    .catch(() => {
        alert("Failed to load contestants.");
        updatePrimaryButton(0);
    });
}

contestantForm.addEventListener("submit", function(e){
    e.preventDefault();

    const contestantNumberInput = document.getElementById("contestantNumber");
    const contestantNumber = Number.parseInt(contestantNumberInput.value, 10);

    if (!Number.isInteger(contestantNumber) || contestantNumber < 1) {
        alert("Contestant number must be 1 or higher.");
        contestantNumberInput.focus();
        return;
    }

    const formData = new FormData();
    formData.append("pageant_id", PAGEANT_ID);
    formData.append("contestant_number", contestantNumberInput.value.trim());
    formData.append("full_name", document.getElementById("fullName").value.trim());
    formData.append("nickname", document.getElementById("nickname").value.trim());
    formData.append("age", document.getElementById("age").value.trim());
    formData.append("representing", document.getElementById("representing").value.trim());
    formData.append("hometown", document.getElementById("hometown").value.trim());
    formData.append("talent", document.getElementById("talent").value.trim());
    formData.append("advocacy", document.getElementById("advocacy").value.trim());
    formData.append("biography", document.getElementById("biography").value.trim());

    if (contestantPhotoInput?.files?.[0]) {
        formData.append("photo", contestantPhotoInput.files[0]);
    }

    fetch("../backend/add_contestant.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            contestantForm.reset();
            if (contestantPhotoInput) {
                contestantPhotoInput.value = "";
            }
            loadContestants();
        } else {
            alert(data.message || "Failed to add contestant.");
        }
    })
    .catch(() => {
        alert("Server error while adding contestant.");
    });
});

function deleteContestant(id) {
    if (!confirm("Delete this contestant?")) return;

    fetch(`../backend/delete_contestant.php?id=${id}`)
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadContestants();
        } else {
            alert(data.message);
        }
    });
}

backBtn.addEventListener("click", goBack);

nextStepBtn.addEventListener("click", () => {
    if (FROM_DASHBOARD) {
        window.location.href = `pageant-dashboard.php?pageant_id=${PAGEANT_ID}`;
        return;
    }

    window.location.href = `judges-setup.html?pageant_id=${PAGEANT_ID}`;
});
