@php
    $palettes = config('themes.palettes', []);
    $defaultKey = config('themes.default_key', 'default');
    $currentThemeKey = $activeThemeKey ?? $defaultKey;
    if (!isset($palettes[$currentThemeKey])) {
        $currentThemeKey = $defaultKey;
    }
    $currentTheme = $palettes[$currentThemeKey] ?? [];
    $isGuestPicker = $isGuest ?? false;
@endphp

<style>
    .crm-theme-fab {
        position: fixed;
        right: 22px;
        bottom: 22px;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        border: 2px solid rgba(255, 255, 255, 0.9);
        background: var(--crm-theme-accent, {{ $currentTheme['accent'] ?? '#C8102E' }});
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22);
        cursor: pointer;
        z-index: 1055;
        transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.25s ease;
    }
    .crm-theme-fab:hover {
        transform: translateY(-2px) scale(1.05);
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.28);
    }
    .crm-theme-popover {
        position: fixed;
        right: 22px;
        bottom: 76px;
        width: 278px;
        background: #ffffff;
        border-radius: 16px;
        padding: 16px;
        box-shadow: 0 18px 48px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.08);
        border: 1px solid rgba(15, 23, 42, 0.08);
        z-index: 1056;
        display: none;
        animation: crmThemeFadeIn 0.16s ease-out;
    }
    .crm-theme-popover.show {
        display: block;
    }
    @keyframes crmThemeFadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .crm-theme-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0;
        line-height: 1.2;
    }
    .crm-theme-subtitle {
        font-size: 0.74rem;
        color: #64748b;
        margin: 3px 0 12px;
    }
    .crm-theme-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 12px;
    }
    .crm-theme-swatch {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        border-radius: 10px;
        border: 2px solid rgba(15, 23, 42, 0.12);
        cursor: pointer;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .crm-theme-swatch:hover {
        transform: scale(1.07);
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.16);
    }
    .crm-theme-swatch.active {
        border-color: #0f172a;
        box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px var(--crm-theme-accent, #C8102E);
    }
    .crm-theme-swatch .crm-check-icon {
        display: none;
        font-size: 0.9rem;
        color: #ffffff;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.45);
    }
    .crm-theme-swatch.active .crm-check-icon {
        display: inline-block;
    }
    .crm-theme-swatch[data-dark="0"].active .crm-check-icon {
        color: var(--crm-theme-accent, #C8102E);
        text-shadow: 0 1px 2px rgba(255, 255, 255, 0.85);
    }
    .crm-theme-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
        font-size: 0.75rem;
    }
    .crm-theme-active-name {
        font-weight: 600;
        color: #1e293b;
    }
    .crm-theme-hint {
        color: #94a3b8;
        font-size: 0.71rem;
    }
</style>

<button type="button"
        class="crm-theme-fab"
        id="crmThemeFab"
        title="Ubah Tema Warna"
        aria-label="Ubah Tema Warna"
        aria-expanded="false">
    <i class="fas fa-palette"></i>
</button>

<div class="crm-theme-popover" id="crmThemePopover" role="dialog" aria-label="Pilih Tema Warna">
    <p class="crm-theme-title">Tema warna</p>
    <p class="crm-theme-subtitle">
        {{ $isGuestPicker ? 'Tersimpan otomatis di browser Anda' : 'Tersimpan otomatis ke akun Anda' }}
    </p>

    <div class="crm-theme-grid">
        @foreach($palettes as $key => $palette)
            <button type="button"
                    class="crm-theme-swatch {{ $key === $currentThemeKey ? 'active' : '' }}"
                    data-theme-key="{{ $key }}"
                    data-theme-name="{{ $palette['name'] }}"
                    data-dark="{{ !empty($palette['is_dark']) ? '1' : '0' }}"
                    style="background: {{ $palette['swatch'] }};"
                    title="{{ $palette['name'] }}"
                    aria-label="{{ $palette['name'] }}">
                <i class="fas fa-check crm-check-icon"></i>
            </button>
        @endforeach
    </div>

    <div class="crm-theme-footer">
        <span class="crm-theme-active-name" id="crmThemeActiveName">{{ $currentTheme['name'] ?? 'Pramita Light (Default)' }}</span>
        <span class="crm-theme-hint">Esc untuk tutup</span>
    </div>
</div>

<script>
(function () {
    const palettes = @json($palettes);
    const defaultKey = @json($defaultKey);
    const isGuestMode = @json($isGuestPicker);
    const saveUrl = @json($isGuestPicker ? null : route('profile.theme'));
    const csrfToken = @json(csrf_token());

    const fab = document.getElementById('crmThemeFab');
    const popover = document.getElementById('crmThemePopover');
    const activeNameEl = document.getElementById('crmThemeActiveName');
    const swatches = document.querySelectorAll('.crm-theme-swatch');
    const loginThemeInput = document.getElementById('loginSidebarThemeInput');

    function applyTheme(key) {
        const p = palettes[key] || palettes[defaultKey];
        if (!p) return;

        const root = document.documentElement.style;
        root.setProperty('--crm-theme-accent', p.accent);
        root.setProperty('--crm-sidebar-bg', p.sidebar_bg);
        root.setProperty('--crm-sidebar-text', p.sidebar_text);
        root.setProperty('--crm-sidebar-icon', p.sidebar_icon);
        root.setProperty('--crm-sidebar-hover-bg', p.sidebar_hover_bg);
        root.setProperty('--crm-sidebar-hover-text', p.sidebar_hover_text);
        root.setProperty('--crm-sidebar-active-bg', p.sidebar_active_bg);
        root.setProperty('--crm-sidebar-active-text', p.sidebar_active_text);
        root.setProperty('--crm-sidebar-active-bar', p.sidebar_active_bar);
        root.setProperty('--crm-sidebar-border', p.sidebar_border);
        root.setProperty('--crm-submenu-bg', p.submenu_bg);
        root.setProperty('--crm-submenu-text', p.submenu_text);
        root.setProperty('--crm-header-line', p.header_line);
        root.setProperty('--crm-login-bg', p.login_bg);
        root.setProperty('--crm-login-btn', p.login_btn);
        root.setProperty('--crm-login-shadow', p.login_shadow);
        root.setProperty('--crm-login-focus', p.login_focus);
        root.setProperty('--crm-login-focus-ring', p.login_focus_ring);

        if (p.is_dark) {
            document.body.classList.add('sidebar-theme-dark');
        } else {
            document.body.classList.remove('sidebar-theme-dark');
        }

        if (activeNameEl) {
            activeNameEl.textContent = p.name;
        }

        swatches.forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.themeKey === key);
        });

        try {
            localStorage.setItem('crm_sidebar_theme', key);
        } catch (e) {}
    }

    function togglePopover(forceOpen) {
        if (!popover || !fab) return;
        const willOpen = typeof forceOpen === 'boolean' ? forceOpen : !popover.classList.contains('show');
        popover.classList.toggle('show', willOpen);
        fab.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    if (fab) {
        fab.addEventListener('click', function (e) {
            e.stopPropagation();
            togglePopover();
        });
    }

    swatches.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.dataset.themeKey;
            applyTheme(key);

            if (isGuestMode) {
                if (loginThemeInput) {
                    loginThemeInput.value = key;
                }
                try {
                    sessionStorage.setItem('crm_login_theme_picked', key);
                } catch (e) {}
            } else if (saveUrl) {
                fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ sidebar_theme: key })
                }).catch(function () {});
            }
        });
    });

    document.addEventListener('click', function (e) {
        if (popover && popover.classList.contains('show')) {
            if (!popover.contains(e.target) && fab && !fab.contains(e.target)) {
                togglePopover(false);
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && popover && popover.classList.contains('show')) {
            togglePopover(false);
        }
    });

    if (isGuestMode) {
        try {
            const pickedOnLogin = sessionStorage.getItem('crm_login_theme_picked');
            const saved = pickedOnLogin || localStorage.getItem('crm_sidebar_theme');
            if (saved && palettes[saved]) {
                applyTheme(saved);
            }
            if (pickedOnLogin && palettes[pickedOnLogin] && loginThemeInput) {
                loginThemeInput.value = pickedOnLogin;
            }
        } catch (e) {}
    } else {
        const serverKey = @json($currentThemeKey);
        try {
            sessionStorage.removeItem('crm_login_theme_picked');
            localStorage.setItem('crm_sidebar_theme', serverKey);
        } catch (e) {}
    }
})();
</script>
