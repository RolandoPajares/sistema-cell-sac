document.querySelectorAll("[data-quotation-form]").forEach((form) => {
    const items = form.querySelector("[data-quotation-items]");
    const addButton = form.querySelector("[data-add-item]");
    const customer = form.querySelector("[data-quotation-customer]");

    form.querySelector('[value="nuevo"]')?.addEventListener("change", () => {
        const customerLink = form.querySelector("[data-new-customer-link]");

        if (customerLink) {
            window.location.assign(customerLink.href);
        }
    });

    if (!items || !addButton) {
        return;
    }

    const rows = () => Array.from(items.querySelectorAll("[data-quotation-item]"));

    const refreshTotals = () => {
        rows().forEach((row) => {
            const product = row.querySelector("[data-product-select]");
            const quantity = row.querySelector("[data-quantity]");
            const price = Number(product.selectedOptions[0]?.dataset.price ?? 0);
            row.querySelector("[data-line-total]").textContent =
                `S/ ${(price * Number(quantity.value)).toFixed(2)}`;
        });
    };

    const filterProducts = () => {
        const company = customer?.selectedOptions[0]?.dataset.company;

        if (!customer) {
            return;
        }

        rows().forEach((row) => {
            const product = row.querySelector("[data-product-select]");

            for (const option of product.options) {
                const belongsToAnotherCompany = Boolean(
                    company && option.dataset.company && option.dataset.company !== company,
                );
                option.hidden = belongsToAnotherCompany;
                option.disabled = belongsToAnotherCompany;
            }

            if (product.selectedOptions[0]?.disabled) {
                product.value = "";
            }
        });
    };

    const refreshRows = () => {
        const currentRows = rows();

        currentRows.forEach((row, index) => {
            row.querySelector("[data-product-select]").name = `items[${index}][producto_id]`;
            row.querySelector("[data-quantity]").name = `items[${index}][cantidad]`;
            row.querySelector("[data-remove-item]").disabled = currentRows.length === 1;
        });

        filterProducts();
        refreshTotals();
    };

    customer?.addEventListener("change", refreshRows);
    items.addEventListener("input", refreshTotals);
    items.addEventListener("change", refreshTotals);
    items.addEventListener("click", (event) => {
        const button = event.target.closest("[data-remove-item]");

        if (button && rows().length > 1) {
            button.closest("[data-quotation-item]").remove();
            refreshRows();
        }
    });

    addButton.addEventListener("click", () => {
        const row = rows()[0].cloneNode(true);
        const product = row.querySelector("[data-product-select]");
        product.value = "";
        row.querySelector("[data-quantity]").value = "1";
        row.querySelectorAll("[data-item-error]").forEach((error) => error.remove());
        items.append(row);
        refreshRows();
        product.focus();
    });

    refreshRows();
});

const dialog = document.querySelector("[data-reopen-quotation-dialog]");
if (dialog && !dialog.open) {
    dialog.showModal();
}
