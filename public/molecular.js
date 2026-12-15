// Delegated navigation & dialog handlers (safe across async reader swaps)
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
    if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
});

// Confirmation guard for destructive or irreversible forms
document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-confirm]');
    if (!form) return;
    if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});

// 1-click Copy button (Teacher class code & Editor URLs)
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

// Password visibility toggle
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-toggle-password]');
    if (!btn) return;
    const input = document.getElementById(btn.dataset.togglePassword);
    if (!input) return;
    const showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    btn.textContent = showing ? 'Lihat' : 'Tutup';
});

// JSON Format & Validate helper (Editor practice draft)
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-json-format]');
    if (!btn) return;
    const area = document.getElementById(btn.dataset.jsonFormat);
    const status = document.getElementById(btn.dataset.jsonStatus || '');
    if (!area) return;
    try {
        const parsed = JSON.parse(area.value);
        area.value = JSON.stringify(parsed, null, 2);
        if (status) {
            status.textContent = 'JSON valid & dirapikan';
            status.className = 'json-status is-ok';
        }
    } catch (err) {
        if (status) {
            status.textContent = 'JSON tidak valid: ' + err.message;
            status.className = 'json-status is-err';
        }
    }
});

// Editor hotspot preview toggle
document.addEventListener('change', (event) => {
    const toggle = event.target.closest('[data-hotspot-toggle]');
    if (!toggle) return;
    const sheet = document.querySelector('.book-sheet');
    if (sheet) sheet.classList.toggle('show-hotspots', toggle.checked);
});

// Table row status filter (Teacher results)
const filter = document.querySelector('[data-row-filter]');
if (filter) {
    filter.closest('label').hidden = false;
    filter.addEventListener('change', () => {
        for (const row of document.querySelectorAll('[data-row-status]')) {
            row.hidden = Boolean(filter.value) && row.dataset.rowStatus !== filter.value;
        }
    });
}

// Client-side CSV export (Teacher results)
document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-export-csv]');
    if (!btn) return;
    const table = document.getElementById(btn.dataset.exportCsv);
    if (!table) return;
    const rows = [...table.querySelectorAll('tr')].filter((r) => !r.hidden);
    const csv = rows.map((tr) => [...tr.querySelectorAll('th, td')]
        .slice(0, 4)
        .map((cell) => '"' + (cell.dataset.csv ?? cell.innerText.replace(/\s+/g, ' ').trim()).replace(/"/g, '""') + '"')
        .join(',')
    ).join('\n');
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = btn.dataset.csvFilename || 'hasil-siswa.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
});

// Interactive Tutorial Tabs
const tutTabs = [...document.querySelectorAll('[data-tut-tab]')];
if (tutTabs.length) {
    const panels = [...document.querySelectorAll('[data-tut-panel]')];
    tutTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.tutTab;
            tutTabs.forEach((t) => {
                const active = t === tab;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach((p) => { p.hidden = p.dataset.tutPanel !== target; });
        });
    });
}

// Interactive Hero Book Page-Flip Carousel (clean: title + prev/next only)
const carousel = document.querySelector('[data-book-carousel]');
if (carousel) {
    const slides = [...carousel.querySelectorAll('.book-slide')];
    const titleEl = carousel.querySelector('[data-carousel-title]');
    const delay = Number(carousel.dataset.interval) || 3200;
    let index = 0;
    let timer = null;

    const showSlide = (next) => {
        index = (next + slides.length) % slides.length;
        slides.forEach((s, i) => s.classList.toggle('is-active', i === index));
        const active = slides[index];
        if (titleEl) titleEl.textContent = active.dataset.title || '';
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

// Botanical Hemostasis Scroll Parallax (scroll progress rail removed)
const parallaxLayers = [...document.querySelectorAll('.vascular-backdrop [data-parallax]')];
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (parallaxLayers.length && !reducedMotion) {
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

// Interactive Visual Hotspot Box Editor (/konten/{version}/halaman/{number})
(() => {
    const root = document.querySelector('[data-hotspot-editor]');
    if (!root) return;

    const stage = root.querySelector('[data-hotspot-stage]');
    const layer = root.querySelector('[data-hotspot-layer]');
    const hiddenInput = root.querySelector('[data-hotspot-input]');
    const rawArea = root.querySelector('[data-hotspot-raw]');
    const applyRawBtn = root.querySelector('[data-hotspot-apply-raw]');
    const addBtn = root.querySelector('[data-hotspot-add]');
    const delBtn = root.querySelector('[data-hotspot-delete]');
    const toggleBox = root.querySelector('[data-hotspot-toggle]');
    const countLabel = root.querySelector('[data-hotspot-count]');
    const countBadge = root.querySelector('[data-hotspot-count-badge]');
    const inspector = root.querySelector('[data-hotspot-inspector]');
    const inspectorTitle = root.querySelector('[data-inspector-title]');
    const listBox = root.querySelector('[data-hotspot-list]');
    const fields = {
        dest: root.querySelector('[data-field="dest"]'),
        label: root.querySelector('[data-field="label"]'),
        x: root.querySelector('[data-field="x"]'),
        y: root.querySelector('[data-field="y"]'),
        w: root.querySelector('[data-field="w"]'),
        h: root.querySelector('[data-field="h"]'),
    };

    let items = [];
    try {
        const parsed = JSON.parse(hiddenInput.value || '[]');
        if (Array.isArray(parsed)) items = parsed;
    } catch {
        items = [];
    }
    let selected = items.length ? 0 : -1;

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
    const round4 = (v) => Math.round(v * 10000) / 10000;

    const syncSerialized = () => {
        const jsonCompact = JSON.stringify(items);
        hiddenInput.value = jsonCompact;
        if (rawArea) rawArea.value = JSON.stringify(items, null, 2);
        if (countLabel) countLabel.textContent = String(items.length);
        if (countBadge) countBadge.textContent = `${items.length} kotak`;
    };

    const syncInspector = () => {
        if (!inspector) return;
        const item = items[selected];
        if (!item) {
            inspector.hidden = true;
            return;
        }
        inspector.hidden = false;
        if (inspectorTitle) inspectorTitle.textContent = `Kotak #${selected + 1} -> Hlm. ${item[0]}`;
        if (fields.dest) fields.dest.value = item[0];
        if (fields.label) fields.label.value = item[1];
        if (fields.x) fields.x.value = round4(item[2]);
        if (fields.y) fields.y.value = round4(item[3]);
        if (fields.w) fields.w.value = round4(item[4]);
        if (fields.h) fields.h.value = round4(item[5]);
    };

    const renderList = () => {
        if (!listBox) return;
        listBox.innerHTML = '';
        items.forEach((item, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'hotspot-list-item' + (idx === selected ? ' is-selected' : '');
            btn.innerHTML = `<span><strong>#${idx + 1}</strong> · ${escapeHtml(item[1])}</span><code>-> p.${item[0]}</code>`;
            btn.addEventListener('click', () => {
                selected = idx;
                render();
            });
            listBox.appendChild(btn);
        });
    };

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const renderCanvas = () => {
        if (!layer) return;
        layer.innerHTML = '';
        items.forEach((item, idx) => {
            const [dest, label, x, y, w, h] = item;
            const box = document.createElement('div');
            box.className = 'hotspot-editor-box' + (idx === selected ? ' is-selected' : '');
            box.style.left = `${x * 100}%`;
            box.style.top = `${y * 100}%`;
            box.style.width = `${w * 100}%`;
            box.style.height = `${h * 100}%`;
            box.title = `${label} -> Hlm. ${dest}`;
            box.dataset.idx = String(idx);

            const tag = document.createElement('span');
            tag.className = 'hotspot-tag';
            tag.textContent = `#${idx + 1} -> p.${dest}`;
            box.appendChild(tag);

            for (const dir of ['nw', 'ne', 'sw', 'se', 'e', 's']) {
                const handle = document.createElement('span');
                handle.className = `hotspot-handle dir-${dir}`;
                handle.dataset.handle = dir;
                box.appendChild(handle);
            }

            layer.appendChild(box);
        });
    };

    const render = () => {
        syncSerialized();
        renderCanvas();
        renderList();
        syncInspector();
    };

    // Pointer drag & resize
    let drag = null;
    layer?.addEventListener('pointerdown', (event) => {
        const box = event.target.closest('.hotspot-editor-box');
        if (!box) return;
        event.preventDefault();
        const idx = Number(box.dataset.idx);
        selected = idx;
        renderList();
        syncInspector();
        layer.querySelectorAll('.hotspot-editor-box').forEach((el, i) => el.classList.toggle('is-selected', i === idx));

        const rect = stage.getBoundingClientRect();
        const handle = event.target.closest('.hotspot-handle')?.dataset.handle || 'move';
        const [, , x, y, w, h] = items[idx];
        drag = { idx, handle, startX: event.clientX, startY: event.clientY, rect, orig: [x, y, w, h], box };
        box.setPointerCapture?.(event.pointerId);
    });

    window.addEventListener('pointermove', (event) => {
        if (!drag) return;
        const { idx, handle, startX, startY, rect, orig, box } = drag;
        const dx = (event.clientX - startX) / Math.max(1, rect.width);
        const dy = (event.clientY - startY) / Math.max(1, rect.height);
        let [x, y, w, h] = orig;

        if (handle === 'move') {
            x = clamp(x + dx, 0, 1 - w);
            y = clamp(y + dy, 0, 1 - h);
        } else {
            if (handle.includes('e')) w = clamp(w + dx, 0.015, 1 - x);
            if (handle.includes('s')) h = clamp(h + dy, 0.015, 1 - y);
            if (handle.includes('w')) {
                const nextX = clamp(x + dx, 0, x + w - 0.015);
                w = w + (x - nextX);
                x = nextX;
            }
            if (handle.includes('n')) {
                const nextY = clamp(y + dy, 0, y + h - 0.015);
                h = h + (y - nextY);
                y = nextY;
            }
        }

        items[idx][2] = round4(x);
        items[idx][3] = round4(y);
        items[idx][4] = round4(w);
        items[idx][5] = round4(h);

        box.style.left = `${x * 100}%`;
        box.style.top = `${y * 100}%`;
        box.style.width = `${w * 100}%`;
        box.style.height = `${h * 100}%`;
        syncInspector();
        syncSerialized();
    });

    window.addEventListener('pointerup', () => {
        if (!drag) return;
        drag = null;
        render();
    });

    // Inspector numeric & text inputs
    Object.entries(fields).forEach(([key, input]) => {
        input?.addEventListener('input', () => {
            const item = items[selected];
            if (!item) return;
            if (key === 'dest') {
                item[0] = Math.max(0, Math.min(999, parseInt(input.value || '0', 10) || 0));
            } else if (key === 'label') {
                item[1] = input.value;
            } else {
                const val = parseFloat(input.value);
                if (!Number.isFinite(val)) return;
                if (key === 'x') item[2] = round4(clamp(val, 0, 1 - item[4]));
                if (key === 'y') item[3] = round4(clamp(val, 0, 1 - item[5]));
                if (key === 'w') item[4] = round4(clamp(val, 0.01, 1 - item[2]));
                if (key === 'h') item[5] = round4(clamp(val, 0.01, 1 - item[3]));
            }
            syncSerialized();
            renderCanvas();
            renderList();
            if (inspectorTitle) inspectorTitle.textContent = `Kotak #${selected + 1} -> Hlm. ${item[0]}`;
        });
    });

    addBtn?.addEventListener('click', () => {
        items.push([1, 'Tautan baru', 0.25, 0.45, 0.38, 0.04]);
        selected = items.length - 1;
        if (toggleBox && !toggleBox.checked) {
            toggleBox.checked = true;
            stage.classList.add('show-hotspots');
        }
        render();
    });

    delBtn?.addEventListener('click', () => {
        if (selected < 0 || selected >= items.length) return;
        items.splice(selected, 1);
        selected = items.length ? Math.min(selected, items.length - 1) : -1;
        render();
    });

    applyRawBtn?.addEventListener('click', () => {
        if (!rawArea) return;
        try {
            const parsed = JSON.parse(rawArea.value);
            if (!Array.isArray(parsed)) throw new Error('Harus array JSON');
            items = parsed;
            selected = items.length ? 0 : -1;
            render();
        } catch (err) {
            window.alert('JSON tidak valid: ' + err.message);
        }
    });

    render();
})();
