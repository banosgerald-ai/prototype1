document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('loginForm');
  const emailInput = document.getElementById('email');
  const passwordInput = document.getElementById('password');
  const submitButton = document.getElementById('loginSubmitButton');
  let isSubmitting = false;

  function setLoadingState(active, notice) {
    isSubmitting = active;
    emailInput.disabled = active;
    passwordInput.disabled = active;
    submitButton.disabled = active;
    submitButton.classList.toggle('is-loading', active);
    submitButton.textContent = active ? 'Signing In' : 'Login';

    if (active && notice) {
      showAuthNotice('message', 'info', notice);
    }
  }

  document.querySelectorAll('.toggle-password').forEach(icon => {
    icon.addEventListener('click', () => {
      const input = document.getElementById(icon.dataset.target);
      input.type = input.type === 'password' ? 'text' : 'password';
      icon.textContent = input.type === 'text' ? '' : '';
    });
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();

    if (isSubmitting) {
      return;
    }

    const email = emailInput.value.trim();
    const password = passwordInput.value.trim();

    if (!email || !password) {
      showAuthNotice('message', 'error', 'All fields are required.');
      return;
    }

    setLoadingState(true, 'Signing you in. Judge access can take a few seconds, so please wait.');

    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);

    fetch('../backend/login.php', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      setLoadingState(false);
      showAuthNotice('message', data.status === 'success' ? 'success' : 'error', data.message || 'Login failed.');

      if (data.status === 'success') {
        setLoadingState(true, data.temporary_password_required
          ? 'Temporary password accepted. Redirecting to password change...'
          : 'Login successful. Redirecting to your dashboard...');
        setTimeout(() => {
          if (data.redirect_url) {
            window.location.href = data.redirect_url;
            return;
          }

          if (data.temporary_password_required) {
            window.location.href = 'change-password.php';
            return;
          }

          if (data.role === 'super_admin') {
            window.location.href = '../superadmin/dashboard.php';
            return;
          }

          if (data.role === 'judge') {
            window.location.href = '../judge/dashboard.php';
            return;
          }

          window.location.href = 'organizer-dashboard.php';
        }, 600);
      }
    })
    .catch(() => {
      setLoadingState(false);
      showAuthNotice('message', 'error', 'Connection error. Please try again.');
    });
  });
});
