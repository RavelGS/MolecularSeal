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

// Interactive 3D Animation Showcase Tabs (AN01-AN08) with Inline Video Player
const arTabs = [...document.querySelectorAll('[data-ar-tab]')];
if (arTabs.length) {
    const stage = document.querySelector('[data-ar-stage]');
    const videoFrame = document.querySelector('[data-ar-video-frame]');
    const preview = document.querySelector('[data-ar-preview]');
    const toggleModeBtn = document.querySelector('[data-ar-toggle-mode]');
    const badgeId = document.querySelector('[data-ar-badge-id]');
    const badgeMode = document.querySelector('[data-ar-badge-mode]');
    const heading = document.querySelector('[data-ar-heading]');
    const copy = document.querySelector('[data-ar-copy]');
    let showingVideo = true;

    const syncStageMode = () => {
        if (videoFrame) videoFrame.hidden = !showingVideo;
        if (preview) preview.hidden = showingVideo;
        if (stage) stage.classList.toggle('is-video', showingVideo);
        if (toggleModeBtn) {
            toggleModeBtn.textContent = showingVideo ? 'Lihat pratinjau gambar' : 'Putar video 3D';
        }
    };

    if (toggleModeBtn) {
        toggleModeBtn.addEventListener('click', () => {
            showingVideo = !showingVideo;
            syncStageMode();
        });
    }

    arTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            arTabs.forEach((t) => {
                t.classList.toggle('is-active', t === tab);
                t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
            });
            if (videoFrame && tab.dataset.arVideo) {
                videoFrame.src = tab.dataset.arVideo;
                videoFrame.title = `Video Animasi 3D ${tab.dataset.arId} — ${tab.dataset.arTitle}`;
            }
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

// Botanical Hemostasis Scroll Parallax & 4-Stage Indicator
const parallaxLayers = [...document.querySelectorAll('.vascular-backdrop [data-parallax]')];
const stageRail = document.querySelector('[data-stage-rail]');
const stageNodes = stageRail ? [...stageRail.querySelectorAll('.stage-node')] : [];
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if ((parallaxLayers.length || stageNodes.length) && !reducedMotion) {
    let ticking = false;
    const updateScrollEffects = () => {
        const y = window.scrollY;
        const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        const ratio = Math.min(1, Math.max(0, y / max));
        for (const layer of parallaxLayers) {
            const speed = parseFloat(layer.dataset.parallax) || 0.2;
            const maxShiftVh = layer.classList.contains('v-wall') ? 10 : speed * 58;
            layer.style.transform = `translate3d(0, ${-(ratio * maxShiftVh).toFixed(2)}vh, 0)`;
        }
        if (stageRail && stageNodes.length) {
            stageRail.hidden = max < 180;
            if (max >= 180) {
                const activeIdx = Math.floor(Math.min(0.999, ratio) * stageNodes.length);
                stageNodes.forEach((node, idx) => node.classList.toggle('is-active', idx === activeIdx));
            }
        }
        ticking = false;
    };
    window.addEventListener('scroll', () => {
        if (!ticking) {
            window.requestAnimationFrame(updateScrollEffects);
            ticking = true;
        }
    }, { passive: true });
    window.addEventListener('resize', updateScrollEffects, { passive: true });
    updateScrollEffects();
}

// Stylized E-book Page Grid Dropdown with AR Markers
for (const selectBox of document.querySelectorAll('[data-grid-select]')) {
    const trigger = selectBox.querySelector('[data-grid-trigger]');
    if (!trigger) continue;
    const setOpen = (open) => {
        selectBox.classList.toggle('is-open', open);
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    trigger.addEventListener('click', () => setOpen(!selectBox.classList.contains('is-open')));
    document.addEventListener('click', (event) => {
        if (!selectBox.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && selectBox.classList.contains('is-open')) {
            setOpen(false);
            trigger.focus();
        }
    });
}
