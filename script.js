/* script.js - Heimora Web Shop (Exercise Sheet 3: Tasks 1 & 2; Task 3 is in collection.js) */

document.addEventListener("DOMContentLoaded", () => {
    initStyleControls();
    initFormValidation();
    initPasswordVisibilityToggles();
    initCartAutoUpdate();
    initAddToCartForms();
});

/* =========================================================
   TASK 2: Dark Mode & Horizontal/Vertical Layout Toggle
   ========================================================= */
function initStyleControls() {
    const header = document.querySelector("header");
    if (!header) return;

    // Create control bar inside header
    const controlBar = document.createElement("div");
    controlBar.className = "style-controls";

    const darkModeBtn = document.createElement("button");
    darkModeBtn.type = "button";
    darkModeBtn.id = "toggle-dark-mode";

    const layoutBtn = document.createElement("button");
    layoutBtn.type = "button";
    layoutBtn.id = "toggle-layout";

    controlBar.appendChild(darkModeBtn);
    controlBar.appendChild(layoutBtn);
    header.appendChild(controlBar);

    // Restore saved states across pages
    if (localStorage.getItem("heimora-dark-mode") === "true") {
        document.body.classList.add("dark-mode");
    }
    if (localStorage.getItem("heimora-vertical-layout") === "true") {
        document.body.classList.add("vertical-layout");
    }

    updateButtonLabels();

    // Toggle Dark Mode <-> Initial Style
    darkModeBtn.addEventListener("click", () => {
        document.body.classList.toggle("dark-mode");
        const isDark = document.body.classList.contains("dark-mode");
        localStorage.setItem("heimora-dark-mode", isDark);
        updateButtonLabels();
    });

    // Toggle Horizontal (PC) <-> Vertical (Smartphone) Layout
    layoutBtn.addEventListener("click", () => {
        document.body.classList.toggle("vertical-layout");
        const isVertical = document.body.classList.contains("vertical-layout");
        localStorage.setItem("heimora-vertical-layout", isVertical);
        updateButtonLabels();
    });

    function updateButtonLabels() {
        const isDark = document.body.classList.contains("dark-mode");
        const isVertical = document.body.classList.contains("vertical-layout");

        darkModeBtn.textContent = isDark ? "Switch to Light Mode" : "Switch to Dark Mode";
        layoutBtn.textContent = isVertical ? "Switch to Horizontal (PC)" : "Switch to Vertical (Mobile)";
    }
}

/* =========================================================
   TASK 1: Registration, Login, and Customer Profile Validation
   ========================================================= */
function initFormValidation() {
    const usernameInput = document.getElementById("username");
    const passwordInput = document.getElementById("password");
    const confirmPasswordInput = document.getElementById("confirm-password");

    // Only run on pages with account forms (registration.html, login.html, customer.html)
    if (!usernameInput || !passwordInput) return;

    const form = usernameInput.closest("form");
    if (!form) return;

    // Disable native browser popups so red/green visualization is clearly shown
    form.setAttribute("novalidate", true);

    // Create feedback message elements under each field
    const usernameMsg = createFeedbackElement(usernameInput);
    const passwordMsg = createFeedbackElement(passwordInput);
    const confirmMsg = confirmPasswordInput ? createFeedbackElement(confirmPasswordInput) : null;

    // Real-time validation while typing
    usernameInput.addEventListener("input", () => validateUsername(usernameInput, usernameMsg));
    passwordInput.addEventListener("input", () => {
        validatePassword(passwordInput, passwordMsg);
        if (confirmPasswordInput && confirmPasswordInput.value.length > 0) {
            validateConfirmPassword(passwordInput, confirmPasswordInput, confirmMsg);
        }
    });

    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener("input", () =>
            validateConfirmPassword(passwordInput, confirmPasswordInput, confirmMsg)
        );
    }

    // Validate on form submission
    form.addEventListener("submit", (event) => {
        // Allow buttons with formnovalidate (e.g., "Cancel" or "Create a new account") to bypass validation
        if (event.submitter && event.submitter.hasAttribute("formnovalidate")) {
            return;
        }

        const isUserValid = validateUsername(usernameInput, usernameMsg);
        const isPassValid = validatePassword(passwordInput, passwordMsg);
        const isConfirmValid = confirmPasswordInput
            ? validateConfirmPassword(passwordInput, confirmPasswordInput, confirmMsg)
            : true;

        // Block form submission if any field has errors
        if (!isUserValid || !isPassValid || !isConfirmValid) {
            event.preventDefault();
        }
    });
}

/* =========================================================
   TASK 1 Helper: Show / Hide Password Toggle Button
   ========================================================= */
function initPasswordVisibilityToggles() {
    const passwordFields = document.querySelectorAll('input[type="password"]');
    if (!passwordFields.length) return;

    passwordFields.forEach((input) => {
        // Wrap the password input so the toggle button sits cleanly inside/beside it
        const wrapper = document.createElement("div");
        wrapper.className = "password-wrapper";
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const toggleBtn = document.createElement("button");
        toggleBtn.type = "button";
        toggleBtn.className = "toggle-password-btn";
        toggleBtn.textContent = "Show";
        toggleBtn.setAttribute("aria-label", "Show password");

        toggleBtn.addEventListener("click", () => {
            const isHidden = input.type === "password";
            input.type = isHidden ? "text" : "password";
            toggleBtn.textContent = isHidden ? "Hide" : "Show";
            toggleBtn.setAttribute("aria-label", isHidden ? "Hide password" : "Show password");
        });

        wrapper.appendChild(toggleBtn);
    });
}

function createFeedbackElement(inputElement) {
    const span = document.createElement("span");
    span.className = "validation-msg";
    const container = inputElement.closest("p") || inputElement.parentElement;
    container.appendChild(span);
    return span;
}

function setFieldState(inputElement, msgElement, isValid, message) {
    inputElement.classList.remove("input-valid", "input-error");
    msgElement.classList.remove("msg-valid", "msg-error");

    if (isValid) {
        inputElement.classList.add("input-valid");
        msgElement.classList.add("msg-valid");
    } else {
        inputElement.classList.add("input-error");
        msgElement.classList.add("msg-error");
    }
    msgElement.textContent = message;
}

function validateUsername(input, msgElement) {
    const value = input.value.trim();
    const hasMinLength = value.length >= 5;
    const hasUpperCase = /[A-Z]/.test(value);
    const hasLowerCase = /[a-z]/.test(value);

    if (!hasMinLength) {
        setFieldState(input, msgElement, false, "Username must be at least 5 characters long.");
        return false;
    }
    if (!hasUpperCase || !hasLowerCase) {
        setFieldState(input, msgElement, false, "Username must contain at least one uppercase and one lowercase letter.");
        return false;
    }

    setFieldState(input, msgElement, true, "Valid username.");
    return true;
}

function validatePassword(input, msgElement) {
    const value = input.value;

    if (value.length < 10) {
        setFieldState(input, msgElement, false, "Password must be at least 10 characters long.");
        return false;
    }

    setFieldState(input, msgElement, true, "Valid password.");
    return true;
}

function validateConfirmPassword(passwordInput, confirmInput, msgElement) {
    const passVal = passwordInput.value;
    const confirmVal = confirmInput.value;

    if (confirmVal.length === 0) {
        setFieldState(confirmInput, msgElement, false, "Please repeat your password.");
        return false;
    }
    if (confirmVal !== passVal) {
        setFieldState(confirmInput, msgElement, false, "Passwords do not match.");
        return false;
    }

    setFieldState(confirmInput, msgElement, true, "Passwords match.");
    return true;
}

// javascript for shoppingCart.php: auto-update cart quantities and add products in the background
function initCartAutoUpdate() {
    const form = document.getElementById("cart-form");
    if (!form) return;

    const button = document.getElementById("update-button");
    if (button) button.hidden = true;

    let timer = null;
    form.querySelectorAll(".cart-qty").forEach((input) => {
        input.addEventListener("input", () => {
            clearTimeout(timer);
            if (!input.checkValidity()) return;      // wait until the value is 1-99
            timer = setTimeout(() => form.requestSubmit(), 600);
        });
    });
}


/* Add products in the background so customers stay on the same page and scroll position. */
function postToCart(formData) {
    return fetch("shoppingCart.php", { method: "POST", body: formData, credentials: "same-origin", headers: { "X-Requested-With": "fetch" } })
        .then((response) => { if (!response.ok) throw new Error("HTTP " + response.status); return response.json(); })
        .then((data) => { updateCartLink(data.cartLink); return data; });
}

function updateCartLink(html) {
    const current = document.querySelector(".cart-link");
    if (!current || !html) return;
    const template = document.createElement("template");
    template.innerHTML = html.trim();
    if (template.content.firstElementChild) current.replaceWith(template.content.firstElementChild);
}

function showCartMessage(anchor, ok, text) {
    const parent = anchor.parentNode;
    parent.querySelectorAll(":scope > .cart-toast").forEach((old) => old.remove());
    const message = document.createElement("p");
    message.className = "cart-toast " + (ok ? "cart-toast-ok" : "cart-toast-error");
    message.setAttribute("role", ok ? "status" : "alert");
    message.textContent = text;
    anchor.insertAdjacentElement("afterend", message);
    setTimeout(() => { message.classList.add("cart-toast-hide"); setTimeout(() => message.remove(), 250); }, 1500);
}

function initAddToCartForms() {
    document.querySelectorAll("form.cart-form").forEach((form) => {
        form.addEventListener("submit", (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;
            postToCart(new FormData(form)).then((data) => {
                showCartMessage(form, !!data.ok, data.message || "Cart updated.");
                if (data.ok) { const quantity = form.querySelector('input[name="quantity"]'); if (quantity) quantity.value = 1; }
            }).catch(() => {
                // Graceful fallback if fetch/JSON is unavailable; keep the original return URL.
                form.submit();
            }).finally(() => { if (button) button.disabled = false; });
        });
    });
}
