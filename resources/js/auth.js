const passwordInput = document.querySelector('#password');
const passwordToggle = document.querySelector('[data-password-toggle]');

if (passwordInput && passwordToggle) {
    passwordToggle.addEventListener('click', () => {
        const isVisible = passwordInput.type === 'text';
        passwordInput.type = isVisible ? 'password' : 'text';
        passwordToggle.textContent = isVisible ? 'Tampilkan' : 'Sembunyikan';
        passwordToggle.setAttribute('aria-label', isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        passwordToggle.setAttribute('aria-pressed', String(!isVisible));
    });
}