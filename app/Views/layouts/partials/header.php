<!-- Top Navbar -->
<header class="flex-shrink-0 bg-white border-b border-slate-200 z-40 w-full">
    <div class="flex items-center justify-between gap-2 xl:gap-3 px-3 py-1.5 w-full">
        <!-- Sidebar Toggle & Logo -->
        <div class="flex items-center gap-2 flex-shrink-0">
            <button type="button"
                    id="sidebar-toggle-btn"
                    onclick="togglePmsSidebar()"
                    class="w-7 h-7 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-pms-primary flex items-center justify-center transition-colors"
                    title="Toggle Sidebar">
                <i class="cil-menu text-sm font-bold"></i>
            </button>
            <a href="<?= base_url() ?>" onclick="switchModule('dashboard')" class="text-base xl:text-lg font-extrabold text-pms-primary flex items-center gap-1.5 hover:opacity-80 transition-opacity whitespace-nowrap">
                <i class="cil-building"></i> <?= ld('App.app_short') ?>
            </a>
        </div>

        <!-- Main Module Navigation (Responsive Priority+ with Auto "More" Overflow Dropdown) -->
        <div class="flex-1 min-w-0 flex items-center">
            <nav id="top-module-nav" class="flex items-center gap-0.5 xl:gap-1 min-w-0 w-full text-[12px] xl:text-[13px] font-medium text-slate-600">
                <?php
                $currentLocale = service('request')->getLocale();
                $nameField = $currentLocale == 'id' ? 'name_id' : 'name_en';
                $ssrNav = pms_resolve_active_nav($authorized_menu ?? [], $currentLocale);

                foreach ($authorized_menu ?? [] as $mod):
                    $isModActive = (($mod['module_key'] ?? '') === $ssrNav['module_key']);
                ?>
                    <a href="javascript:void(0)"
                       data-module="<?= esc($mod['module_key']) ?>"
                       onclick="switchModule('<?= esc($mod['module_key']) ?>')"
                       data-text="<?= esc($mod[$nameField]) ?>"
                       class="module-link flex-shrink-0 px-2 xl:px-2.5 py-1 rounded-lg hover:bg-slate-100 hover:text-pms-primary transition-colors <?= $isModActive ? 'pms-primary-text bg-blue-50/80' : '' ?>"><?= esc($mod[$nameField]) ?></a>
                <?php endforeach; ?>

                <!-- Overflow "More" Dropdown (shown automatically only if viewport is too narrow) -->
                <div id="nav-more-wrap" class="relative hidden flex-shrink-0 ml-0.5">
                    <button type="button"
                            id="nav-more-btn"
                            onclick="toggleNavMore(event)"
                            class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-[12px] font-semibold text-slate-600 hover:bg-slate-100 hover:text-pms-primary transition-colors whitespace-nowrap">
                        <span><?= $currentLocale == 'id' ? 'Lainnya' : 'More' ?></span>
                        <i class="cil-chevron-bottom text-[10px]"></i>
                    </button>
                    <div id="nav-more-menu"
                         class="hidden absolute right-0 top-full mt-1.5 min-w-[170px] bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 z-50 flex flex-col">
                    </div>
                </div>
            </nav>
        </div>

        <!-- Right Side: Lang, User, Logout -->
        <div class="flex items-center gap-2 xl:gap-3 flex-shrink-0">
            <?php $activeLang = service('request')->getLocale() ?: config('App')->defaultLocale; ?>
            <div class="flex items-center bg-slate-100 rounded-full p-0.5 border border-slate-200/80">
                <a href="<?= base_url('home/setLang/id') ?>"
                   class="flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black tracking-wide transition-all <?= $activeLang == 'id' ? 'bg-white text-pms-primary shadow-sm' : 'text-slate-400 hover:text-slate-600' ?>">
                    ID
                </a>
                <a href="<?= base_url('home/setLang/en') ?>"
                   class="flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black tracking-wide transition-all <?= $activeLang == 'en' ? 'bg-white text-pms-primary shadow-sm' : 'text-slate-400 hover:text-slate-600' ?>">
                    EN
                </a>
            </div>

            <!-- Team Chat Shortcut (Telegram-style with live unread badge) -->
            <?php $chatUnread = (int) ($chat_unread_total ?? 0); ?>
            <a href="<?= base_url('chat') ?>"
               id="pms-header-chat-btn"
               title="<?= $currentLocale == 'id' ? 'Pesan & Chat Tim' : 'Team Chat' ?>"
               class="relative w-7 h-7 rounded-full bg-sky-50 hover:bg-[#3390ec] text-[#3390ec] hover:text-white flex items-center justify-center transition-colors flex-shrink-0">
                <i class="fa-solid fa-paper-plane text-[11px]"></i>
                <span id="pms-header-chat-badge"
                      data-chat-unread-badge="1"
                      class="<?= $chatUnread > 0 ? 'inline-flex' : 'hidden' ?> absolute -top-1 -right-1 min-w-[16px] h-[16px] px-1 rounded-full bg-rose-500 text-white text-[9px] font-black items-center justify-center shadow"><?= $chatUnread > 99 ? '99+' : $chatUnread ?></span>
            </a>

            <!-- User & Logout -->
            <div class="flex items-center gap-2 pl-2.5 border-l border-slate-200">
                <div class="text-right hidden xl:block max-w-[110px]">
                    <p class="text-[11px] font-bold leading-tight text-slate-800 truncate" title="<?= esc(session()->get('pms_user_name') ?? 'Guest') ?>"><?= esc(session()->get('pms_user_name') ?? 'Guest') ?></p>
                    <p class="text-[9.5px] leading-tight text-slate-400 truncate" title="<?= esc(session()->get('pms_user_role') ?? 'Visitor') ?>"><?= esc(session()->get('pms_user_role') ?? 'Visitor') ?></p>
                </div>
                <?php
                    $fullName = session()->get('pms_user_name') ?? 'User';
                    $names = explode(' ', $fullName);
                    $initials = strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                ?>
                <div class="w-7 h-7 rounded-full bg-pms-primary text-white flex items-center justify-center font-black text-[10px] shadow-sm flex-shrink-0"
                     title="<?= esc($fullName) ?> (<?= esc(session()->get('pms_user_role') ?? 'Visitor') ?>)">
                    <?= $initials ?>
                </div>

                <a href="javascript:void(0)"
                   onclick="confirmLogout()"
                   class="w-7 h-7 rounded-lg bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all shadow-sm flex-shrink-0"
                   title="Logout">
                    <i class="cil-account-logout text-xs font-bold"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Icon Shortcuts (Compact Sub-Menu Ribbon - Server-Rendered to Prevent Flicker) -->
    <div id="icon-bar"
         data-ssr-module="<?= esc($ssrNav['module_key']) ?>"
         data-ssr-subkey="<?= esc($ssrNav['active_sub_key']) ?>"
         class="bg-slate-50 px-3 py-1.5 border-t border-slate-200/70 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
        <?php foreach ($ssrNav['sub_menus'] as $sub): ?>
            <?php
                $subColor   = preg_replace('/[^a-z]/', '', strtolower((string) ($sub['color'] ?: 'blue'))) ?: 'blue';
                $subActive  = ! empty($sub['is_active']);
                $btnActive  = $subActive ? 'pms-theme-border pms-theme-bg' : '';
                $boxClasses = $subActive
                    ? "bg-white text-{$subColor}-600 shadow-sm"
                    : "bg-{$subColor}-50 text-{$subColor}-600 group-hover:bg-{$subColor}-600 group-hover:text-white";
                $lblClasses = $subActive ? 'pms-primary-text' : 'text-slate-600';
            ?>
            <button type="button"
                    onclick="switchSidebar('<?= esc($sub['key'], 'js') ?>', '<?= esc($sub['label'], 'js') ?>', this)"
                    data-subkey="<?= esc($sub['key']) ?>"
                    data-label="<?= esc($sub['label']) ?>"
                    data-color="<?= esc($subColor) ?>"
                    class="submenu-icon flex-shrink-0 group inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white/70 hover:bg-white <?= $btnActive ?>">
                <div class="icon-box relative w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors <?= $boxClasses ?>">
                    <?= pms_render_icon($sub['icon'], 'w-4 h-4', 'text-sm') ?>
                    <?php if ($sub['key'] === 'internal_chat'): ?>
                    <span data-chat-unread-badge="1"
                          class="<?= $chatUnread > 0 ? 'inline-flex' : 'hidden' ?> absolute -top-1.5 -right-1.5 min-w-[16px] h-[16px] px-1 rounded-full bg-rose-500 text-white text-[9px] font-black items-center justify-center shadow"><?= $chatUnread > 99 ? '99+' : $chatUnread ?></span>
                    <?php endif; ?>
                </div>
                <span class="label-text text-xs font-semibold whitespace-nowrap <?= $lblClasses ?>"><?= esc($sub['label']) ?></span>
            </button>
        <?php endforeach; ?>
    </div>
</header>

<?php
    // Persiapkan data Menu untuk JavaScript
    $jsSubMenus = [];
    $jsSidebarOptions = [];
    $baseUrl = rtrim(base_url(), '/') . '/';
    $currentLocale = service('request')->getLocale();
    $nameField = $currentLocale == 'id' ? 'name_id' : 'name_en';

    $jsSubMenus = [];
    $jsSidebarOptions = [];
    foreach ($authorized_menu ?? [] as $mod) {
        $modKey = $mod['module_key'];
        $jsSubMenus[$modKey] = [];
        foreach ($mod['sub_menus'] as $sub) {
            $subLabel = $sub[$nameField];
            $subUid   = $modKey . '::' . ($sub['sub_key'] ?? $sub['id']);
            $jsSubMenus[$modKey][] = [
                'key'   => $subUid,
                'label' => $subLabel,
                'icon'  => $sub['icon'],
                'color' => $sub['color']
            ];

            $jsSidebarOptions[$subUid] = [];
            foreach ($sub['items'] as $item) {
                $jsSidebarOptions[$subUid][] = [
                    'label' => $item[$nameField],
                    'icon'  => $item['icon'],
                    'url'   => $item['route'] ? (str_starts_with($item['route'], 'http') ? $item['route'] : $baseUrl . ltrim($item['route'], '/')) : '#'
                ];
            }
        }
    }
    // Debug helper
    echo "<!-- MENU_DEBUG: " . count($authorized_menu ?? []) . " modules loaded -->";
?>
<style>
    .pms-sidebar-active {
        background-color: #eff6ff !important;
        color: #1d4ed8 !important;
        border-left: 3px solid #3b82f6 !important;
        font-weight: 700 !important;
        box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05) !important;
    }
    .pms-sidebar-active i {
        color: #3b82f6 !important;
        opacity: 1 !important;
    }
    #nav-more-menu .module-link {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: 100%;
        padding: 0.45rem 0.85rem;
        border-radius: 0;
        text-align: left;
    }
    #nav-more-menu .module-link::after {
        display: none;
    }
</style>
<script>
    const subMenus = <?= json_encode($jsSubMenus) ?>;
    const baseUrl = '<?= $baseUrl ?>';
    const sidebarOptions = <?= json_encode($jsSidebarOptions) ?>;

    function pmsIsImageIcon(icon) {
        if (!icon) return false;
        const s = String(icon).trim();
        return s.includes('/') || /\.(png|svg|webp|jpe?g|gif|ico)(\?.*)?$/i.test(s);
    }

    function pmsRenderIcon(icon, imgClass = 'w-4 h-4', iconClass = '') {
        const s = String(icon || 'cil-menu').trim();
        if (pmsIsImageIcon(s)) {
            const src = /^https?:\/\//i.test(s) ? s : (baseUrl + s.replace(/^\/+/, ''));
            return `<img src="${src}" alt="icon" class="${imgClass} object-contain inline-block flex-shrink-0">`;
        }
        return `<i class="${s} ${iconClass}"></i>`;
    }

    function confirmLogout() {
        Swal.fire({
            title: '<?= ld("App.confirm") ?>?',
            text: "<?= ld("App.logout") ?>?",
            icon: 'warning',
            heightAuto: false,
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#ef4444',
            confirmButtonText: '<?= ld("App.logout") ?>!',
            cancelButtonText: '<?= ld("App.cancel") ?>',
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-6 py-2 font-bold',
                cancelButton: 'rounded-xl px-6 py-2 font-bold'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                localStorage.removeItem('pms_active_module');
                localStorage.removeItem('pms_active_submenu');
                localStorage.removeItem('pms_last_clicked_sidebar');
                window.location.href = '<?= base_url('logout') ?>';
            }
        });
    }

    function togglePmsSidebar(forceMobileState) {
        const isMobile = window.innerWidth < 768;
        const backdrop = document.getElementById('sidebar-backdrop');
        if (isMobile) {
            const shouldOpen = typeof forceMobileState === 'boolean'
                ? forceMobileState
                : !document.body.classList.contains('sidebar-mobile-open');
            document.body.classList.toggle('sidebar-mobile-open', shouldOpen);
            if (backdrop) backdrop.classList.toggle('hidden', !shouldOpen);
        } else {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('pms_sidebar_collapsed', collapsed ? '1' : '0');
        }
    }

    function toggleNavMore(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('nav-more-menu');
        if (menu) menu.classList.toggle('hidden');
    }

    function updateNavMoreActiveState() {
        const moreMenu = document.getElementById('nav-more-menu');
        const moreBtn = document.getElementById('nav-more-btn');
        if (!moreMenu || !moreBtn) return;
        const hasActive = !!moreMenu.querySelector('.module-link.pms-primary-text');
        moreBtn.classList.toggle('pms-primary-text', hasActive);
        moreBtn.classList.toggle('bg-blue-50', hasActive);
    }

    let lastTopNavWidth = -1;
    function reflowTopNav(force = false) {
        const nav = document.getElementById('top-module-nav');
        const moreWrap = document.getElementById('nav-more-wrap');
        const moreMenu = document.getElementById('nav-more-menu');
        if (!nav || !moreWrap || !moreMenu) return;

        const availableWidth = nav.clientWidth;
        if (availableWidth <= 0) return;

        // Fast no-op when width unchanged & not forced (prevents DOM thrash/flicker)
        if (!force && availableWidth === lastTopNavWidth) return;

        // Fast no-op if nothing is in More dropdown and everything already fits cleanly
        if (moreMenu.children.length === 0 && nav.scrollWidth <= availableWidth + 1) {
            lastTopNavWidth = availableWidth;
            return;
        }

        lastTopNavWidth = availableWidth;

        // 1. Move all links back into the main nav bar first
        const overflowed = Array.from(moreMenu.querySelectorAll('.module-link'));
        overflowed.forEach(link => nav.insertBefore(link, moreWrap));
        moreWrap.classList.add('hidden');
        moreMenu.classList.add('hidden');

        // 2. Move trailing items into the More dropdown only if nav actually overflows
        if (nav.scrollWidth > availableWidth + 1) {
            moreWrap.classList.remove('hidden');
            const navLinks = Array.from(nav.querySelectorAll(':scope > .module-link'));
            for (let i = navLinks.length - 1; i >= 0; i--) {
                if (nav.scrollWidth <= availableWidth + 1) break;
                moreMenu.insertBefore(navLinks[i], moreMenu.firstChild);
            }
        }
        updateNavMoreActiveState();
    }

    document.addEventListener('click', (e) => {
        const moreWrap = document.getElementById('nav-more-wrap');
        const moreMenu = document.getElementById('nav-more-menu');
        if (moreWrap && moreMenu && !moreWrap.contains(e.target)) {
            moreMenu.classList.add('hidden');
        }
    });

    function switchModule(moduleKey) {
        const bar = document.getElementById('icon-bar');
        const links = document.querySelectorAll('.module-link');

        links.forEach(link => {
            const modAttr = link.getAttribute('data-module') || '';
            const onclick = link.getAttribute('onclick') || '';
            if (modAttr === moduleKey || onclick.includes(`'${moduleKey}'`)) {
                link.classList.add('pms-primary-text', 'bg-blue-50/80');
            } else {
                link.classList.remove('pms-primary-text', 'bg-blue-50/80');
            }
        });

        const moreMenu = document.getElementById('nav-more-menu');
        if (moreMenu) moreMenu.classList.add('hidden');
        updateNavMoreActiveState();

        let html = '';
        const items = subMenus[moduleKey] || [];

        if (items.length > 0) {
            items.forEach(item => {
                const safeKey   = String(item.key || item.label).replace(/'/g, "\\'");
                const safeLabel = String(item.label || '').replace(/'/g, "\\'");
                html += `
                    <button onclick="switchSidebar('${safeKey}', '${safeLabel}', this)"
                            data-subkey="${item.key}"
                            data-label="${item.label}"
                            data-color="${item.color}"
                            class="submenu-icon flex-shrink-0 group inline-flex items-center gap-2 px-2.5 py-1.5 rounded-xl bg-white/70 hover:bg-white transition-all">
                        <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors">
                            ${pmsRenderIcon(item.icon, 'w-4 h-4', 'text-sm')}
                        </div>
                        <span class="label-text text-xs font-semibold whitespace-nowrap text-slate-600">${item.label}</span>
                    </button>
                `;
            });
        }
        bar.innerHTML = html;
        bar.setAttribute('data-ssr-module', moduleKey);
        localStorage.setItem('pms_active_module', moduleKey);

        let activeItem = null;

        if (subMenus[moduleKey]) {
            for (const item of subMenus[moduleKey]) {
                const options = sidebarOptions[item.key] || [];
                const match = options.find(opt => {
                    try {
                        if (!opt.url || opt.url === '#' || opt.url === '') return false;
                        const linkUrl = new URL(opt.url, baseUrl).href.split('#')[0].replace(/\/$/, '');
                        const currUrl = new URL(window.location.href).href.split('#')[0].replace(/\/$/, '');
                        return linkUrl === currUrl;
                    } catch(e) { return false; }
                });

                if (match) {
                    activeItem = item;
                    break;
                }
            }
        }

        const finalItem = activeItem || (items.length > 0 ? items[0] : null);
        if (finalItem) {
            const targetBtn = bar.querySelector(`[data-subkey="${finalItem.key}"]`);
            switchSidebar(finalItem.key, finalItem.label, targetBtn);
        }
    }

    function switchSidebar(subKey, itemLabel, btn) {
        const nav = document.getElementById('sidebar-nav');
        const title = document.getElementById('sidebar-title');
        if (!nav) return;

        // Backward-compat if called with (label, btn)
        if (typeof itemLabel !== 'string') {
            btn = itemLabel;
            itemLabel = subKey;
        }

        const currentLocale = '<?= service('request')->getLocale() ?>';
        if (title) {
            const menuText = currentLocale === 'id' ? 'Menu ' : ' Menu';
            title.innerText = currentLocale === 'id' ? menuText + itemLabel : itemLabel + menuText;
        }
        localStorage.setItem('pms_active_submenu', subKey);

        if (btn) {
            document.querySelectorAll('.submenu-icon').forEach(b => {
                const iconBox = b.querySelector('.icon-box');
                const labelText = b.querySelector('.label-text');
                const color = b.getAttribute('data-color');
                b.classList.remove('pms-theme-border', 'pms-theme-bg');
                if (iconBox) iconBox.className = `icon-box w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors bg-${color}-50 text-${color}-600 group-hover:bg-${color}-600 group-hover:text-white`;
                if (labelText) { labelText.classList.remove('pms-primary-text'); labelText.classList.add('text-slate-600'); }
            });

            btn.classList.add('pms-theme-border', 'pms-theme-bg');
            const iconBox = btn.querySelector('.icon-box');
            const labelText = btn.querySelector('.label-text');
            const color = btn.getAttribute('data-color');
            if (iconBox) iconBox.className = `icon-box w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 transition-colors bg-white text-${color}-600 shadow-sm`;
            if (labelText) { labelText.classList.remove('text-slate-600'); labelText.classList.add('pms-primary-text'); }
        }

        let html = '';
        const currentUrlStr = new URL(window.location.href).href.split('#')[0].replace(/\/$/, '');
        const options = sidebarOptions[subKey] || sidebarOptions[itemLabel] || [];
        const lastClickedLabel = localStorage.getItem('pms_last_clicked_sidebar');

        let exactMatchFound = false;

        // Pass 1: Check if last clicked item matches the current URL
        options.forEach((opt) => {
            const href = opt.url || '#';
            if (href !== '#' && href !== '') {
                try {
                    const linkUrlStr = new URL(href, baseUrl).href.split('#')[0].replace(/\/$/, '');
                    if (linkUrlStr === currentUrlStr && opt.label === lastClickedLabel) {
                        exactMatchFound = true;
                    }
                } catch(e) {}
            }
        });

        let hasActiveItem = false;

        // Pass 2: Render with logic
        options.forEach((opt) => {
            const href = opt.url || '#';
            let itemIsActive = false;

            if (href !== '#' && href !== '') {
                try {
                    const linkUrlStr = new URL(href, baseUrl).href.split('#')[0].replace(/\/$/, '');
                    if (linkUrlStr === currentUrlStr) {
                        if (exactMatchFound) {
                            if (opt.label === lastClickedLabel) itemIsActive = true;
                        } else if (!hasActiveItem) {
                            itemIsActive = true;
                            hasActiveItem = true;
                        }
                    }
                } catch(e) {}
            }

            const activeClass = itemIsActive ? 'pms-sidebar-active' : 'text-slate-600 hover:bg-slate-50 hover:text-pms-primary';

            html += `
                <a href="${href}" class="flex items-center gap-2 py-1.5 px-2.5 rounded-lg mb-0.5 transition-colors ${activeClass} text-[13px]">
                    ${pmsRenderIcon(opt.icon, 'w-4 h-4', 'text-xs opacity-70 flex-shrink-0')}
                    <span class="font-medium truncate">${opt.label}</span>
                    ${href !== '#' ? '<i class="cil-arrow-right ml-auto text-[10px] opacity-25 flex-shrink-0"></i>' : ''}
                </a>
            `;
        });

        nav.innerHTML = html;
        nav.setAttribute('data-ssr-subkey', subKey);
        const iconBar = document.getElementById('icon-bar');
        if (iconBar) iconBar.setAttribute('data-ssr-subkey', subKey);
    }

    window.addEventListener('DOMContentLoaded', () => {
        const barEl = document.getElementById('icon-bar');
        const ssrMod = barEl ? (barEl.getAttribute('data-ssr-module') || '') : '';
        const ssrSub = barEl ? (barEl.getAttribute('data-ssr-subkey') || '') : '';

        if (ssrMod) {
            // SSR already painted top module, sub-menu ribbon, and sidebar on first byte — skip redundant innerHTML rewrite!
            localStorage.setItem('pms_active_module', ssrMod);
            if (ssrSub) localStorage.setItem('pms_active_submenu', ssrSub);
        } else {
            const authorizedKeys = <?= json_encode(array_values(array_column($authorized_menu ?? [], 'module_key'))) ?>;
            const fallbackMod = authorizedKeys.includes('dashboard') ? 'dashboard' : (authorizedKeys[0] || '');
            if (fallbackMod) switchModule(fallbackMod);
        }

        reflowTopNav();
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => reflowTopNav(true));
        }

        const navEl = document.getElementById('top-module-nav');
        if (navEl && typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => reflowTopNav()).observe(navEl);
        }
        window.addEventListener('resize', () => {
            reflowTopNav();
            if (window.innerWidth >= 768) {
                document.body.classList.remove('sidebar-mobile-open');
                const backdrop = document.getElementById('sidebar-backdrop');
                if (backdrop) backdrop.classList.add('hidden');
            }
        });
    });
</script>
