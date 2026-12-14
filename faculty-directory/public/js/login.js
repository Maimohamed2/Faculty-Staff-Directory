(async function () {
  const form = $('#login');
  $('#demo').hidden = !CONFIG.USE_MOCK;
  /* Also lets Laravel set the CSRF cookie before the first POST. */
  try { await Api.auth.me(); location.replace('dashboard.html'); } catch (e) {}

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(form));
    const errors = {};
    if (!data.username.trim()) errors.username = 'Enter your username.';
    if (!data.password) errors.password = 'Enter your password.';
    showErrors(form, errors);
    if (Object.keys(errors).length) return;
    const button = $('button', form);
    button.disabled = true;
    try {
      await Api.auth.login(data);
      location.href = 'dashboard.html';
    } catch (err) {
      showErrors(form, { form: err.message });
      button.disabled = false;
    }
  });
})();
