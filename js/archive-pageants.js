const archivedPageantsList = document.getElementById("archivedPageantsList");

function escapeArchiveHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function loadArchivedPageants() {
  if (!archivedPageantsList) return;

  fetch("../backend/get_archived_pageants.php")
    .then(res => res.json())
    .then(data => {
      archivedPageantsList.innerHTML = "";

      if (!data.success || !Array.isArray(data.pageants) || data.pageants.length === 0) {
        archivedPageantsList.innerHTML = `<div class="archive-empty">No archived pageants found.</div>`;
        return;
      }

      data.pageants.forEach(pageant => {
        archivedPageantsList.innerHTML += `
          <div class="archive-row">
            <div class="archive-name">${escapeArchiveHtml(pageant.title)}</div>
            <div>
              <button type="button" class="restore-btn" onclick="restorePageant(${pageant.id})">Restore</button>
            </div>
          </div>
        `;
      });
    })
    .catch(error => {
      console.error("Error loading archived pageants:", error);
      archivedPageantsList.innerHTML = `<div class="archive-empty">Failed to load archived pageants.</div>`;
    });
}

function restorePageant(id) {
  if (!confirm("Restore this pageant to the main Manage Pageants list?")) return;

  fetch("../backend/restore_pageant.php?id=" + id)
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        alert(data.message || "Failed to restore pageant.");
        return;
      }

      loadArchivedPageants();
    })
    .catch(error => {
      console.error("Error restoring pageant:", error);
      alert("Failed to restore pageant.");
    });
}

loadArchivedPageants();
