(function () {
  function normalizeType(type) {
    return ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
  }

  window.showAuthNotice = function showAuthNotice(targetId, type, message) {
    const element = document.getElementById(targetId);
    if (!element) {
      return;
    }

    const safeType = normalizeType(type);
    element.className = `auth-notice ${safeType} show`;
    element.textContent = message || '';
  };

  window.clearAuthNotice = function clearAuthNotice(targetId) {
    const element = document.getElementById(targetId);
    if (!element) {
      return;
    }

    element.className = 'auth-notice';
    element.textContent = '';
  };
})();
