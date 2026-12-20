// =========================================================
// Order Management System - client-side helpers
// Data is saved by PHP on the server. JavaScript only helps
// the user (live checks, payment logic, dark mode, confirms).
// The server validates everything again.
// =========================================================

document.addEventListener("DOMContentLoaded", () => {

    // ---------- Small message banner ----------
    function showBanner(container, message, type = "error") {
        let banner = container.querySelector(".js-alert-banner");
        if (!banner) {
            banner = document.createElement("div");
            container.prepend(banner);
        }
        banner.className = `js-alert-banner alert alert-${type}`;
        banner.textContent = message;
        setTimeout(() => banner.remove(), 4000);
    }

    // ---------- Login form: only block submit if fields are empty ----------
    const loginForm = document.getElementById("login-form");
    if (loginForm) {
        loginForm.addEventListener("submit", (e) => {
            const username = document.getElementById("username").value.trim();
            const password = document.getElementById("password").value;
            if (!username || !password) {
                e.preventDefault();
                showBanner(loginForm, "Please enter both username and password.");
            }
        });
    }

    // ---------- New order form ----------
    const orderForm = document.getElementById("order-form");
    if (orderForm) {
        const amountInput = document.getElementById("amount");
        const receivedInput = document.getElementById("received");
        const receiptInput = document.getElementById("receipt");
        const radios = orderForm.querySelectorAll("input[name='payment_method']");

        function selectedMethod() {
            const checked = orderForm.querySelector("input[name='payment_method']:checked");
            return checked ? checked.value : "";
        }

        // COD -> nothing received, Full -> everything received, Partial -> user enters amount
        function applyPaymentLogic() {
            const total = parseFloat(amountInput.value) || 0;
            const method = selectedMethod();

            if (method === "cod") {
                receivedInput.value = 0;
                receivedInput.readOnly = true;
            } else if (method === "full") {
                receivedInput.value = total;
                receivedInput.readOnly = true;
            } else {
                receivedInput.readOnly = false;
            }
            receiptInput.required = method === "partial" || method === "full";
        }

        amountInput.addEventListener("input", applyPaymentLogic);
        radios.forEach(r => r.addEventListener("change", applyPaymentLogic));
        applyPaymentLogic();

        orderForm.addEventListener("submit", (e) => {
            const total = parseFloat(amountInput.value) || 0;
            const received = parseFloat(receivedInput.value) || 0;
            const method = selectedMethod();
            const phone = /^03\d{9}$/;
            const contact = document.getElementById("contact").value.trim();
            const whatsapp = document.getElementById("whatsapp").value.trim();
            let error = "";

            if (!document.getElementById("customer-name").value.trim()) {
                error = "Please enter the customer name.";
            } else if (!phone.test(contact)) {
                error = "Please enter a valid contact number (e.g., 03XXXXXXXXX).";
            } else if (whatsapp && !phone.test(whatsapp)) {
                error = "Please enter a valid WhatsApp number (e.g., 03XXXXXXXXX).";
            } else if (!document.getElementById("address").value.trim()) {
                error = "Please enter the customer address.";
            } else if (total <= 0) {
                error = "Order amount must be greater than 0.";
            } else if (!method) {
                error = "Please select a payment method.";
            } else if (method === "partial" && (received <= 0 || received >= total)) {
                error = "For partial payment, amount received must be more than 0 and less than the order amount.";
            } else if ((method === "partial" || method === "full") && !receiptInput.files.length) {
                error = "Please upload the payment receipt.";
            }

            if (error) {
                e.preventDefault();          // stop only when something is wrong
                showBanner(orderForm, error);
                window.scrollTo({ top: 0, behavior: "smooth" });
            }
        });

        orderForm.addEventListener("reset", () => setTimeout(applyPaymentLogic, 0));
    }

    // ---------- Confirm before reject / return ----------
    document.querySelectorAll("[data-confirm]").forEach(btn => {
        btn.addEventListener("click", (e) => {
            if (!confirm(btn.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // ---------- Dark mode (remembered in localStorage) ----------
    const themeToggleBtn = document.getElementById("theme-toggle");

    function applyTheme(theme) {
        document.body.classList.toggle("dark-mode", theme === "dark");
        if (themeToggleBtn) {
            themeToggleBtn.textContent = theme === "dark" ? "☀️ Light Mode" : "🌙 Dark Mode";
        }
    }

    applyTheme(localStorage.getItem("theme") || "light");

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener("click", (e) => {
            e.preventDefault();
            const theme = document.body.classList.contains("dark-mode") ? "light" : "dark";
            localStorage.setItem("theme", theme);
            applyTheme(theme);
        });
    }
});
