// Checks the sign up and login forms before they are sent.
// Set this to true once signup.php and login.php exist.
// Then the browser will send the form to PHP after the checks pass.
const backendReady = false;

const signupForm = document.querySelector("#signup-form");
const loginForm = document.querySelector("#login-form");
const message = document.querySelector("#form-message");

function showMessage(text, isGood) {
    message.textContent = text;
    message.className = isGood ? "form-message good" : "form-message bad";
}

// Each check returns a message when something is wrong, or "" when all is fine.
function signupError(form) {
    const elements = form.elements;

    for (const field of elements) {
        if (field.required && field.value.trim() === "") {
            return "Please fill in every field.";
        }
    }
    if (!/^0\d{9}$/.test(elements.phone.value.trim())) {
        return "Phone number must be 10 digits and start with 0, like 0201234567.";
    }
    if (!elements.email.checkValidity()) {
        return "Enter a valid email address.";
    }
    if (elements.password.value.length < 8) {
        return "Password must be at least 8 characters.";
    }
    if (elements.password.value !== elements.confirm_password.value) {
        return "The two passwords do not match.";
    }
    return "";
}

function loginError(form) {
    if (!form.elements.email.checkValidity() || form.elements.password.value === "") {
        return "Enter your email and password.";
    }
    return "";
}

function handleSubmit(event, form, findError, demoText) {
    const error = findError(form);

    if (error) {
        event.preventDefault();
        showMessage(error, false);
    } else if (!backendReady) {
        // No PHP yet, so stop here and show a demo message.
        event.preventDefault();
        showMessage(demoText, true);
    }
}

if (signupForm) {
    signupForm.addEventListener("submit", (event) => {
        handleSubmit(event, signupForm, signupError, "Details look good. This is a demo, so no account was created.");
    });
}

if (loginForm) {
    loginForm.addEventListener("submit", (event) => {
        handleSubmit(event, loginForm, loginError, "Details look good. This is a demo, so nobody was logged in.");
    });
}
