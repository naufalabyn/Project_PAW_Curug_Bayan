const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', maximumFractionDigits: 0,
});

window.lucide?.createIcons();

const landingNav = document.querySelector('[data-landing-nav]');
if (landingNav) {
    const sectionLinks = [...landingNav.querySelectorAll('[data-section-link]')];
    const sections = sectionLinks.map((link) => document.getElementById(link.dataset.sectionLink));
    const header = landingNav.closest('.site-header');
    const mobileMenu = landingNav.closest('.navbar-collapse');
    let navFrame = 0;

    const highlight = (index) => {
        sectionLinks.forEach((link, position) => {
            link.classList.toggle('active', position === index);
            if (position === index) {
                link.setAttribute('aria-current', index === 0 ? 'page' : 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const updateSection = () => {
        const headerOffset = window.getComputedStyle(header).position === 'sticky' ? header.offsetHeight : 0;
        const line = headerOffset + 50;
        let active = 0;
        sections.forEach((section, index) => {
            if (section && section.getBoundingClientRect().top <= line) active = index;
        });
        const pageBottom = Math.ceil(window.scrollY + window.innerHeight) >= document.documentElement.scrollHeight - 2;
        if (pageBottom && window.location.hash === '#fasilitas') active = 2;
        highlight(active);
    };

    const queueUpdate = () => {
        if (navFrame) return;
        navFrame = window.requestAnimationFrame(() => {
            navFrame = 0;
            updateSection();
        });
    };

    for (const link of sectionLinks.slice(1)) {
        link.addEventListener('click', (event) => {
            if (!mobileMenu.classList.contains('show') || !window.bootstrap
                || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            event.preventDefault();
            mobileMenu.addEventListener('hidden.bs.collapse', () => {
                const section = document.getElementById(link.dataset.sectionLink);
                if (window.location.hash === link.hash) section?.scrollIntoView();
                else window.location.hash = link.hash;
                queueUpdate();
            }, { once: true });
            bootstrap.Collapse.getOrCreateInstance(mobileMenu, { toggle: false }).hide();
        });
    }

    window.addEventListener('scroll', queueUpdate, { passive: true });
    window.addEventListener('resize', queueUpdate);
    window.addEventListener('hashchange', queueUpdate);
    window.addEventListener('load', queueUpdate);
    queueUpdate();
}

if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.remove('reveal-pending');
            observer.unobserve(entry.target);
        }
    }, { rootMargin: '0px 0px -18px 0px', threshold: 0.08 });

    for (const element of document.querySelectorAll('[data-reveal]')) {
        if (element.getBoundingClientRect().top < window.innerHeight - 18) continue;
        element.classList.add('reveal-pending');
        revealObserver.observe(element);
    }
}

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
