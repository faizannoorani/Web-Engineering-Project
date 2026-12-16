document.addEventListener("DOMContentLoaded", () => {
     let ordersData = [
        { id: "ORD-101", customer: "Ahmed Khan", contact: "03001234567", amount: 15000, received: 15000, method: "full", status: "pending" },
        { id: "ORD-102", customer: "Sara Ali", contact: "03111234567", amount: 8500, received: 0, method: "cod", status: "approved" },
        { id: "ORD-103", customer: "Bilal Hussain", contact: "03211234567", amount: 22000, received: 10000, method: "partial", status: "rejected" },
        { id: "ORD-104", customer: "Ayesha Noor", contact: "03331234567", amount: 12300, received: 12300, method: "full", status: "pending" },
        { id: "ORD-105", customer: "Usman Tariq", contact: "03451234567", amount: 5000, received: 0, method: "cod", status: "approved" }
    ];

    function showBanner(formElement, message, type = "success") {
        let existingMsg = formElement.querySelector(".js-alert-banner");
        if (!existingMsg) {
            existingMsg = document.createElement("div");
            existingMsg.className = "js-alert-banner";
            formElement.prepend(existingMsg);
        }
        existingMsg.textContent = message;
        existingMsg.style.padding = "10px 15px";
        existingMsg.style.margin = "10px 0 15px 0";
        existingMsg.style.borderRadius = "4px";
        existingMsg.style.fontWeight = "bold";
        existingMsg.style.fontSize = "14px";
        
        if (type === "success") {
            existingMsg.style.backgroundColor = "#d4edda";
            existingMsg.style.color = "#155724";
            existingMsg.style.border = "1px solid #c3e6cb";
        } else {
            existingMsg.style.backgroundColor = "#f8d7da";
            existingMsg.style.color = "#721c24";
            existingMsg.style.border = "1px solid #f5c6cb";
        }

        setTimeout(() => {
            existingMsg.remove();
        }, 4000);
    }

    const loginForm = document.querySelector("form[action='#']");
    const usernameInput = document.getElementById("username");
    const passwordInput = document.getElementById("password");

    if (loginForm && usernameInput && passwordInput) {
        loginForm.addEventListener("submit", (e) => {
            e.preventDefault();
            const username = usernameInput.value.trim();
            const password = passwordInput.value.trim();

            if (username === "" || password === "") {
                showBanner(loginForm, "Please enter both username and password.", "error");
                return;
            }

            if (password.length < 5) {
                showBanner(loginForm, "Password must be at least 5 characters long.", "error");
                return;
            }

            showBanner(loginForm, "Login successful! Redirecting...", "success");
            setTimeout(() => {
                const roleSelect = document.getElementById("role");
                if (roleSelect && roleSelect.value === "admin") {
                    window.location.href = "admin-dashboard.html";
                } else {
                    window.location.href = "employee-dashboard.html";
                }
            }, 1000);
        });
    }

    const orderForm = document.querySelector("main form");
    const amountInput = document.getElementById("amount");
    const receivedInput = document.getElementById("received");
    const customerNameInput = document.getElementById("customer-name");
    const contactInput = document.getElementById("contact");
    const paymentRadios = document.querySelectorAll("input[name='payment_method']");

    if (amountInput && receivedInput) {
        function handlePaymentLogic() {
            const total = parseFloat(amountInput.value) || 0;
            let received = parseFloat(receivedInput.value) || 0;

            let selectedMethod = document.querySelector("input[name='payment_method']:checked");
            if (selectedMethod) {
                if (selectedMethod.value === "cod") {
                    receivedInput.value = 0;
                    receivedInput.disabled = true;
                } else if (selectedMethod.value === "full") {
                    receivedInput.value = total;
                    receivedInput.disabled = false;
                } else {
                    receivedInput.disabled = false;
                }
            }

            if (received > total) {
                showBanner(orderForm, "Amount received cannot be greater than order amount.", "error");
                receivedInput.value = total;
            }
        }

        amountInput.addEventListener("input", handlePaymentLogic);
        receivedInput.addEventListener("input", handlePaymentLogic);
        paymentRadios.forEach(radio => {
            radio.addEventListener("change", handlePaymentLogic);
        });
    }

    if (orderForm && customerNameInput && contactInput) {
        orderForm.addEventListener("submit", (e) => {
            if (!document.getElementById("customer-name")) return;
            
            e.preventDefault();
            const custName = customerNameInput.value.trim();
            const contactNo = contactInput.value.trim();
            const orderAmt = parseFloat(amountInput.value) || 0;
            const phoneRegex = /^03\d{9}$/; // Pakistani mobile format validation

            if (!custName || !contactNo || orderAmt <= 0) {
                showBanner(orderForm, "Please fill out all required fields with valid values.", "error");
                return;
            }

            if (!phoneRegex.test(contactNo)) {
                showBanner(orderForm, "Please enter a valid contact number (e.g., 03XXXXXXXXX).", "error");
                return;
            }

            const newOrder = {
                id: `ORD-10${ordersData.length + 1}`,
                customer: custName,
                contact: contactNo,
                amount: orderAmt,
                received: parseFloat(receivedInput.value) || 0,
                method: document.querySelector("input[name='payment_method']:checked")?.value || "cod",
                status: "pending"
            };

            ordersData.push(newOrder);
            showBanner(orderForm, "Order validated/submitted successfully!", "success");
            orderForm.reset();
        });
    }

    const approvalTable = document.querySelector("table");
    if (approvalTable && window.location.pathname.includes("approvals.html")) {
        const rows = approvalTable.querySelectorAll("tr");
        
        rows.forEach((row, index) => {
            if (index === 0) return; // Skip header
            const approveBtn = row.querySelector(".btn-green");
            const rejectBtn = row.querySelector(".btn-red");
            const statusSpan = row.querySelector(".status");

            if (approveBtn && statusSpan) {
                approveBtn.addEventListener("click", () => {
                    statusSpan.className = "status approved";
                    statusSpan.textContent = "Approved";
                    showBanner(approvalTable.parentElement, "Order approved successfully.", "success");
                });
            }

            if (rejectBtn && statusSpan) {
                rejectBtn.addEventListener("click", () => {
                    statusSpan.className = "status rejected";
                    statusSpan.textContent = "Rejected";
                    showBanner(approvalTable.parentElement, "Order rejected.", "error");
                });
            }
        });
    }

   
    console.log("Order Management System JavaScript loaded successfully.");
});

const themeToggleBtn = document.getElementById("theme-toggle");


const currentTheme = localStorage.getItem("theme");
if (currentTheme === "dark") {
    document.body.classList.add("dark-mode");
    if (themeToggleBtn) themeToggleBtn.textContent = "☀️ Light Mode";
}

if (themeToggleBtn) {
    themeToggleBtn.addEventListener("click", (e) => {
        e.preventDefault();
        document.body.classList.toggle("dark-mode");

        let theme = "light";
        if (document.body.classList.contains("dark-mode")) {
            theme = "dark";
            themeToggleBtn.textContent = "☀️ Light Mode";
        } else {
            themeToggleBtn.textContent = "🌙 Dark Mode";
        }

       
        localStorage.setItem("theme", theme);
    });
}