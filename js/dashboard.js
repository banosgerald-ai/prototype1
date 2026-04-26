document.addEventListener("DOMContentLoaded", () => {
  const menuBtn = document.getElementById("menuBtn");
  const sidebar = document.querySelector(".sidebar");
  const recentPageantsList = document.getElementById("recentPageantsList");
  const statPageants = document.getElementById("statPageants");
  const statJudges = document.getElementById("statJudges");
  const statContestants = document.getElementById("statContestants");
  const createPageantCard = document.getElementById("createPageantCard");
  const managePageantsCard = document.getElementById("managePageantsCard");
  const pageantsCard = document.getElementById("pageantsCard");
  const judgesCard = document.getElementById("judgesCard");
  const contestantsCard = document.getElementById("contestantsCard");
  const notificationBell = document.getElementById("notificationBell");
  const notificationPanel = document.getElementById("notificationPanel");
  const notificationCount = document.getElementById("notificationCount");
  const notificationList = document.getElementById("notificationList");
  const markAllNotificationsRead = document.getElementById("markAllNotificationsRead");

  menuBtn?.addEventListener("click", () => {
    sidebar?.classList.toggle("hidden");
  });

  createPageantCard?.addEventListener("click", () => {
    window.location.href = "../html/create-pageant.html";
  });

  managePageantsCard?.addEventListener("click", () => {
    window.location.href = "../html/manage-pageants.html";
  });

  pageantsCard?.addEventListener("click", () => {
    window.location.href = "../html/manage-pageants.html";
  });

  judgesCard?.addEventListener("click", () => {
    window.location.href = "../html/manage-pageants.html";
  });

  contestantsCard?.addEventListener("click", () => {
    window.location.href = "../html/manage-pageants.html";
  });

  const isOrganizerDashboard = !!(statPageants && statJudges && statContestants);

  if (!isOrganizerDashboard) {
    return;
  }

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function updateNotificationCount(count) {
    if (!notificationCount) {
      return;
    }

    const nextCount = Number(count) || 0;
    notificationCount.textContent = nextCount > 99 ? "99+" : String(nextCount);
    notificationCount.classList.toggle("is-empty", nextCount < 1);
  }

  function renderNotifications(notifications) {
    if (!notificationList) {
      return;
    }

    if (!Array.isArray(notifications) || notifications.length === 0) {
      notificationList.innerHTML = '<div class="notification-empty">No notifications yet.</div>';
      return;
    }

    notificationList.innerHTML = notifications.map(item => {
      const link = item.link_url
        ? `<a href="${escapeHtml(item.link_url)}" class="notification-link" data-notification-id="${item.id}">Open</a>`
        : "";

      return `
        <div class="notification-item ${Number(item.is_read) === 1 ? "is-read" : ""}">
          <div class="notification-item-main">
            <strong>${escapeHtml(item.title)}</strong>
            <p>${escapeHtml(item.message)}</p>
            <span>${escapeHtml(item.created_at)}</span>
          </div>
          <div class="notification-actions">
            ${link}
            ${Number(item.is_read) === 1 ? "" : `<button type="button" data-notification-id="${item.id}">Read</button>`}
          </div>
        </div>
      `;
    }).join("");
  }

  function loadNotifications() {
    if (!notificationList) {
      return;
    }

    fetch("../backend/get_organizer_notifications.php")
      .then(res => res.json())
      .then(data => {
        if (!data.success) {
          notificationList.innerHTML = '<div class="notification-empty">Notifications unavailable.</div>';
          return;
        }

        updateNotificationCount(data.unread_count);
        renderNotifications(data.notifications);
      })
      .catch(() => {
        notificationList.innerHTML = '<div class="notification-empty">Notifications unavailable.</div>';
      });
  }

  function markNotificationRead(notificationId = 0) {
    return fetch("../backend/mark_organizer_notification_read.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ notification_id: notificationId })
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          updateNotificationCount(data.unread_count);
          loadNotifications();
        }
      });
  }

  notificationBell?.addEventListener("click", () => {
    notificationPanel?.classList.toggle("show");
  });

  document.addEventListener("click", (event) => {
    if (!notificationPanel || !notificationBell) {
      return;
    }

    if (!notificationPanel.contains(event.target) && !notificationBell.contains(event.target)) {
      notificationPanel.classList.remove("show");
    }
  });

  notificationList?.addEventListener("click", (event) => {
    const readButton = event.target.closest("button[data-notification-id]");
    const link = event.target.closest("a[data-notification-id]");

    if (readButton) {
      markNotificationRead(Number(readButton.dataset.notificationId) || 0);
      return;
    }

    if (link) {
      markNotificationRead(Number(link.dataset.notificationId) || 0);
    }
  });

  markAllNotificationsRead?.addEventListener("click", () => {
    markNotificationRead(0);
  });

  fetch("../backend/get_organizer_dashboard.php")
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        alert(data.message || "Failed to load dashboard data.");
        return;
      }

      statPageants.textContent = data.stats.pageants;
      statJudges.textContent = data.stats.judges;
      statContestants.textContent = data.stats.contestants;

      if (!recentPageantsList) {
        return;
      }

      if (!data.recent_pageants || data.recent_pageants.length === 0) {
        recentPageantsList.innerHTML = "<p>No pageants created yet.</p>";
        return;
      }

      recentPageantsList.innerHTML = data.recent_pageants.map(pageant => `
        <div class="recent-pageant-item" onclick="window.location.href='../html/pageant-dashboard.php?pageant_id=${pageant.id}'">
          <strong>${pageant.title}</strong>
          <span>${pageant.event_date} • ${pageant.location}</span>
        </div>
      `).join("");
    })
    .catch(error => {
      console.error(error);
      alert("Failed to load dashboard data.");
    });

  loadNotifications();
  setInterval(loadNotifications, 45000);
});

