/**
 * Client-side validation and UI helpers for Login and Register forms.
 */
document.addEventListener('DOMContentLoaded', function () {
    initPasswordToggles();

    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            if (!validateLoginForm(loginForm)) {
                event.preventDefault();
            }
        });
    }

    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (event) {
            if (!validateRegisterForm(registerForm)) {
                event.preventDefault();
            }
        });
    }
});

/**
 * Attaches click handlers to password visibility toggle buttons.
 *
 * @return {void}
 */
function initPasswordToggles() {
    const toggleButtons = document.querySelectorAll('.toggle-password');
    toggleButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const targetId = button.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) {
                return;
            }

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.textContent = isPassword ? 'Απόκρυψη' : 'Προβολή';
        });
    });
}

/**
 * Validates the login form fields before submission.
 *
 * @param {HTMLFormElement} form The login form element
 * @return {boolean} True if all fields are valid
 */
function validateLoginForm(form) {
    let isValid = true;
    const emailInput = form.querySelector('#login_email');
    const passwordInput = form.querySelector('#login_password');

    clearFieldError(emailInput);
    clearFieldError(passwordInput);

    if (!isValidEmail(emailInput.value.trim())) {
        setFieldError(emailInput, 'Εισάγετε μια έγκυρη διεύθυνση email.');
        isValid = false;
    }

    if (passwordInput.value === '') {
        setFieldError(passwordInput, 'Εισάγετε τον κωδικό πρόσβασης.');
        isValid = false;
    }

    return isValid;
}

/**
 * Validates the registration form fields before submission.
 *
 * @param {HTMLFormElement} form The registration form element
 * @return {boolean} True if all fields are valid
 */
function validateRegisterForm(form) {
    let isValid = true;

    const usernameInput = form.querySelector('#reg_username');
    const emailInput = form.querySelector('#reg_email');
    const passwordInput = form.querySelector('#reg_password');
    const codeInput = form.querySelector('#reg_code');

    [usernameInput, emailInput, passwordInput, codeInput].forEach(clearFieldError);

    const usernamePattern = /^[a-zA-Z0-9_]{3,50}$/;
    if (!usernamePattern.test(usernameInput.value.trim())) {
        setFieldError(usernameInput, 'Το username πρέπει να έχει 3–50 λατινικούς χαρακτήρες, αριθμούς ή _.');
        isValid = false;
    }

    if (!isValidEmail(emailInput.value.trim())) {
        setFieldError(emailInput, 'Εισάγετε μια έγκυρη διεύθυνση email.');
        isValid = false;
    }

    const passwordPattern = /^(?=.*[A-ZΑ-Ω])(?=.*\d).{8,}$/;
    if (!passwordPattern.test(passwordInput.value)) {
        setFieldError(
            passwordInput,
            'Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες, 1 κεφαλαίο γράμμα και 1 αριθμό.'
        );
        isValid = false;
    }

    if (codeInput.value.trim() === '') {
        setFieldError(codeInput, 'Ο ειδικός κωδικός εγγραφής είναι υποχρεωτικός.');
        isValid = false;
    }

    return isValid;
}

/**
 * Checks whether a string has a valid email format.
 *
 * @param {string} email Email string to validate
 * @return {boolean} True if valid email syntax
 */
function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/**
 * Displays an inline error message for a specific form field.
 *
 * @param {HTMLElement} field The input or select element
 * @param {string} message Error message to display
 * @return {void}
 */
function setFieldError(field, message) {
    field.classList.add('is-invalid');
    const errorEl = document.getElementById(field.id + '_error');
    if (errorEl) {
        errorEl.textContent = message;
    }
}

/**
 * Clears any displayed inline error message for a specific form field.
 *
 * @param {HTMLElement} field The input or select element
 * @return {void}
 */
function clearFieldError(field) {
    field.classList.remove('is-invalid');
    const errorEl = document.getElementById(field.id + '_error');
    if (errorEl) {
        errorEl.textContent = '';
    }
}
