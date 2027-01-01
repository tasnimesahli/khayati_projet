import 'preline';

// Dark mode: persisted for guests; account preference arrives via meta/script.
const applyTheme = () => {
    const stored = localStorage.getItem('khayati-theme');
    const dark = stored === 'dark'; // light by default, as approved
    document.documentElement.classList.toggle('dark', dark);
};
applyTheme();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('khayati-theme', dark ? 'dark' : 'light');
            const meta = document.querySelector('meta[name="theme-url"]');
            const token = document.querySelector('meta[name="csrf-token"]');
            if (meta && token) fetch(meta.content, {method:'POST', headers:{'X-CSRF-TOKEN':token.content,'Content-Type':'application/x-www-form-urlencoded'}, body:'theme='+(dark?'dark':'light')});
        });
    });

    // Register role toggle
    const radios = document.querySelectorAll('input[name="role"]');
    const syncRole = () => { const v = document.querySelector('input[name="role"]:checked')?.value;
        document.querySelectorAll('[data-role-fields]').forEach(el => el.classList.toggle('hidden', el.dataset.roleFields !== v)); };
    radios.forEach(r => r.addEventListener('change', syncRole)); syncRole();

    // Custom Tailwind dropdowns (never the native select list).
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        const button = root.querySelector('[data-dropdown-button]');
        const menu = root.querySelector('[data-dropdown-menu]');
        const input = root.querySelector('input[type="hidden"]');
        const label = root.querySelector('[data-dropdown-label]');
        if (!button || !menu) return;
        const close = () => { menu.classList.add('hidden'); button.setAttribute('aria-expanded', 'false'); };
        const open = () => {
            document.querySelectorAll('[data-dropdown-menu]').forEach(m => m.classList.add('hidden'));
            menu.classList.remove('hidden'); button.setAttribute('aria-expanded', 'true');
        };
        button.addEventListener('click', (e) => {
            e.preventDefault();
            menu.classList.contains('hidden') ? open() : close();
        });
        menu.querySelectorAll('[data-dropdown-item]').forEach((item) => {
            item.addEventListener('click', () => {
                if (input) { input.value = item.dataset.value ?? ''; input.dispatchEvent(new Event('change', {bubbles: true})); }
                if (label) label.textContent = item.dataset.label || item.textContent.trim();
                menu.querySelectorAll('[data-dropdown-item]').forEach(i => {
                    i.setAttribute('aria-selected', i === item ? 'true' : 'false');
                    i.querySelector('[data-check]')?.classList.toggle('hidden', i !== item);
                });
                close();
                root.dispatchEvent(new CustomEvent('dropdown:change', {bubbles: true, detail: {value: item.dataset.value}}));
            });
        });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); });
        root.addEventListener('keydown', (e) => { if (e.key === 'Escape') { close(); button.focus(); } });
    });

    // Live filtering: cards carry data-city / data-specialty / data-search /
    // data-rating / data-reviews / data-name; filters are [data-filter] inputs
    // inside a [data-live-filter] container. No submit, no navigation.
    document.querySelectorAll('[data-live-filter]').forEach((container) => {
        const grid = container.querySelector('[data-filter-grid]');
        if (!grid) return;
        const cards = [...grid.querySelectorAll('[data-filter-card]')];
        const countEl = container.querySelector('[data-filter-count]');
        const emptyEl = container.querySelector('[data-filter-empty]');
        const get = (name) => container.querySelector(`[data-filter="${name}"]`)?.value?.trim().toLowerCase() ?? '';
        const apply = () => {
            const q = get('q'), city = get('city'), specialty = get('specialty');
            const minRating = parseFloat(get('min_rating') || '0') || 0;
            const sort = get('sort') || 'rating';
            let visible = cards.filter((card) => {
                const d = card.dataset;
                return (!q || (d.search || '').includes(q))
                    && (!city || (d.city || '').toLowerCase() === city)
                    && (!specialty || (d.specialty || '').toLowerCase().includes(specialty))
                    && (parseFloat(d.rating || '0') >= minRating);
            });
            visible.sort((a, b) => sort === 'name'
                ? (a.dataset.name || '').localeCompare(b.dataset.name || '')
                : sort === 'reviews'
                    ? (parseInt(b.dataset.reviews || '0') - parseInt(a.dataset.reviews || '0'))
                    : (parseFloat(b.dataset.rating || '0') - parseFloat(a.dataset.rating || '0')));
            cards.forEach(c => c.classList.add('hidden'));
            visible.forEach(c => { c.classList.remove('hidden'); grid.appendChild(c); });
            if (countEl) {
                const tpl = countEl.dataset.template || ':count';
                countEl.textContent = tpl.replace(':count', visible.length);
            }
            emptyEl?.classList.toggle('hidden', visible.length > 0);
        };
        container.querySelectorAll('[data-filter]').forEach((el) => {
            el.addEventListener('input', apply);
            el.addEventListener('change', apply);
        });
        container.addEventListener('dropdown:change', apply);
        container.querySelectorAll('[data-filter-category]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const active = btn.getAttribute('aria-pressed') === 'true';
                container.querySelectorAll('[data-filter-category]').forEach(b => {
                    b.setAttribute('aria-pressed', 'false');
                    b.classList.remove('!bg-emerald-atelier', '!text-white');
                });
                const input = container.querySelector('[data-filter="specialty"]');
                if (input) input.value = active ? '' : btn.dataset.filterCategory;
                if (!active) { btn.setAttribute('aria-pressed', 'true'); btn.classList.add('!bg-emerald-atelier', '!text-white'); }
                apply();
                grid.scrollIntoView({behavior: 'smooth', block: 'start'});
            });
        });
        container.querySelectorAll('[data-filter-reset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                container.querySelectorAll('[data-filter]').forEach(el => { el.value = el.dataset.default || ''; });
                container.querySelectorAll('[data-filter-category]').forEach(b => {
                    b.setAttribute('aria-pressed', 'false'); b.classList.remove('!bg-emerald-atelier', '!text-white');
                });
                container.querySelectorAll('[data-dropdown]').forEach(root => {
                    const first = root.querySelector('[data-dropdown-item]');
                    const label = root.querySelector('[data-dropdown-label]');
                    if (first && label) label.textContent = first.dataset.label || first.textContent.trim();
                });
                apply();
            });
        });
        apply();
    });

    // Instagram-style tabs
    document.querySelectorAll('[data-tabs]').forEach((root) => {
        const buttons = root.querySelectorAll('[data-tab-button]');
        const panels = root.querySelectorAll('[data-tab-panel]');
        buttons.forEach((btn) => btn.addEventListener('click', () => {
            buttons.forEach(b => b.setAttribute('aria-selected', b === btn ? 'true' : 'false'));
            panels.forEach(p => p.classList.toggle('hidden', p.dataset.tabPanel !== btn.dataset.tabButton));
        }));
    });

    // Post ⋯ menus + generic popovers
    document.querySelectorAll('[data-menu]').forEach((root) => {
        const button = root.querySelector('[data-menu-button]');
        const menu = root.querySelector('[data-menu-panel]');
        if (!button || !menu) return;
        button.addEventListener('click', (e) => {
            e.preventDefault(); e.stopPropagation();
            const wasHidden = menu.classList.contains('hidden');
            document.querySelectorAll('[data-menu-panel]').forEach(m => m.classList.add('hidden'));
            menu.classList.toggle('hidden', !wasHidden);
        });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) menu.classList.add('hidden'); });
        root.addEventListener('keydown', (e) => { if (e.key === 'Escape') menu.classList.add('hidden'); });
    });

    // Animated modals (native <dialog>)
    document.querySelectorAll('[data-open-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-menu-panel]').forEach(m => m.classList.add('hidden'));
            const dialog = document.getElementById(btn.dataset.openModal);
            if (dialog && !dialog.open) {
                document.querySelectorAll('dialog.kh-modal[open]').forEach((d) => d.close());
                dialog.showModal();
            }
        });
    });
    document.querySelectorAll('dialog.kh-modal[data-open-on-load]').forEach((d) => { if (!d.open) d.showModal(); });
    document.querySelectorAll('dialog.kh-modal').forEach((dialog) => {
        dialog.querySelectorAll('[data-close-modal]').forEach((btn) =>
            btn.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (e) => {
            const r = dialog.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dialog.close();
        });
    });

    // Photo upload preview (styled button, native control hidden)
    document.querySelectorAll('[data-photo-field]').forEach((field) => {
        const input = field.querySelector('[data-photo-input]');
        const img = field.querySelector('[data-photo-preview]');
        const empty = field.querySelector('[data-photo-empty]');
        const name = field.querySelector('[data-photo-name]');
        input?.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) return;
            if (name) name.textContent = file.name;
            if (img) { img.src = URL.createObjectURL(file); img.classList.remove('hidden'); }
            empty?.classList.add('hidden');
        });
    });

    // Mobile nav
    const mobileBtn = document.querySelector('[data-mobile-nav-button]');
    const mobileNav = document.querySelector('[data-mobile-nav]');
    mobileBtn?.addEventListener('click', () => {
        const hidden = mobileNav.classList.toggle('hidden');
        mobileBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });
});

    // Gentle scroll reveal (skipped for reduced-motion users).
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); } });
        }, { threshold: 0.08 });
        document.querySelectorAll('main section, main .card, [data-filter-card]').forEach((el) => { el.classList.add('reveal'); io.observe(el); });
    }

    // ---- Post detail carousel: arrows, dots, counter, keyboard, swipe ----
    document.querySelectorAll('[data-carousel]').forEach((root) => {
        const track = root.querySelector('[data-carousel-track]');
        const slides = track ? [...track.children] : [];
        if (!track || slides.length < 2) return;
        const prev = root.querySelector('[data-carousel-prev]');
        const next = root.querySelector('[data-carousel-next]');
        const counter = root.querySelector('[data-carousel-counter]');
        const dots = [...root.querySelectorAll('[data-carousel-dot]')];
        let index = 0;
        const go = (i) => {
            index = Math.max(0, Math.min(slides.length - 1, i));
            track.style.transform = `translateX(-${index * 100}%)`;
            if (counter) counter.textContent = `${index + 1} / ${slides.length}`;
            dots.forEach((d, di) => d.classList.toggle('is-active', di === index));
            if (prev) prev.disabled = index === 0;
            if (next) next.disabled = index === slides.length - 1;
        };
        prev?.addEventListener('click', () => go(index - 1));
        next?.addEventListener('click', () => go(index + 1));
        dots.forEach((d) => d.addEventListener('click', () => go(parseInt(d.dataset.carouselDot, 10) || 0)));
        const dialog = root.closest('dialog');
        dialog?.addEventListener('keydown', (e) => {
            const rtl = document.documentElement.dir === 'rtl';
            if (e.key === 'ArrowRight') { e.preventDefault(); go(index + (rtl ? -1 : 1)); }
            if (e.key === 'ArrowLeft') { e.preventDefault(); go(index + (rtl ? 1 : -1)); }
        });
        let startX = null;
        root.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, {passive: true});
        root.addEventListener('touchend', (e) => {
            if (startX === null) return;
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) go(index + (dx < 0 ? 1 : -1));
            startX = null;
        }, {passive: true});
        go(0);
    });

    // ---- Multi-photo picker: previews + x/10 counter + remove toggles ----
    document.querySelectorAll('[data-photos-field]').forEach((field) => {
        const input = field.querySelector('[data-photos-input]');
        const grid = field.querySelector('[data-photos-new]');
        const counter = field.querySelector('[data-photos-count]');
        const max = parseInt(field.dataset.max || '10', 10);
        const existingCount = () => [...field.querySelectorAll('[data-remove-photo]')]
            .filter((box) => !box.checked).length;
        const sync = () => {
            const total = existingCount() + (input?.files?.length || 0);
            if (counter) counter.textContent = counter.textContent.replace(/\d+/, Math.min(total, max));
            if (counter) counter.classList.toggle('!text-clay', total > max);
        };
        input?.addEventListener('change', () => {
            if (grid) {
                grid.innerHTML = '';
                [...(input.files || [])].slice(0, max).forEach((file) => {
                    const span = document.createElement('span');
                    span.className = 'photo-thumb';
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    span.appendChild(img);
                    grid.appendChild(span);
                });
            }
            sync();
        });
        field.querySelectorAll('[data-remove-photo]').forEach((box) =>
            box.addEventListener('change', sync));
        sync();
    });
