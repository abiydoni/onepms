<!-- Top Navbar -->
<header class="bg-white border-b border-slate-200 sticky top-0 z-40">
    <div class="flex items-center justify-between px-4 py-2">
        <!-- Logo & Main Menu -->
        <div class="flex items-center gap-8">
            <a href="<?= base_url() ?>" onclick="switchModule('dashboard')" class="text-xl font-bold text-pms-primary flex items-center gap-2 hover:opacity-80 transition-opacity">
                <i class="cil-building"></i> <?= ld('App.app_short') ?>
            </a>
            <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-slate-600">
                <?php 
                $currentLocale = service('request')->getLocale();
                $nameField = $currentLocale == 'id' ? 'name_id' : 'name_en';
                
                foreach ($authorized_menu ?? [] as $mod): ?>
                    <a href="javascript:void(0)" 
                       onclick="switchModule('<?= esc($mod['module_key']) ?>')" 
                       data-text="<?= esc($mod[$nameField]) ?>" 
                       class="module-link hover:text-pms-primary transition-colors"><?= esc($mod[$nameField]) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <!-- Right Side: Lang, User, Theme -->
        <div class="flex items-center gap-4">
            <?php $activeLang = config('App')->defaultLocale; ?>
            <div class="flex items-center bg-slate-100/80 rounded-full p-1 border border-slate-200/60 shadow-inner">
                <a href="<?= base_url('home/setLang/id') ?>" 
                   class="flex items-center gap-2 px-3 py-1.5 rounded-full text-[10px] font-black tracking-wider transition-all duration-300 <?= $activeLang == 'id' ? 'bg-white text-pms-primary shadow-sm scale-105' : 'text-slate-400 hover:text-slate-600' ?>">
                    <span class="w-4 h-3 bg-slate-200 rounded-sm overflow-hidden flex items-center justify-center text-[8px]">🇮🇩</span> ID
                </a>
                <a href="<?= base_url('home/setLang/en') ?>" 
                   class="flex items-center gap-2 px-3 py-1.5 rounded-full text-[10px] font-black tracking-wider transition-all duration-300 <?= $activeLang == 'en' ? 'bg-white text-pms-primary shadow-sm scale-105' : 'text-slate-400 hover:text-slate-600' ?>">
                    <span class="w-4 h-3 bg-slate-200 rounded-sm overflow-hidden flex items-center justify-center text-[8px]">🇺🇸</span> EN
                </a>
            </div>

            <!-- User & Logout -->
            <div class="flex items-center gap-4 pl-4 border-l border-slate-200">
                <div class="text-right hidden sm:block">
                    <p class="text-xs font-bold leading-none text-slate-800"><?= session()->get('pms_user_name') ?? 'Guest' ?></p>
                    <p class="text-[10px] text-slate-500"><?= session()->get('pms_user_role') ?? 'Visitor' ?></p>
                </div>
                <?php 
                    $fullName = session()->get('pms_user_name') ?? 'User';
                    $names = explode(' ', $fullName);
                    $initials = strtoupper(substr($names[0], 0, 1) . (isset($names[1]) ? substr($names[1], 0, 1) : ''));
                ?>
                <div class="w-8 h-8 rounded-full bg-pms-primary text-white flex items-center justify-center font-black text-[10px] shadow-sm">
                    <?= $initials ?>
                </div>
                
                <a href="javascript:void(0)" 
                   onclick="confirmLogout()" 
                   class="w-8 h-8 rounded-xl bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all shadow-sm" 
                   title="Logout">
                    <i class="cil-account-logout font-bold"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Icon Shortcuts (Dynamic Sub-Menu) -->
    <div id="icon-bar" class="bg-slate-50 px-4 py-2 border-t border-slate-100 flex gap-2 overflow-x-auto no-scrollbar min-h-[75px]">
        <!-- Content will be injected by JS -->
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
            $jsSubMenus[$modKey][] = [
                'label' => $subLabel,
                'icon'  => $sub['icon'],
                'color' => $sub['color']
            ];

            $jsSidebarOptions[$subLabel] = [];
            foreach ($sub['items'] as $item) {
                $jsSidebarOptions[$subLabel][] = [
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
        background-color: #ffffff !important;
        color: #3b82f6 !important;
        border-left: 4px solid #3b82f6 !important;
        font-weight: 800 !important;
        box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1) !important;
        transform: translateX(4px);
    }
    .pms-sidebar-active i {
        color: #3b82f6 !important;
        opacity: 1 !important;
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
                window.location.href = '<?= base_url('logout') ?>';
            }
        });
    }

    function switchModule(moduleKey) {
        const bar = document.getElementById('icon-bar');
        const links = document.querySelectorAll('.module-link');
        
        links.forEach(link => {
            const onclick = link.getAttribute('onclick') || '';
            if (onclick.includes(`'${moduleKey}'`)) {
                link.classList.add('pms-primary-text');
            } else {
                link.classList.remove('pms-primary-text');
            }
        });

        let html = '';
        const items = subMenus[moduleKey] || [];
        
        if (items.length > 0) {
            items.forEach(item => {
                html += `
                    <button onclick="switchSidebar('${item.label}', this)" 
                            data-label="${item.label}"
                            data-color="${item.color}"
                            class="submenu-icon flex-shrink-0 group flex flex-col items-center justify-center p-2 rounded-2xl w-24 h-20">
                        <div class="icon-box w-10 h-10 rounded-xl flex items-center justify-center mb-1 transition-colors">
                            ${pmsRenderIcon(item.icon, 'w-6 h-6', 'text-lg')}
                        </div>
                        <span class="label-text text-[10px] text-center font-medium leading-tight text-slate-500 line-clamp-2">${item.label}</span>
                    </button>
                `;
            });
        }
        bar.innerHTML = html;
        localStorage.setItem('pms_active_module', moduleKey);

        const currentUrl = window.location.href;
        let activeLabel = null;

        if (subMenus[moduleKey]) {
            for (const item of subMenus[moduleKey]) {
                const options = sidebarOptions[item.label] || [];
                const match = options.find(opt => {
                    try {
                        if (!opt.url || opt.url === '#' || opt.url === '') return false;
                        const linkUrl = new URL(opt.url, baseUrl).href.split('#')[0].replace(/\/$/, '');
                        const currUrl = new URL(window.location.href).href.split('#')[0].replace(/\/$/, '');
                        return linkUrl === currUrl;
                    } catch(e) { return false; }
                });
                
                if (match) {
                    activeLabel = item.label;
                    break;
                }
            }
        }

        const finalLabel = activeLabel || (items.length > 0 ? items[0].label : null);
        if (finalLabel) {
            const targetBtn = bar.querySelector(`[data-label="${finalLabel}"]`);
            switchSidebar(finalLabel, targetBtn);
        }
    }

    function switchSidebar(itemLabel, btn) {
        const nav = document.getElementById('sidebar-nav');
        const title = document.getElementById('sidebar-title');
        if (!nav) return;
        
        const currentLocale = '<?= service('request')->getLocale() ?>';
        if (title) {
            const menuText = currentLocale === 'id' ? 'Menu ' : ' Menu';
            title.innerText = currentLocale === 'id' ? menuText + itemLabel : itemLabel + menuText;
        }
        localStorage.setItem('pms_active_submenu', itemLabel);

        if (btn) {
            document.querySelectorAll('.submenu-icon').forEach(b => {
                const iconBox = b.querySelector('.icon-box');
                const labelText = b.querySelector('.label-text');
                const color = b.getAttribute('data-color');
                b.classList.remove('pms-theme-border', 'pms-theme-bg');
                if (iconBox) iconBox.className = `icon-box w-10 h-10 rounded-lg flex items-center justify-center mb-1 transition-colors bg-${color}-50 text-${color}-600 group-hover:bg-${color}-600 group-hover:text-white`;
                if (labelText) { labelText.classList.remove('pms-primary-text'); labelText.classList.add('text-slate-500'); }
            });

            btn.classList.add('pms-theme-border', 'pms-theme-bg');
            const iconBox = btn.querySelector('.icon-box');
            const labelText = btn.querySelector('.label-text');
            const color = btn.getAttribute('data-color');
            if (iconBox) iconBox.className = `icon-box w-10 h-10 rounded-lg flex items-center justify-center mb-1 transition-colors bg-white text-${color}-600 shadow-sm`;
            if (labelText) { labelText.classList.remove('text-slate-500'); labelText.classList.add('pms-primary-text'); }
        }
        
        let html = '';
        const currentUrlStr = new URL(window.location.href).href.split('#')[0].replace(/\/$/, '');
        const options = sidebarOptions[itemLabel] || [];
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
                <a href="${href}" class="flex items-center gap-2.5 py-1.5 px-3 rounded-lg mb-0.5 transition-all duration-300 ${activeClass} text-sm">
                    ${pmsRenderIcon(opt.icon, 'w-4 h-4', 'text-xs opacity-70')}
                    <span class="font-medium">${opt.label}</span>
                    ${href !== '#' ? '<i class="cil-arrow-right ml-auto text-[10px] opacity-20"></i>' : ''}
                </a>
            `;
        });
        
        nav.innerHTML = html;
    }

    window.addEventListener('DOMContentLoaded', () => {
        const currentUrl = window.location.href;
        let activeModule = 'dashboard';

        <?php foreach ($authorized_menu ?? [] as $mod): ?>
            if (currentUrl.includes('<?= str_replace('_', '-', $mod['module_key']) ?>')) {
                activeModule = '<?= $mod['module_key'] ?>';
            }
        <?php endforeach; ?>

        switchModule(activeModule);
    });
</script>
