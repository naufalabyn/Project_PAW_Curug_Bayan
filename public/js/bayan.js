const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
});

window.lucide?.createIcons();

const booking = document.querySelector('[data-booking]');
if (booking) {
    const category = booking.elements.category;
    const quantity = booking.elements.quantity;
    const total = booking.querySelector('[data-book-total]');
    const update = () => {
        const price = Number(category.selectedOptions[0]?.dataset.price ?? 0);
        total.value = rupiah.format(price * (quantity.valueAsNumber || 0));
    };
    booking.addEventListener('input', update);
    update();
}

const cart = document.querySelector('[data-cart]');
if (cart?.querySelector('[data-cart-total]')) {
    const total = cart.querySelector('[data-cart-total]');
    const inputs = [...cart.querySelectorAll('[data-unit-price]')];
    const update = () => {
        total.value = rupiah.format(inputs.reduce((sum, input) =>
            sum + Number(input.dataset.unitPrice) * (input.valueAsNumber || 0), 0));
    };
    cart.addEventListener('input', update);
    update();
}

const refund = document.querySelector('[data-refund-request]');
if (refund) {
    const destination = refund.querySelector('[data-refund-bank]');
    const update = () => {
        const transfer = refund.elements.method.value === 'transfer';
        destination.hidden = !transfer;
        refund.elements.destination.required = transfer;
    };
    refund.elements.method.addEventListener('change', update);
    update();
}

for (const form of document.querySelectorAll('form[method="post"]')) {
    let approved = false;
    let dialogOpen = false;
    form.addEventListener('submit', async (event) => {
        const submitter = event.submitter;
        if (form.dataset.confirm && !approved) {
            event.preventDefault();
            if (dialogOpen) return;
            if (window.Swal) {
                dialogOpen = true;
                const result = await Swal.fire({
                    text: form.dataset.confirm,
                    showCancelButton: true,
                    confirmButtonText: 'Lanjutkan',
                    cancelButtonText: 'Kembali',
                    confirmButtonColor: '#164e3b',
                    focusCancel: true,
                });
                dialogOpen = false;
                if (!result.isConfirmed) return;
            } else if (!window.confirm(form.dataset.confirm)) {
                return;
            }
            approved = true;
            form.requestSubmit(submitter ?? undefined);
            return;
        }

        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        form.setAttribute('aria-busy', 'true');
        if (submitter && !submitter.name) {
            submitter.dataset.originalText = submitter.innerHTML;
            submitter.disabled = true;
            submitter.textContent = 'Memproses…';
        }
    });
}

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    for (const form of document.querySelectorAll('form[aria-busy]')) {
        form.removeAttribute('aria-busy');
        for (const button of form.querySelectorAll('[data-original-text]')) {
            button.disabled = false;
            button.innerHTML = button.dataset.originalText;
            delete button.dataset.originalText;
        }
    }
});

for (const canvas of document.querySelectorAll('[data-chart]')) {
    if (!window.Chart) break;
    const chart = JSON.parse(canvas.dataset.chart);
    const isRevenue = chart.metric === 'revenue';
    new Chart(canvas, {
        type: isRevenue ? 'line' : 'bar',
        data: {
            labels: chart.labels,
            datasets: [{
                label: chart.title,
                data: chart.values,
                backgroundColor: '#6b9a82',
                borderColor: '#164e3b',
                borderWidth: isRevenue ? 2 : 0,
                borderRadius: 5,
                tension: .23,
            }],
        },
        options: {
            maintainAspectRatio: false,
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : undefined,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ({ parsed }) => isRevenue ? rupiah.format(parsed.y) : parsed.y + ' transaksi' } },
            },
            scales: {
                y: { beginAtZero: true, ticks: isRevenue ? { callback: (value) => rupiah.format(value) } : { precision: 0 } },
                x: { grid: { display: false } },
            },
        },
    });
}
