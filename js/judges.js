const form = document.getElementById("judgeForm");
const tableBody = document.getElementById("judgeTableBody");
const nextBtn = document.getElementById("nextStepBtn");
const backBtn = document.getElementById("backBtn");
const submitBtn = form.querySelector('button[type="submit"]');

let judges = [];
let isSubmitting = false;

function updatePrimaryButton() {
  if (FROM_DASHBOARD) {
    nextBtn.disabled = false;
    nextBtn.textContent = "Save and Return to Dashboard";
    backBtn.textContent = "Back to Dashboard";
    return;
  }

  nextBtn.disabled = judges.length < 1;
  nextBtn.textContent = "Next: Criteria Setup";
  backBtn.textContent = "Back";
}

function setSubmitState(submitting) {
  isSubmitting = submitting;
  submitBtn.disabled = submitting;
  submitBtn.textContent = submitting ? "Saving..." : "Add Judge";
}

function goBack() {
  if (FROM_DASHBOARD) {
    window.location.href = `pageant-dashboard.php?pageant_id=${CURRENT_PAGEANT_ID}`;
    return;
  }

  window.location.href = `contestant-setup.html?pageant_id=${CURRENT_PAGEANT_ID}`;
}

document.addEventListener("DOMContentLoaded", () => {
  if (!CURRENT_PAGEANT_ID) {
    form.querySelectorAll("input, button").forEach(element => {
      element.disabled = true;
    });

    nextBtn.disabled = true;
    backBtn.disabled = true;
    alert("Pageant ID missing. Please open Judges Setup from a pageant so the judge can be linked to the correct event.");
    return;
  }

  loadJudges();
});

function loadJudges() {
  fetch(`../backend/get_judges.php?pageant_id=${CURRENT_PAGEANT_ID}`)
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        alert(data.message || "Failed to load judges.");
        return;
      }

      judges = Array.isArray(data.judges) ? data.judges : [];
      render();
      updatePrimaryButton();
    })
    .catch(err => {
      console.error(err);
      alert("Failed to load judges.");
    });
}

form.addEventListener("submit", e => {
  e.preventDefault();

  if (isSubmitting) {
    return;
  }

  const name = document.getElementById("judgeName").value.trim();
  const email = document.getElementById("judgeEmail").value.trim();

  if (!CURRENT_PAGEANT_ID) {
    alert("Pageant ID missing. Reopen this page from the pageant dashboard and try again.");
    return;
  }

  if (!name) {
    alert("Judge name is required.");
    return;
  }

  const formData = new FormData();
  formData.append("name", name);
  formData.append("email", email);
  formData.append("pageant_id", CURRENT_PAGEANT_ID);

  setSubmitState(true);

  fetch("../backend/add_judge.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const baseMessage = data.already_assigned
        ? (data.message || "Judge is already assigned to this pageant.")
        : (data.message || "Judge saved successfully.");

      if (email) {
        alert(`${baseMessage}\n\nLogin email: ${email}\nGenerated password: ${data.temp_password}`);
      } else {
        alert(`${baseMessage}\n\nNo login email is saved for this judge yet, so they cannot sign in until you assign one.\nTemporary password: ${data.temp_password}`);
      }

      loadJudges();
      form.reset();
    } else {
      alert(data.message || "Failed to save judge.");
    }
  })
  .catch(err => {
    console.error(err);
    alert("Server error.");
  })
  .finally(() => {
    setSubmitState(false);
  });
});

function render() {
  tableBody.innerHTML = "";

  if (judges.length === 0) {
    tableBody.innerHTML = `
      <tr>
        <td colspan="3">No judges assigned yet.</td>
      </tr>
    `;
    return;
  }

  judges.forEach((j, i) => {
    const safeName = JSON.stringify(j.name);
    const safeEmail = JSON.stringify(j.email || "");

    tableBody.innerHTML += `
      <tr>
        <td>${j.name}</td>
        <td>${j.email || "-"}</td>
        <td>
          <button onclick='resetPassword(${j.id}, ${safeName}, ${safeEmail})'>Reset Password</button>
          <button onclick="removeJudge(${i}, ${j.id})">Remove</button>
        </td>
      </tr>
    `;
  });
}

function resetPassword(judgeId, name, email) {
  if (!confirm(`Reset password for ${name}? This will generate a new password.`)) return;

  const formData = new FormData();
  formData.append("judge_id", judgeId);
  formData.append("pageant_id", CURRENT_PAGEANT_ID);

  fetch("../backend/reset_judge_password.php", {
    method: "POST",
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const loginEmail = data.email || email || "(no email saved)";
      const emailNote = data.email
        ? (data.email_sent ? "A copy was also sent by email." : "Email sending was skipped or failed.")
        : "No email is saved for this judge, so they cannot sign in until an email/login identifier is assigned.";

      alert(
        "Password reset successful.\n\n" +
        "Judge: " + name + "\n" +
        "Login email: " + loginEmail + "\n" +
        "New Password: " + data.new_password + "\n\n" +
        emailNote
      );
    } else {
      alert(data.message);
    }
  })
  .catch(err => {
    console.error(err);
    alert("Server error.");
  });
}

function removeJudge(index, judgeId) {
  if (!confirm("Remove this judge from this pageant?")) return;

  fetch(`../backend/delete_judge.php?id=${judgeId}&pageant_id=${CURRENT_PAGEANT_ID}`)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        loadJudges();
      } else {
        alert(data.message);
      }
    })
    .catch(err => {
      console.error(err);
      alert("Server error.");
    });
}

backBtn.addEventListener("click", goBack);

nextBtn.addEventListener("click", () => {
  if (FROM_DASHBOARD) {
    window.location.href = `pageant-dashboard.php?pageant_id=${CURRENT_PAGEANT_ID}`;
    return;
  }

  window.location.href = `criteria-setup.html?pageant_id=${CURRENT_PAGEANT_ID}`;
});
