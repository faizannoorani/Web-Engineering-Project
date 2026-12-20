// =========================================================
// ShopEase - client-side helpers
// Data is saved by PHP on the server. JavaScript only helps the
// user (menus, quantity buttons, live form checks). The server
// validates everything again.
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
        window.scrollTo({ top: 0, behavior: "smooth" });
        setTimeout(() => banner.remove(), 5000);
    }

    const phone = /^03\d{9}$/;

    // ---------- Header: account dropdown & mobile menu ----------
    const accountBtn = document.getElementById("account-btn");
    const accountDropdown = document.getElementById("account-dropdown");
    if (accountBtn && accountDropdown) {
        accountBtn.addEventListener("click", (e) => {
            e.stopPropagation();
            accountDropdown.classList.toggle("open");
        });
        document.addEventListener("click", () => accountDropdown.classList.remove("open"));
    }

    const menuToggle = document.getElementById("menu-toggle");
    const categoryBar = document.getElementById("category-bar");
    if (menuToggle && categoryBar) {
        menuToggle.addEventListener("click", () => categoryBar.classList.toggle("open"));
    }

    // ---------- Quantity +/- buttons ----------
    document.querySelectorAll(".qty-box").forEach(box => {
        const input = box.querySelector(".qty-input");
        box.querySelectorAll(".qty-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                const min = parseInt(input.min || "1", 10);
                const max = parseInt(input.max || "99", 10);
                const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10)));
                if (next !== parseInt(input.value, 10)) {
                    input.value = next;
                    if (input.dataset.autosubmit) input.form.submit();
                }
            });
        });
        if (input.dataset.autosubmit) {
            input.addEventListener("change", () => input.form.submit());
        }
    });

    // ---------- Login form ----------
    const loginForm = document.getElementById("login-form");
    if (loginForm) {
        loginForm.addEventListener("submit", (e) => {
            if (!loginForm.login.value.trim() || !loginForm.password.value) {
                e.preventDefault();
                showBanner(loginForm, "Please enter your username (or email) and password.");
            }
        });
    }

    // ---------- Signup form ----------
    const signupForm = document.getElementById("signup-form");
    if (signupForm) {
        signupForm.addEventListener("submit", (e) => {
            const f = signupForm;
            let error = "";
            if (f.full_name.value.trim().length < 3) error = "Please enter your full name.";
            else if (!/^[A-Za-z0-9_]{3,30}$/.test(f.username.value.trim())) error = "Username must be 3-30 letters, numbers or underscore.";
            else if (!/^\S+@\S+\.\S+$/.test(f.email.value.trim())) error = "Please enter a valid email address.";
            else if (f.phone.value.trim() && !phone.test(f.phone.value.trim())) error = "Phone number must be in the format 03XXXXXXXXX.";
            else if (f.password.value.length < 6) error = "Password must be at least 6 characters.";
            else if (f.password.value !== f.confirm_password.value) error = "Passwords do not match.";

            if (error) {
                e.preventDefault();
                showBanner(f, error);
            }
        });
    }

    // ---------- Checkout: show receipt upload for advance payment ----------
    const checkoutForm = document.getElementById("checkout-form");
    if (checkoutForm) {
        const advanceBox = document.getElementById("advance-box");
        const receipt = document.getElementById("receipt");
        const update = () => {
            const advance = checkoutForm.querySelector("input[name='payment_method']:checked")?.value === "full";
            advanceBox.classList.toggle("show", advance);
            receipt.required = advance;
        };
        checkoutForm.querySelectorAll("input[name='payment_method']").forEach(r => r.addEventListener("change", update));
        update();

        checkoutForm.addEventListener("submit", (e) => {
            let error = "";
            if (!phone.test(checkoutForm.contact.value.trim())) error = "Phone number must be in the format 03XXXXXXXXX.";
            else if (checkoutForm.whatsapp.value.trim() && !phone.test(checkoutForm.whatsapp.value.trim())) error = "WhatsApp number must be in the format 03XXXXXXXXX.";
            else if (checkoutForm.address.value.trim().length < 10) error = "Please enter your complete delivery address.";
            if (error) {
                e.preventDefault();
                showBanner(document.querySelector(".page-main"), error);
            }
        });
    }

    // ---------- Employee: new order form ----------
    const orderForm = document.getElementById("order-form");
    if (orderForm) {
        const amountInput = document.getElementById("amount");
        const receivedInput = document.getElementById("received");
        const receiptInput = document.getElementById("receipt");
        const selectedMethod = () => orderForm.querySelector("input[name='payment_method']:checked")?.value || "";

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
        orderForm.querySelectorAll("input[name='payment_method']").forEach(r => r.addEventListener("change", applyPaymentLogic));
        applyPaymentLogic();

        orderForm.addEventListener("submit", (e) => {
            const total = parseFloat(amountInput.value) || 0;
            const received = parseFloat(receivedInput.value) || 0;
            const method = selectedMethod();
            const whatsapp = document.getElementById("whatsapp").value.trim();
            let error = "";

            if (!document.getElementById("customer-name").value.trim()) error = "Please enter the customer name.";
            else if (!phone.test(document.getElementById("contact").value.trim())) error = "Please enter a valid contact number (e.g., 03XXXXXXXXX).";
            else if (whatsapp && !phone.test(whatsapp)) error = "Please enter a valid WhatsApp number (e.g., 03XXXXXXXXX).";
            else if (!document.getElementById("address").value.trim()) error = "Please enter the customer address.";
            else if (total <= 0) error = "Order amount must be greater than 0.";
            else if (!method) error = "Please select a payment method.";
            else if (method === "partial" && (received <= 0 || received >= total)) error = "For partial payment, amount received must be more than 0 and less than the order amount.";
            else if ((method === "partial" || method === "full") && !receiptInput.files.length) error = "Please upload the payment receipt.";

            if (error) {
                e.preventDefault();
                showBanner(orderForm, error);
            }
        });
        orderForm.addEventListener("reset", () => setTimeout(applyPaymentLogic, 0));
    }

    // ---------- Confirm before reject / return ----------
    document.querySelectorAll("[data-confirm]").forEach(btn => {
        btn.addEventListener("click", (e) => {
            if (!confirm(btn.dataset.confirm)) e.preventDefault();
        });
    });
});
