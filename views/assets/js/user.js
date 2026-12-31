document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-toggle-btn]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const input = btn.parentElement.querySelector("[data-toggle-target]");
            if (!input) return;
            input.type = input.type === "password" ? "text" : "password";
        });
    });

    document.querySelectorAll("form[data-confirm]").forEach((form) => {
        form.addEventListener("submit", (e) => {
            const msg = form.getAttribute("data-confirm");
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    const filterInput = document.getElementById("historyFilter");
    const tbody = document.getElementById("historyTableBody");
    if (filterInput && tbody) {
        filterInput.addEventListener("input", () => {
            const q = filterInput.value.toLowerCase().trim();
            Array.from(tbody.rows).forEach((row) => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? "" : "none";
            });
        });
    }
});