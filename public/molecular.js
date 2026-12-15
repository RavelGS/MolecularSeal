document.addEventListener('change', (event) => {
    const select = event.target.closest('select[data-go]');
    if (!select || !select.value) return;
    if (select.closest('[data-async-reader]') && typeof window.__loadAsyncReader === 'function') {
        window.__loadAsyncReader(select.value, true);
    } else {
        window.location.assign(select.value);
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-open-dialog]');
    if (!button) return;
    const dialog = document.getElementById(button.dataset.openDialog);
    if (dialog) dialog.showModal();
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form) return;
    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-copy-target]');
    if (!btn) return;
    const target = document.getElementById(btn.dataset.copyTarget);
    if (!target) return;
    const value = target.value ?? target.textContent ?? '';
    try {
        await navigator.clipboard.writeText(value.trim());
    } catch {
        target.select?.();
        document.execCommand?.('copy');
    }
    const prev = btn.textContent;
    btn.textContent = 'Tersalin ✓';
    btn.disabled = true;
    window.setTimeout(() => {
        btn.textContent = prev;
        btn.disabled = false;
    }, 1500);
});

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
                videoFrame.title = `Video Animasi 3D ${tab.dataset.arId} - ${tab.dataset.arTitle}`;
            }
            if (preview && tab.dataset.arImg) {
                preview.style.opacity = '0.35';
                preview.src = tab.dataset.arImg;
                preview.alt = `${tab.dataset.arId} - ${tab.dataset.arTitle}`;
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

// Stylized E-book Page Grid Dropdown with AR Markers (delegated so async swaps work cleanly)
const closeAllGridSelects = (except = null) => {
    for (const box of document.querySelectorAll('[data-grid-select].is-open')) {
        if (box === except) continue;
        box.classList.remove('is-open');
        const trig = box.querySelector('[data-grid-trigger]');
        if (trig) trig.setAttribute('aria-expanded', 'false');
    }
};

document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-grid-trigger]');
    if (trigger) {
        const box = trigger.closest('[data-grid-select]');
        if (!box) return;
        const willOpen = !box.classList.contains('is-open');
        closeAllGridSelects(box);
        box.classList.toggle('is-open', willOpen);
        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        return;
    }
    if (!event.target.closest('[data-grid-select]')) {
        closeAllGridSelects();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openBox = document.querySelector('[data-grid-select].is-open');
    if (openBox) {
        const trig = openBox.querySelector('[data-grid-trigger]');
        closeAllGridSelects();
        if (trig) trig.focus();
    }
});

// Async E-book Page Turner (preserves scroll position & avoids full page reload)
(() => {
    let activeController = null;

    const loadAsyncReader = async (url, pushHistory = true) => {
        const container = document.querySelector('[data-async-reader]');
        if (!container) {
            window.location.assign(url);
            return;
        }
        if (activeController) activeController.abort();
        activeController = new AbortController();
        closeAllGridSelects();
        container.classList.add('is-loading');

        try {
            const response = await fetch(url, {
                signal: activeController.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextContainer = doc.querySelector('[data-async-reader]');
            if (!nextContainer) {
                window.location.assign(url);
                return;
            }

            // Preload the next page image briefly so the swap does not flash blank
            const nextImg = nextContainer.querySelector('.book-sheet img');
            if (nextImg && nextImg.getAttribute('src')) {
                await new Promise((resolve) => {
                    const preloader = new Image();
                    const timer = window.setTimeout(resolve, 450);
                    preloader.onload = preloader.onerror = () => {
                        window.clearTimeout(timer);
                        resolve();
                    };
                    preloader.src = nextImg.getAttribute('src');
                });
            }

            container.innerHTML = nextContainer.innerHTML;
            if (doc.title) document.title = doc.title;
            if (pushHistory && response.url) {
                window.history.pushState({ asyncReader: true }, '', response.url);
            }
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            window.location.assign(url);
        } finally {
            container.classList.remove('is-loading');
        }
    };

    window.__loadAsyncReader = loadAsyncReader;

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const link = event.target.closest('[data-async-reader] a.book-spot, [data-async-reader] a.pg-cell, [data-async-reader] a.ar-chip-btn');
        if (!link || !link.href) return;
        const targetUrl = new URL(link.href, window.location.href);
        if (targetUrl.origin !== window.location.origin) return;
        event.preventDefault();
        loadAsyncReader(targetUrl.href, true);
    });

    window.addEventListener('popstate', () => {
        if (document.querySelector('[data-async-reader]')) {
            loadAsyncReader(window.location.href, false);
        }
    });
})();

// Offline Print-Ready QR Code Renderer (SVG + 1024px PNG export) & Release Source Toggle
(() => {
    const renderQrInto = (box, text) => {
        if (!box || typeof window.qrcode !== 'function') return;
        const value = (text || '').trim();
        if (!value) {
            box.innerHTML = '<small class="muted">Masukkan URL</small>';
            return;
        }
        try {
            const qr = window.qrcode(0, 'M');
            qr.addData(value, 'Byte');
            qr.make();
            const count = qr.getModuleCount();
            const margin = 4;
            const total = count + margin * 2;
            let paths = '';
            for (let r = 0; r < count; r++) {
                for (let c = 0; c < count; c++) {
                    if (qr.isDark(r, c)) {
                        paths += `M${c + margin},${r + margin}h1v1h-1z`;
                    }
                }
            }
            const size = Number(box.dataset.qrSize) || 192;
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${total} ${total}" width="${size}" height="${size}" shape-rendering="crispEdges">`
                + `<rect width="100%" height="100%" fill="#ffffff"/>`
                + `<path d="${paths}" fill="#16283b"/>`
                + `</svg>`;
            box.innerHTML = svg;
            box.dataset.qrUrl = value;
        } catch {
            box.innerHTML = '<small class="muted">URL terlalu panjang untuk QR</small>';
        }
    };

    for (const box of document.querySelectorAll('[data-qr-box]')) {
        renderQrInto(box, box.dataset.qrUrl || window.location.href);
    }

    document.addEventListener('input', (event) => {
        const input = event.target.closest('[data-qr-input]');
        if (!input) return;
        const box = document.getElementById(input.dataset.qrInput);
        if (box) renderQrInto(box, input.value);
    });

    document.addEventListener('click', (event) => {
        const preset = event.target.closest('[data-qr-preset]');
        if (preset) {
            const input = document.getElementById(preset.dataset.qrTarget);
            if (input) {
                input.value = preset.dataset.qrPreset;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
            return;
        }

        const dl = event.target.closest('[data-qr-download]');
        if (!dl) return;
        const box = document.querySelector(dl.dataset.qrSource || '[data-qr-box]');
        const svgEl = box?.querySelector('svg');
        if (!svgEl) return;
        const svgMarkup = new XMLSerializer().serializeToString(svgEl);
        const filename = dl.dataset.qrFilename || 'QR-MolecularSeal.svg';

        if (dl.dataset.qrDownload === 'svg') {
            const blob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
            return;
        }

        if (dl.dataset.qrDownload === 'png') {
            const img = new Image();
            const svgBlob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
            const svgUrl = URL.createObjectURL(svgBlob);
            img.onload = () => {
                const canvas = document.createElement('canvas');
                canvas.width = 1024;
                canvas.height = 1024;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, 1024, 1024);
                ctx.imageSmoothingEnabled = false;
                ctx.drawImage(img, 0, 0, 1024, 1024);
                URL.revokeObjectURL(svgUrl);
                canvas.toBlob((pngBlob) => {
                    if (!pngBlob) return;
                    const pngUrl = URL.createObjectURL(pngBlob);
                    const a = document.createElement('a');
                    a.href = pngUrl;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    URL.revokeObjectURL(pngUrl);
                }, 'image/png');
            };
            img.src = svgUrl;
        }
    });

    const syncReleaseSource = (select) => {
        const form = select.closest('form');
        if (!form) return;
        for (const panel of form.querySelectorAll('[data-source-panel]')) {
            panel.hidden = panel.dataset.sourcePanel !== select.value;
        }
    };

    document.addEventListener('change', (event) => {
        const sel = event.target.closest('[data-release-source]');
        if (sel) syncReleaseSource(sel);
    });
    for (const sel of document.querySelectorAll('[data-release-source]')) {
        syncReleaseSource(sel);
    }
})();
