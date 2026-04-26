document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('signupForm');
  const submitBtn = form.querySelector('button[type="submit"]');
  const defaultSubmitText = submitBtn ? submitBtn.textContent : 'Sign Up';

function setSignupLoading(isLoading) {
  if (!submitBtn) return;

  submitBtn.disabled = isLoading;
  submitBtn.textContent = isLoading ? 'Signing Up...' : defaultSubmitText;

  if (isLoading) {
    submitBtn.style.backgroundColor = '#999';
    submitBtn.style.cursor = 'not-allowed';
    submitBtn.style.opacity = '0.8';
  } else {
    submitBtn.style.backgroundColor = '';
    submitBtn.style.cursor = '';
    submitBtn.style.opacity = '';
  }
}

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    if (submitBtn && submitBtn.disabled) {
      return;
    }

    clearAuthNotice('message');
    setSignupLoading(true);
    let shouldRestoreButton = true;

    const formData = new FormData(form);
 
    try {
      const res = await fetch('../backend/signup.php', {
        method: 'POST',
        body: formData
      });

      const data = await res.json();

      if (data.status === 'otp_sent') {
        shouldRestoreButton = false;
        showAuthNotice('message', 'success', data.message || 'OTP sent to your email. Redirecting...');
        setTimeout(() => {
          window.location.href = '/prototype1/html/verify.html';
        }, 1000);
      } else if (data.status === 'error') {
        showAuthNotice('message', 'error', data.message || 'Signup failed.');
      } else {
        showAuthNotice('message', 'error', 'Unexpected server response.');
      }
    } catch (error) {
      showAuthNotice('message', 'error', 'Connection error. Please try again.');
    } finally {
      if (shouldRestoreButton) {
        setSignupLoading(false);
      }
    }
  });
});
