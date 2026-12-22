/* Login and setup: show / hide the password, no double submit. The forms also work without this file. */
for (const eye of document.querySelectorAll('[data-eye]')) {
  const input = document.getElementById(eye.dataset.eye);
  eye.hidden = false;
  eye.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.querySelector('use').setAttribute('href', show ? '#i-eye-off' : '#i-eye');
    eye.querySelector('.sr').textContent = show ? 'Hide password' : 'Show password';
    input.focus();
  });
}
for (const form of document.querySelectorAll('[data-gate]')) {
  form.addEventListener('submit', () => {
    for (const eye of form.querySelectorAll('[data-eye]')) document.getElementById(eye.dataset.eye).type = 'password';
    setTimeout(() => { form.querySelector('.btn').disabled = true; }, 0);
  });
}
addEventListener('pageshow', () => { for (const b of document.querySelectorAll('.btn')) b.disabled = false; });
