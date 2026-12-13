for (const select of document.querySelectorAll('[data-go]')) {
    select.addEventListener('change', () => {
        if (select.value) {
            window.location.assign(select.value);
        }
    });
}

for (const button of document.querySelectorAll('[data-open-dialog]')) {
    button.addEventListener('click', () => {
        document.getElementById(button.dataset.openDialog).showModal();
    });
}

const filter = document.querySelector('[data-row-filter]');
if (filter) {
    filter.closest('label').hidden = false;
    filter.addEventListener('change', () => {
        for (const row of document.querySelectorAll('[data-row-status]')) {
            row.hidden = Boolean(filter.value) && row.dataset.rowStatus !== filter.value;
        }
    });
}
