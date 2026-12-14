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

// Interactive Hero Book Page-Flip Carousel (auto-advances every 2.8s, pauses on hover)
const carousel = document.querySelector('[data-book-carousel]');
if (carousel) {
    const slides = [...carousel.querySelectorAll('.book-slide')];
    const dots = [...carousel.querySelectorAll('[data-carousel-dot]')];
    const badgeEl = carousel.querySelector('[data-carousel-badge]');
    const titleEl = carousel.querySelector('[data-carousel-title]');
    const subEl = carousel.querySelector('[data-carousel-sub]');
    const delay = Number(carousel.dataset.interval) || 2800;
    let index = 0;
    let timer = null;

    const showSlide = (next) => {
        index = (next + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('is-active', i === index));
        dots.forEach((d, i) => {
            d.classList.toggle('is-active', i === index);
            d.setAttribute('aria-selected', i === index ? 'true' : 'false');
        });
        const active = slides[index];
        if (badgeEl) badgeEl.textContent = active.dataset.badge || '';
        if (titleEl) titleEl.textContent = active.dataset.title || '';
        if (subEl) subEl.textContent = active.dataset.sub || '';
    };

    const start = () => {
        if (timer || slides.length < 2) return;
        timer = window.setInterval(() => showSlide(index + 1), delay);
    };
    const stop = () => {
        if (!timer) return;
        window.clearInterval(timer);
        timer = null;
    };

    carousel.querySelector('[data-carousel-prev]')?.addEventListener('click', () => { stop(); showSlide(index - 1); start(); });
    carousel.querySelector('[data-carousel-next]')?.addEventListener('click', () => { stop(); showSlide(index + 1); start(); });
    dots.forEach((dot) => dot.addEventListener('click', () => { stop(); showSlide(Number(dot.dataset.carouselDot)); start(); }));
    carousel.addEventListener('mouseenter', stop);
    carousel.addEventListener('mouseleave', start);
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', start);
    start();
}

// Interactive 3D Animation Showcase Tabs (AN01-AN08)
const arTabs = [...document.querySelectorAll('[data-ar-tab]')];
if (arTabs.length) {
    const preview = document.querySelector('[data-ar-preview]');
    const badgeId = document.querySelector('[data-ar-badge-id]');
    const badgeMode = document.querySelector('[data-ar-badge-mode]');
    const heading = document.querySelector('[data-ar-heading]');
    const copy = document.querySelector('[data-ar-copy]');

    arTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            arTabs.forEach((t) => {
                t.classList.toggle('is-active', t === tab);
                t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
            });
            if (preview && tab.dataset.arImg) {
                preview.style.opacity = '0.35';
                preview.src = tab.dataset.arImg;
                preview.alt = `${tab.dataset.arId} — ${tab.dataset.arTitle}`;
                preview.onload = () => { preview.style.opacity = '1'; };
            }
            if (badgeId) badgeId.textContent = `${tab.dataset.arId} · ${tab.dataset.arPage}`;
            if (badgeMode) badgeMode.textContent = tab.dataset.arMode || '';
            if (heading) heading.textContent = tab.dataset.arTitle || '';
            if (copy) copy.textContent = tab.dataset.arDesc || '';
        });
    });
}

// Lazy-loaded Google Drive 3D Video Folder Embed
const gdrivePanel = document.querySelector('[data-gdrive-panel]');
if (gdrivePanel) {
    const iframe = gdrivePanel.querySelector('iframe[data-gdrive-src]');
    for (const btn of document.querySelectorAll('[data-toggle-gdrive]')) {
        btn.addEventListener('click', () => {
            const opening = gdrivePanel.hidden;
            gdrivePanel.hidden = !opening;
            if (opening && iframe && !iframe.src) {
                iframe.src = iframe.dataset.gdriveSrc;
            }
            if (opening) {
                gdrivePanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    }
}
