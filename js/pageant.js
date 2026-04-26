// ================= GET URL PARAMS =================

const urlParams = new URLSearchParams(window.location.search);
const editPageantId = urlParams.get("pageant_id");
const form = document.getElementById("create-pageant-form");
const eventDateInput = document.getElementById("event-date");

/* NEW: submit button loading state */
const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
let defaultSubmitText = submitBtn
  ? submitBtn.textContent
  : "Create Pageant";


// ================= CREATE / EDIT FORM =================

if (form) {
  applyPageantDateLimit();

  if (editPageantId) {
    applyEditModeLabels();
    loadPageantData(editPageantId);
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    savePageant();
  });
}

function applyEditModeLabels() {
  document.title = "Edit Pageant";

  const pageTitle = document.querySelector(".pageant-header .title");
  if (pageTitle) {
    pageTitle.textContent = "Edit Pageant";
  }

  const subtitle = document.querySelector(".pageant-header .subtitle");
  if (subtitle) {
    subtitle.textContent = "Update the event identity, schedule, venue, or banner image for this pageant.";
  }

  const actionCopy = document.querySelector(".form-actions-copy p");
  if (actionCopy) {
    actionCopy.textContent = "Saving updates keeps this pageant ready for setup and management.";
  }

  if (submitBtn) {
    submitBtn.textContent = "Update Pageant";
    defaultSubmitText = "Update Pageant";
  }
}


/* NEW: loading + disabled UI */
function setPageantLoading(isLoading) {
  if (!submitBtn) return;

  submitBtn.disabled = isLoading;

  submitBtn.textContent = isLoading
    ? (editPageantId ? "Updating Pageant..." : "Creating Pageant...")
    : defaultSubmitText;

  if (isLoading) {
    submitBtn.style.backgroundColor = "#999";
    submitBtn.style.cursor = "not-allowed";
    submitBtn.style.opacity = "0.8";
  } else {
    submitBtn.style.backgroundColor = "";
    submitBtn.style.cursor = "";
    submitBtn.style.opacity = "";
  }
}


function getTodayIsoDate() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function applyPageantDateLimit() {
  if (!eventDateInput) {
    return;
  }

  eventDateInput.min = getTodayIsoDate();
}

function validatePageantForm() {
  const title = document.getElementById("pageant-name").value.trim();
  const eventDate = eventDateInput.value;
  const eventTime = document.getElementById("event-time").value;
  const location = document.getElementById("location").value.trim();
  const description = document.getElementById("description").value.trim();
  const today = getTodayIsoDate();

  if (!title || !eventDate || !eventTime || !location || !description) {
    alert("Please complete all required fields.");
    return false;
  }

  if (eventDate < today) {
    alert("Event date cannot be yesterday or any past date.");
    eventDateInput.focus();
    return false;
  }

  return true;
}


// ================= LOAD PAGEANT DATA FOR EDIT =================

function loadPageantData(id) {
  fetch("../backend/get_pageant.php?pageant_id=" + id)
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        alert("Failed to load pageant data");
        return;
      }

      const p = data.pageant;

      document.getElementById("pageant-name").value = p.title;
      document.getElementById("event-date").value = p.event_date;
      document.getElementById("event-time").value = p.event_time;
      document.getElementById("location").value = p.location;
      document.getElementById("description").value = p.description;

      applyPageantDateLimit();
    })
    .catch(err => {
      console.error("Load error:", err);
    });
}


// ================= SAVE PAGEANT (CREATE OR UPDATE) =================

function savePageant() {
  if (!validatePageantForm()) {
    return;
  }

  /* NEW: prevent spam clicking */
  if (submitBtn && submitBtn.disabled) {
    return;
  }

  setPageantLoading(true);

  const formData = new FormData();

  formData.append("title", document.getElementById("pageant-name").value.trim());
  formData.append("event_date", eventDateInput.value);
  formData.append("event_time", document.getElementById("event-time").value);
  formData.append("location", document.getElementById("location").value.trim());
  formData.append("description", document.getElementById("description").value.trim());

  const bannerInput = document.getElementById("banner");
  const bannerFile = bannerInput ? bannerInput.files[0] : null;

  if (bannerFile) {
    formData.append("banner", bannerFile);
  }

  let url = "../backend/create_pageant.php";

  if (editPageantId) {
    formData.append("id", editPageantId);
    url = "../backend/update_pageant.php";
  }

  fetch(url, {
    method: "POST",
    body: formData
  })
    .then(res => res.json())
    .then(data => {
      if (data.success) {

        /* NEW: success locked state */
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = editPageantId
            ? "Pageant Updated ✓"
            : "Pageant Created ✓";

          submitBtn.style.backgroundColor = "#28a745";
          submitBtn.style.cursor = "not-allowed";
          submitBtn.style.opacity = "1";
        }

        const msg = document.createElement("div");

        msg.innerText = editPageantId
          ? "Pageant updated successfully!"
          : "Pageant created successfully!";

        msg.style.position = "fixed";
        msg.style.top = "20px";
        msg.style.right = "20px";
        msg.style.background = "#2ecc71";
        msg.style.color = "white";
        msg.style.padding = "10px 15px";
        msg.style.borderRadius = "8px";
        msg.style.zIndex = "9999";

        document.body.appendChild(msg);

        setTimeout(() => {
          if (editPageantId) {
            window.location.href = "manage-pageants.html";
            return;
          }

          window.location.href =
            "contestant-setup.html?pageant_id=" + data.pageant_id;
        }, 1500);

      } else {
        /* restore button if failed */
        setPageantLoading(false);
        alert(data.message || "Failed to save pageant.");
      }
    })
    .catch(err => {
      console.error("Error:", err);

      /* restore button if server error */
      setPageantLoading(false);

      alert("Server error. Check console.");
    });
}


// ================= DISPLAY PAGEANTS =================

const tableBody = document.getElementById("pageantTableBody");

if (tableBody) {
  fetch("../backend/get_pageants.php")
    .then(res => res.json())
    .then(data => {
      tableBody.innerHTML = "";

      if (!data.success || data.pageants.length === 0) {
        tableBody.innerHTML = `
          <tr class="empty-row">
            <td colspan="5">
              No pageants created yet.
            </td>
          </tr>
        `;
        return;
      }

      data.pageants.forEach(p => {
        tableBody.innerHTML += `
          <tr>
            <td>
              ${p.banner ? `<img src="../${p.banner}" class="pageant-banner">` : "-"}
            </td>
            <td>${p.title}</td>
            <td>${p.event_date}</td>
            <td>${p.location}</td>
            <td>
              <div class="pageant-actions">
                <button class="dashboard-btn" onclick="openDashboard(${p.id})">
                  Open Dashboard
                </button>
                <button class="edit-btn" onclick="editPageant(${p.id})">
                  Edit
                </button>
                <button class="delete-btn" onclick="archivePageant(${p.id})">
                  Archive
                </button>
              </div>
            </td>
          </tr>
        `;
      });
    })
    .catch(err => {
      console.error("Error loading pageants:", err);
    });
}


// ================= OPEN DASHBOARD =================

function openDashboard(id) {
  window.location.href = "pageant-dashboard.php?pageant_id=" + id;
}


// ================= ARCHIVE PAGEANT =================

function archivePageant(id) {
  if (!confirm("Archive this pageant? You can restore it later from Archived Pageants.")) return;

  fetch("../backend/delete_pageant.php?id=" + id)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        location.reload();
      } else {
        alert(data.message);
      }
    });
}


// ================= EDIT PAGEANT =================

function editPageant(id) {
  window.location.href = "create-pageant.html?pageant_id=" + id;
}
