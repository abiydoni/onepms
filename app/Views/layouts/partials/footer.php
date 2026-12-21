<!-- Docked Status Bar (Flush at bottom of App Shell, never floating) -->
<?php
$footerBizDate = ! empty($active_business_date)
    ? (string) $active_business_date
    : \App\Models\JournalEntryModel::getActiveBusinessDate();
?>
<footer class="flex-shrink-0 bg-pms-dark text-slate-300 px-4 py-1.5 border-t border-slate-800 z-30 flex flex-wrap justify-between items-center gap-x-4 gap-y-1 text-[10px] font-semibold tracking-wider">
    <div class="flex items-center gap-4 min-w-0">
        <span class="flex items-center gap-1.5 whitespace-nowrap"><i class="cil-user text-slate-400"></i> User: <strong class="text-white"><?= esc(session()->get('pms_user_name') ?? 'Guest') ?></strong></span>
        <span class="hidden sm:flex items-center gap-1.5 border-l border-slate-700 pl-3 whitespace-nowrap" title="Hotel Business Date (Night Audit)">
            <i class="cil-calendar text-sky-400"></i>
            <span class="text-slate-400">Biz Date:</span>
            <strong id="pms-footer-bdate" class="text-white font-mono"><?= date('d-M-Y (D)', strtotime($footerBizDate)) ?></strong>
        </span>
        <span class="hidden md:flex items-center gap-1.5 border-l border-slate-700 pl-3 whitespace-nowrap"><i class="cil-clock text-slate-400"></i> Shift: 1</span>
    </div>
    <div class="flex items-center gap-4">
        <span class="text-sky-400 font-bold whitespace-nowrap"><?= ld('App.app_name') ?> v1.0.0</span>
        <span class="border-l border-slate-700 pl-3 flex items-center gap-1.5 whitespace-nowrap">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span> Database: Online
        </span>
    </div>
</footer>

<!-- Global Scripts -->
<script>
    /**
     * Standardized SweetAlert2 Helper
     * Usage: pmsAlert('Success', 'Action completed', 'success')
     */
    function pmsAlert(title, text, icon = 'info', confirmBtnText = 'OK') {
        const colors = {
            success: '<?= get_master_setting("success_color") ?>',
            danger: '<?= get_master_setting("danger_color") ?>',
            warning: '<?= get_master_setting("warning_color") ?>',
            info: '<?= get_master_setting("primary_color") ?>',
        };

        return Swal.fire({
            title: title,
            text: text,
            icon: icon,
            heightAuto: false,
            confirmButtonColor: colors[icon] || colors.info,
            confirmButtonText: confirmBtnText,
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-8 py-2 font-bold uppercase tracking-wider text-xs'
            }
        });
    }

    /**
     * Global Modal Helpers — lock background scroll & prevent clicking menus behind modals
     */
    function pmsOpenModal(id) {
        const m = typeof id === 'string' ? document.getElementById(id) : id;
        if (!m) return;
        m.classList.remove('hidden');
        m.classList.add('flex');
        const mainEl = document.getElementById('pms-main');
        if (mainEl) mainEl.classList.add('overflow-hidden');
        if (typeof window.pmsInitSearchSelects === 'function') {
            window.pmsInitSearchSelects(m);
            window.pmsSyncSearchSelects(m);
        }
    }

    function pmsCloseModal(id) {
        if (typeof window.pmsCloseSearchSelectPanel === 'function') {
            window.pmsCloseSearchSelectPanel();
        }
        const m = typeof id === 'string' ? document.getElementById(id) : id;
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        if (!pmsHasOpenModal()) {
            const mainEl = document.getElementById('pms-main');
            if (mainEl) mainEl.classList.remove('overflow-hidden');
        }
    }

    function pmsHasOpenModal() {
        return document.body.classList.contains('swal2-shown')
            || document.querySelectorAll('.pms-modal-backdrop:not(.hidden)').length > 0;
    }

    // Close active modal on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.pms-modal-backdrop:not(.hidden)').forEach(m => pmsCloseModal(m));
        }
    });

    /**
     * Global SweetAlert2 Confirmation Helper for Delete / Toggle Status / Check-Out / Default forms.
     * Supports both:
     *   pmsConfirmSubmit(form, { title, text, html, icon, confirmText, confirmColor, danger })
     *   pmsConfirmSubmit(form, title, text, confirmText, danger)
     */
    function pmsConfirmSubmit(form, optsOrTitle = {}, textArg = null, confirmTextArg = null, dangerArg = false) {
        if (!form) return false;
        if (form.dataset.confirmed === '1') {
            form.dataset.confirmed = '';
            return true;
        }

        const opts = (typeof optsOrTitle === 'string')
            ? {
                title: optsOrTitle,
                text: textArg || undefined,
                confirmText: confirmTextArg || undefined,
                danger: dangerArg === true
            }
            : (optsOrTitle && typeof optsOrTitle === 'object' ? optsOrTitle : {});

        const isDanger = opts.danger === true;
        Swal.fire({
            title: opts.title || '<?= esc(ld('App.confirm_action'), 'js') ?>',
            html: opts.html || opts.text || '<?= esc(ld('App.confirm_action_text'), 'js') ?>',
            icon: opts.icon || (isDanger ? 'warning' : 'question'),
            heightAuto: false,
            showCancelButton: true,
            confirmButtonColor: opts.confirmColor || (isDanger ? '#ef4444' : '#3b82f6'),
            cancelButtonColor: '#64748b',
            confirmButtonText: opts.confirmText || (isDanger ? '<?= esc(ld('App.yes_delete'), 'js') ?>' : '<?= esc(ld('App.yes_continue'), 'js') ?>'),
            cancelButtonText: opts.cancelText || '<?= esc(ld('App.cancel'), 'js') ?>',
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-5 py-2 font-bold text-xs',
                cancelButton: 'rounded-xl px-5 py-2 font-bold text-xs'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });

        return false;
    }



    /**
     * SPA Navigation Logic (Load page without reload)
     */
    let isPageLoading = false;
    async function loadPage(url, opts) {
        opts = opts || {};
        if (!url || url === '#' || isPageLoading) return;
        
        const progressBar = document.getElementById('page-progress');
        const mainContent = document.getElementById('main-content');
        if (!mainContent) return;

        isPageLoading = true;
        
        try {
            // Subtle top progress bar without jarring white opacity blink
            progressBar.style.width = '35%';
            mainContent.style.opacity = '0.92';
            
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-PMS-SPA': '1'
                },
                cache: 'no-store'
            });
            
            if (!response.ok) throw new Error('Halaman tidak ditemukan');
            
            const html = await response.text();
            progressBar.style.width = '70%';
            
            // Extract only the #main-content part
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newContent = doc.getElementById('main-content');
            
            if (newContent) {
                // 1. Update Title
                document.title = doc.title;

                // 2. Update Content, Extra Content (Modals), and Page Scripts
                mainContent.innerHTML = newContent.innerHTML;

                const pageExtra    = document.getElementById('pms-page-extra');
                const newExtra     = doc.getElementById('pms-page-extra');
                if (pageExtra && newExtra) {
                    pageExtra.innerHTML = newExtra.innerHTML;
                }

                const pageScripts  = document.getElementById('pms-page-scripts');
                const newScripts   = doc.getElementById('pms-page-scripts');
                if (pageScripts && newScripts) {
                    pageScripts.innerHTML = newScripts.innerHTML;
                }

                // Sync Footer Business Date if updated (e.g. after Night Audit)
                const curBdate = document.getElementById('pms-footer-bdate');
                const newBdate = doc.getElementById('pms-footer-bdate');
                if (curBdate && newBdate) {
                    curBdate.textContent = newBdate.textContent;
                }
                
                // 3. Sync Navigation ONLY if module/sub-menu actually changed (prevents any menu flicker!)
                const curIconBar = document.getElementById('icon-bar');
                const newIconBar = doc.getElementById('icon-bar');
                const newMod     = newIconBar ? (newIconBar.getAttribute('data-ssr-module') || '') : '';
                const newSub     = newIconBar ? (newIconBar.getAttribute('data-ssr-subkey') || '') : '';
                const curMod     = curIconBar ? (curIconBar.getAttribute('data-ssr-module') || '') : '';
                const curSub     = curIconBar ? (curIconBar.getAttribute('data-ssr-subkey') || '') : '';

                if (newMod && newMod !== curMod) {
                    if (curIconBar && newIconBar) {
                        curIconBar.innerHTML = newIconBar.innerHTML;
                        curIconBar.setAttribute('data-ssr-module', newMod);
                        curIconBar.setAttribute('data-ssr-subkey', newSub);
                    }
                    document.querySelectorAll('.module-link').forEach(link => {
                        const isMatch = (link.getAttribute('data-module') || '') === newMod;
                        link.classList.toggle('pms-primary-text', isMatch);
                        link.classList.toggle('bg-blue-50/80', isMatch);
                    });
                    if (typeof updateNavMoreActiveState === 'function') updateNavMoreActiveState();
                    const curSide = document.getElementById('sidebar-nav');
                    const newSide = doc.getElementById('sidebar-nav');
                    if (curSide && newSide) {
                        curSide.innerHTML = newSide.innerHTML;
                        curSide.setAttribute('data-ssr-subkey', newSub);
                    }
                    const curTitle = document.getElementById('sidebar-title');
                    const newTitle = doc.getElementById('sidebar-title');
                    if (curTitle && newTitle) curTitle.textContent = newTitle.textContent;
                } else if (newSub && newSub !== curSub) {
                    const curSide = document.getElementById('sidebar-nav');
                    const newSide = doc.getElementById('sidebar-nav');
                    if (curSide && newSide) {
                        curSide.innerHTML = newSide.innerHTML;
                        curSide.setAttribute('data-ssr-subkey', newSub);
                    }
                    if (curIconBar && newIconBar) {
                        curIconBar.innerHTML = newIconBar.innerHTML;
                        curIconBar.setAttribute('data-ssr-subkey', newSub);
                    }
                    const curTitle = document.getElementById('sidebar-title');
                    const newTitle = doc.getElementById('sidebar-title');
                    if (curTitle && newTitle) curTitle.textContent = newTitle.textContent;
                } else {
                    // Same module & same sub-menu: zero DOM rewrite on header/ribbon, only toggle sidebar active class
                    updateSidebarActive(url);
                }

                // 4. Update Browser URL
                if (!opts.skipPushState) {
                    history.pushState(null, '', url);
                }
                
                // 5. Execute Scripts inside #main-content, #pms-page-extra, and #pms-page-scripts
                const containers = [mainContent, pageExtra, pageScripts].filter(Boolean);
                containers.forEach(container => {
                    const scripts = container.querySelectorAll('script');
                    scripts.forEach(oldScript => {
                        try {
                            const newScript = document.createElement('script');
                            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                            newScript.textContent = oldScript.textContent;
                            oldScript.parentNode.replaceChild(newScript, oldScript);
                        } catch (scriptErr) {
                            console.error('Page Script Error:', scriptErr);
                        }
                    });
                });

                document.dispatchEvent(new CustomEvent('pms:pageload', { detail: { url } }));

                // 6. Scroll to top (unless refreshing in-place)
                if (!opts.preserveScroll) {
                    const mainArea = mainContent.closest('main');
                    if (mainArea) mainArea.scrollTo({ top: 0, behavior: 'smooth' });
                }

                // 7. Finish Animation immediately without delayed blink
                mainContent.style.opacity = '1';
                progressBar.style.width = '100%';
                setTimeout(() => {
                    progressBar.style.width = '0';
                }, 120);
            } else {
                window.location.href = url;
            }
        } catch (error) {
            console.error('SPA Error:', error);
            window.location.href = url;
        } finally {
            isPageLoading = false;
        }
    }

    // Fast in-place SPA refresh (avoids full browser reload & external CDN re-downloads)
    window.pmsRefreshCurrentPage = function() {
        return loadPage(window.location.href, { skipPushState: true, preserveScroll: true });
    };

    /**
     * Helper to update Sidebar Active State on AJAX load
     */
    function updateSidebarActive(url) {
        const sidebarNav = document.getElementById('sidebar-nav');
        if (!sidebarNav) return;

        const currentUrlObj = new URL(url, window.location.origin);
        const currTarget = (currentUrlObj.origin + currentUrlObj.pathname + currentUrlObj.search).replace(/\/$/, '');
        const currPath   = (currentUrlObj.origin + currentUrlObj.pathname).replace(/\/$/, '');

        const links = sidebarNav.querySelectorAll('a');
        const lastClickedLabel = localStorage.getItem('pms_last_clicked_sidebar');

        let exactMatchFound = false;
        let fullUrlExists   = false;

        // Pass 1: Check if last clicked item or exact URL+query matches
        links.forEach(link => {
            if (!link.href || link.href.includes('#')) return;
            try {
                const linkUrlObj = new URL(link.href);
                const linkTarget = (linkUrlObj.origin + linkUrlObj.pathname + linkUrlObj.search).replace(/\/$/, '');
                const labelSpan  = link.querySelector('span.font-medium');
                const label      = labelSpan ? labelSpan.innerText.trim() : '';

                if (linkTarget === currTarget) {
                    fullUrlExists = true;
                    if (label === lastClickedLabel) exactMatchFound = true;
                }
            } catch(e) {}
        });

        let hasActiveItem = false;

        // Pass 2: Apply classes (fallback to pathname match when query params like ?outlet_id=2 are present)
        links.forEach(link => {
            if (!link.href || link.href.includes('#')) {
                link.className = 'flex items-center gap-2 py-1.5 px-2.5 rounded-lg mb-0.5 transition-colors text-slate-600 hover:bg-slate-50 hover:text-pms-primary text-[13px]';
                return;
            }

            try {
                const linkUrlObj = new URL(link.href);
                const linkTarget = (linkUrlObj.origin + linkUrlObj.pathname + linkUrlObj.search).replace(/\/$/, '');
                const linkPath   = (linkUrlObj.origin + linkUrlObj.pathname).replace(/\/$/, '');
                const labelSpan  = link.querySelector('span.font-medium');
                const label      = labelSpan ? labelSpan.innerText.trim() : '';

                let isMatch = false;
                if (fullUrlExists ? (linkTarget === currTarget) : (linkPath === currPath)) {
                    if (exactMatchFound) {
                        if (label === lastClickedLabel) isMatch = true;
                    } else if (!hasActiveItem) {
                        isMatch = true;
                        hasActiveItem = true;
                    }
                }
                
                if (isMatch) {
                    link.className = 'flex items-center gap-2 py-1.5 px-2.5 rounded-lg mb-0.5 transition-colors pms-sidebar-active text-[13px]';
                } else {
                    link.className = 'flex items-center gap-2 py-1.5 px-2.5 rounded-lg mb-0.5 transition-colors text-slate-600 hover:bg-slate-50 hover:text-pms-primary text-[13px]';
                }
            } catch(e) {}
        });
    }

    // Handle Browser Back/Forward buttons
    window.addEventListener('popstate', () => {
        loadPage(window.location.href);
    });

    // Handle Link Clicks Globally (block navigation while a modal is open)
    document.addEventListener('click', (e) => {
        if (pmsHasOpenModal()) return;
        const link = e.target.closest('a');
        if (link && link.href && link.href.startsWith(window.location.origin) && !link.target && !link.hasAttribute('download')) {
            const href = link.getAttribute('href');
            if (href !== '#' && !href.includes('logout') && !href.includes('setLang') && !href.startsWith('javascript:')) {
                // Save clicked sidebar item label & close mobile drawer
                const sidebarNav = document.getElementById('sidebar-nav');
                if (sidebarNav && sidebarNav.contains(link)) {
                    const labelSpan = link.querySelector('span.font-medium');
                    if (labelSpan) {
                        localStorage.setItem('pms_last_clicked_sidebar', labelSpan.innerText.trim());
                    }
                    if (window.innerWidth < 768 && typeof togglePmsSidebar === 'function') {
                        togglePmsSidebar(false);
                    }
                }
                
                e.preventDefault();
                loadPage(link.href);
            }
        }
    });

    // Initialize
    let pmsLastChatUnread = <?= (int) ($chat_unread_total ?? 0) ?>;

    function pmsEnsureSidebarChatBadges() {
        document.querySelectorAll('#sidebar-nav a[href$="/chat"], #sidebar-nav a[href*="/chat?"]').forEach(link => {
            if (!link.querySelector('[data-chat-unread-badge]')) {
                const badge = document.createElement('span');
                badge.setAttribute('data-chat-unread-badge', '1');
                badge.className = 'hidden ml-auto min-w-[18px] h-[18px] px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-black items-center justify-center shadow-sm flex-shrink-0';
                badge.textContent = '0';
                link.appendChild(badge);
            }
        });
    }

    window.tgSyncHeaderUnreadBadge = function(cnt) {
        const n = Math.max(0, parseInt(cnt || 0, 10) || 0);
        pmsLastChatUnread = n;
        pmsEnsureSidebarChatBadges();
        document.querySelectorAll('[data-chat-unread-badge]').forEach(badge => {
            if (n > 0) {
                badge.textContent = n > 99 ? '99+' : String(n);
                badge.classList.remove('hidden');
                badge.classList.add('inline-flex');
            } else {
                badge.textContent = '0';
                badge.classList.add('hidden');
                badge.classList.remove('inline-flex');
            }
        });
    };

    async function pmsPollChatUnread() {
        try {
            const resp = await fetch('<?= base_url('chat/unread-total') ?>', { cache: 'no-store' });
            if (!resp.ok) return;
            const data = await resp.json();
            window.tgSyncHeaderUnreadBadge(data.total_unread || 0);
        } catch (e) {}
    }

    window.addEventListener('DOMContentLoaded', () => {
        if (typeof window.pmsInitSearchSelects === 'function') {
            window.pmsInitSearchSelects(document);
        }
        window.tgSyncHeaderUnreadBadge(pmsLastChatUnread);
        pmsPollChatUnread();
        setInterval(() => {
            if (!document.hidden && !document.getElementById('tg-app')) {
                pmsPollChatUnread();
            }
        }, 4000);
        console.log('OnePMS Ready');
    });

    document.addEventListener('pms:pageload', () => {
        window.tgSyncHeaderUnreadBadge(pmsLastChatUnread);
        pmsPollChatUnread();
    });

    /**
     * Global Native-Preserving Searchable Dropdown Engine (PmsSearchSelect)
     * - Automatically upgrades every database-backed <select> across all pages & modals into a searchable dropdown.
     * - Keeps the native <select> + all <option>s + data-* attributes + selectedIndex + onchange handlers 100% intact.
     * - Floating search panel attaches to document.body (z-index: 9999) so it is never clipped inside modals or tables.
     */
    (function() {
        if (window._pmsSearchSelectLoaded) return;
        window._pmsSearchSelectLoaded = true;

        const isIdLocale = (document.documentElement.lang || 'id').toLowerCase().startsWith('id');

        // Static non-DB enum field names that should stay fast native selects
        const STATIC_EXCLUDE = new Set([
            'is_active', 'is_percentage', 'is_smoking', 'is_taxable', 'is_serviceable', 'is_tax_inclusive',
            'gender', 'title', 'id_type', 'normal_balance', 'type', 'account_level',
            'account_kind', 'report_type', 'scope', 'booking_type', 'assign_filter',
            'star_rating', 'paper_size', 'document_type', 'calculation_type', 'applies_to',
            'block_type', 'restore_code', 'vip_level', 'indent_level', 'row_type', 'section',
            'highlight_color', 'color', 'badge_color', 'month', 'timezone'
        ]);

        // Known DB-backed field name/id patterns (foreign keys & lookup tables)
        const DB_NAME_RE = /(?:^|[\[_-])(room|room_type|room_rate|rate_plan|coa|debit_coa|credit_coa|group|parent|guest|guest_type|company|fo_company|branch|role|user|venue|bed_type|floor_wing|status|transaction_type|tx_type|payment_type|room_payment_type|extra_charge|reservation|package_breakdown|department|dept|shift|target_room)_id(?:\]|$)|_id(?:\]|$)/i;
        const DB_EXACT_NAMES = new Set([
            'department_code', 'status_code', 'tx_type', 'shift', 'table', 'action', 'source_type'
        ]);

        function shouldEnhance(sel) {
            if (!sel || sel.tagName !== 'SELECT') return false;
            if (sel._pmsSS) return false;
            if (sel.dataset.noSearch === '1' || sel.multiple) return false;
            if (sel.closest('.ts-wrapper') || sel.classList.contains('tomselected')) return false;
            if (sel.dataset.pmsSearch === '1') return true;

            const rawName = (sel.getAttribute('name') || '').trim();
            const cleanName = rawName.replace(/\[[^\]]*\]/g, '').trim();
            const idStr = (sel.id || '').trim();

            if (STATIC_EXCLUDE.has(cleanName) || STATIC_EXCLUDE.has(rawName)) return false;
            if (rawName.indexOf('[is_percentage]') !== -1) return false;

            if (DB_NAME_RE.test(rawName) || DB_NAME_RE.test(idStr)) return true;
            if (DB_EXACT_NAMES.has(cleanName) || /^room_assignments\[/.test(rawName) || /^room_payment_type_id\[/.test(rawName)) return true;

            // Safety net: any non-excluded select with 10+ options gets search automatically
            if (sel.options && sel.options.length >= 10) return true;
            return false;
        }

        let activeState = null; // { sel, btn, panel, searchInput, listEl, highlightedIdx, visibleOpts }

        function closePanel(refocusBtn) {
            if (!activeState) return;
            const st = activeState;
            activeState = null;
            if (st.btn) st.btn.classList.remove('is-open');
            if (st.panel && st.panel.parentNode) st.panel.parentNode.removeChild(st.panel);
            if (refocusBtn && st.btn && document.body.contains(st.btn)) {
                st.btn.focus();
            }
        }
        window.pmsCloseSearchSelectPanel = function() { closePanel(false); };

        function syncOne(sel) {
            const inst = sel && sel._pmsSS;
            if (!inst) return;
            const opt = (sel.selectedIndex >= 0 && sel.options[sel.selectedIndex]) ? sel.options[sel.selectedIndex] : null;
            const text = opt ? (opt.textContent || '').trim() : '';
            const isEmpty = !opt || opt.value === '';

            inst.label.textContent = text || (isIdLocale ? '— Pilih —' : '— Select —');
            inst.label.classList.toggle('is-placeholder', isEmpty);
            inst.btn.disabled = !!sel.disabled;
            inst.btn.title = text;

            // Mirror hidden class if caller toggles visibility directly on native <select>
            if (sel.classList.contains('hidden')) {
                inst.wrap.classList.add('hidden');
            } else {
                inst.wrap.classList.remove('hidden');
            }
        }

        function positionPanel(btn, panel) {
            const rect = btn.getBoundingClientRect();
            const vw = window.innerWidth;
            const vh = window.innerHeight;
            const panelW = Math.min(vw - 16, Math.max(rect.width, 230));
            let left = rect.left;
            if (left + panelW > vw - 8) left = Math.max(8, vw - panelW - 8);

            panel.style.width = panelW + 'px';
            panel.style.left = left + 'px';

            const estHeight = Math.min(310, panel.scrollHeight || 290);
            const spaceBelow = vh - rect.bottom - 10;
            const spaceAbove = rect.top - 10;

            if (spaceBelow < 180 && spaceAbove > spaceBelow) {
                panel.style.top = 'auto';
                panel.style.bottom = (vh - rect.top + 4) + 'px';
            } else {
                panel.style.bottom = 'auto';
                panel.style.top = (rect.bottom + 4) + 'px';
            }
        }

        function renderOptions(state, query) {
            const sel = state.sel;
            const listEl = state.listEl;
            const q = (query || '').trim().toLowerCase();
            listEl.innerHTML = '';

            const visibleOpts = [];
            const curVal = sel.value;

            function appendOptionBtn(opt) {
                if (opt.hidden) return;
                const txt = (opt.textContent || '').trim();
                const val = opt.value;
                if (q !== '' && !txt.toLowerCase().includes(q) && !String(val).toLowerCase().includes(q)) {
                    return;
                }
                const idx = visibleOpts.length;
                visibleOpts.push(opt);

                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'pms-ss-opt'
                    + (val === curVal ? ' is-selected' : '')
                    + (opt.disabled ? ' is-disabled' : '');
                b.dataset.idx = String(idx);

                const span = document.createElement('span');
                span.className = 'truncate';
                span.textContent = txt;
                b.appendChild(span);

                if (val === curVal) {
                    const chk = document.createElement('i');
                    chk.className = 'cil-check text-[10px] shrink-0';
                    b.appendChild(chk);
                }

                if (!opt.disabled) {
                    b.addEventListener('mousedown', (ev) => {
                        ev.preventDefault();
                        selectOption(sel, opt);
                    });
                }
                listEl.appendChild(b);
            }

            // Preserve <optgroup> structure if present
            Array.from(sel.children).forEach(child => {
                if (child.tagName === 'OPTGROUP') {
                    if (child.hidden) return;
                    const groupOpts = Array.from(child.children).filter(o => {
                        if (o.tagName !== 'OPTION' || o.hidden) return false;
                        if (q === '') return true;
                        const t = (o.textContent || '').trim().toLowerCase();
                        return t.includes(q) || String(o.value).toLowerCase().includes(q);
                    });
                    if (groupOpts.length === 0) return;
                    const gl = document.createElement('div');
                    gl.className = 'pms-ss-group-label';
                    gl.textContent = child.label || '';
                    listEl.appendChild(gl);
                    groupOpts.forEach(appendOptionBtn);
                } else if (child.tagName === 'OPTION') {
                    appendOptionBtn(child);
                }
            });

            if (visibleOpts.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'pms-ss-empty';
                empty.textContent = isIdLocale ? 'Data tidak ditemukan...' : 'No matching items...';
                listEl.appendChild(empty);
            }

            state.visibleOpts = visibleOpts;
            state.highlightedIdx = visibleOpts.findIndex(o => o.value === curVal && !o.disabled);
            if (state.highlightedIdx < 0) {
                state.highlightedIdx = visibleOpts.findIndex(o => !o.disabled);
            }
            updateHighlight(state);

            if (state.footerCount) {
                const total = Array.from(sel.options).filter(o => !o.hidden).length;
                state.footerCount.textContent = visibleOpts.length + ' / ' + total + (isIdLocale ? ' data' : ' items');
            }
        }

        function updateHighlight(state) {
            const btns = state.listEl.querySelectorAll('.pms-ss-opt');
            btns.forEach(b => b.classList.remove('is-highlighted'));
            if (state.highlightedIdx >= 0 && btns[state.highlightedIdx]) {
                btns[state.highlightedIdx].classList.add('is-highlighted');
                btns[state.highlightedIdx].scrollIntoView({ block: 'nearest' });
            }
        }

        function selectOption(sel, opt) {
            const changed = (sel.value !== opt.value);
            sel.value = opt.value;
            syncOne(sel);
            closePanel(true);
            if (changed) {
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function openPanel(sel) {
            if (sel.disabled) return;
            if (activeState && activeState.sel === sel) {
                closePanel(false);
                return;
            }
            closePanel(false);

            const inst = sel._pmsSS;
            if (!inst) return;

            const panel = document.createElement('div');
            panel.className = 'pms-ss-panel';

            const searchBox = document.createElement('div');
            searchBox.className = 'pms-ss-search-box';
            searchBox.innerHTML = '<i class="cil-search text-slate-400 text-xs shrink-0"></i>';

            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = 'pms-ss-search-input';
            searchInput.placeholder = isIdLocale ? 'Ketik untuk mencari...' : 'Type to search...';
            searchInput.autocomplete = 'off';
            searchBox.appendChild(searchInput);

            const listEl = document.createElement('div');
            listEl.className = 'pms-ss-list';

            const footer = document.createElement('div');
            footer.className = 'pms-ss-footer';
            const footerCount = document.createElement('span');
            const footerHint = document.createElement('span');
            footerHint.textContent = '↑↓ Enter • Esc';
            footer.appendChild(footerCount);
            footer.appendChild(footerHint);

            panel.appendChild(searchBox);
            panel.appendChild(listEl);
            panel.appendChild(footer);
            document.body.appendChild(panel);

            inst.btn.classList.add('is-open');

            const state = {
                sel,
                btn: inst.btn,
                panel,
                searchInput,
                listEl,
                footerCount,
                visibleOpts: [],
                highlightedIdx: -1
            };
            activeState = state;

            renderOptions(state, '');
            positionPanel(inst.btn, panel);

            searchInput.addEventListener('input', () => {
                renderOptions(state, searchInput.value);
            });

            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    closePanel(true);
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (!state.visibleOpts.length) return;
                    let next = state.highlightedIdx;
                    for (let step = 0; step < state.visibleOpts.length; step++) {
                        next = (next + 1) % state.visibleOpts.length;
                        if (!state.visibleOpts[next].disabled) { state.highlightedIdx = next; break; }
                    }
                    updateHighlight(state);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!state.visibleOpts.length) return;
                    let prev = state.highlightedIdx;
                    for (let step = 0; step < state.visibleOpts.length; step++) {
                        prev = (prev - 1 + state.visibleOpts.length) % state.visibleOpts.length;
                        if (!state.visibleOpts[prev].disabled) { state.highlightedIdx = prev; break; }
                    }
                    updateHighlight(state);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const picked = state.visibleOpts[state.highlightedIdx];
                    if (picked && !picked.disabled) {
                        selectOption(sel, picked);
                    }
                }
            });

            setTimeout(() => {
                if (activeState === state) searchInput.focus();
            }, 10);
        }

        function enhanceSelect(sel) {
            if (!shouldEnhance(sel)) return;
            if (!sel.parentNode) return;

            const wrap = document.createElement('div');
            const clsList = Array.from(sel.classList);
            const isFull = clsList.includes('w-full');
            const isCompact = !!sel.closest('td') || clsList.includes('py-1') || clsList.includes('py-1.5');

            wrap.className = 'pms-ss-wrap' + (isFull ? ' pms-ss-full' : '');

            // Carry responsive layout & width classes onto wrapper (never border/padding/bg)
            clsList.forEach(c => {
                if (/^(flex-1|flex-auto|shrink-0|min-w-|max-w-|w-|sm:|md:|lg:|xl:)/.test(c) && !/(px-|py-|p-|border|bg-|text-|rounded)/.test(c)) {
                    wrap.classList.add(c);
                }
            });
            if (!isFull && !clsList.some(c => /^min-w-|^w-/.test(c))) {
                wrap.style.minWidth = isCompact ? '140px' : '168px';
            }

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pms-ss-btn' + (isCompact ? ' pms-ss-compact' : '');
            btn.setAttribute('aria-haspopup', 'listbox');

            const label = document.createElement('span');
            label.className = 'pms-ss-label';

            const caret = document.createElement('i');
            caret.className = 'cil-chevron-bottom pms-ss-caret';

            btn.appendChild(label);
            btn.appendChild(caret);

            sel.parentNode.insertBefore(wrap, sel);
            wrap.appendChild(sel);
            wrap.appendChild(btn);

            sel.classList.add('pms-ss-native');
            sel.tabIndex = -1;

            sel._pmsSS = { wrap, btn, label };

            btn.addEventListener('click', () => openPanel(sel));
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openPanel(sel);
                }
            });

            sel.addEventListener('change', () => syncOne(sel));

            // Observe dynamic <option> / attribute mutations on this <select>
            const optObs = new MutationObserver(() => syncOne(sel));
            optObs.observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'class'] });

            syncOne(sel);
        }

        // Intercept programmatic sel.value = ..., sel.selectedIndex = ..., sel.disabled = ..., opt.selected = ...
        try {
            const valDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
            if (valDesc && valDesc.set) {
                Object.defineProperty(HTMLSelectElement.prototype, 'value', {
                    get: valDesc.get,
                    set: function(v) {
                        valDesc.set.call(this, v);
                        if (this._pmsSS) syncOne(this);
                    },
                    configurable: true
                });
            }
            const idxDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
            if (idxDesc && idxDesc.set) {
                Object.defineProperty(HTMLSelectElement.prototype, 'selectedIndex', {
                    get: idxDesc.get,
                    set: function(v) {
                        idxDesc.set.call(this, v);
                        if (this._pmsSS) syncOne(this);
                    },
                    configurable: true
                });
            }
            const disDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'disabled');
            if (disDesc && disDesc.set) {
                Object.defineProperty(HTMLSelectElement.prototype, 'disabled', {
                    get: disDesc.get,
                    set: function(v) {
                        disDesc.set.call(this, v);
                        if (this._pmsSS) syncOne(this);
                    },
                    configurable: true
                });
            }
            const optSelDesc = Object.getOwnPropertyDescriptor(HTMLOptionElement.prototype, 'selected');
            if (optSelDesc && optSelDesc.set) {
                Object.defineProperty(HTMLOptionElement.prototype, 'selected', {
                    get: optSelDesc.get,
                    set: function(v) {
                        optSelDesc.set.call(this, v);
                        const parentSel = this.closest && this.closest('select');
                        if (parentSel && parentSel._pmsSS) syncOne(parentSel);
                    },
                    configurable: true
                });
            }
        } catch (e) {}

        // Global outside-click, resize, scroll, form reset & SPA hooks
        document.addEventListener('mousedown', (e) => {
            if (!activeState) return;
            if (activeState.panel.contains(e.target) || activeState.btn.contains(e.target)) return;
            closePanel(false);
        });

        window.addEventListener('resize', () => {
            if (activeState) positionPanel(activeState.btn, activeState.panel);
        });

        document.addEventListener('scroll', (e) => {
            if (!activeState) return;
            if (activeState.panel.contains(e.target)) return;
            positionPanel(activeState.btn, activeState.panel);
        }, true);

        document.addEventListener('reset', (e) => {
            const form = e.target;
            if (form && form.querySelectorAll) {
                setTimeout(() => window.pmsSyncSearchSelects(form), 0);
            }
        }, true);

        document.addEventListener('pms:pageload', () => {
            closePanel(false);
            window.pmsInitSearchSelects(document);
        });

        window.pmsInitSearchSelects = function(root) {
            const scope = root || document;
            if (scope.tagName === 'SELECT') {
                enhanceSelect(scope);
                return;
            }
            scope.querySelectorAll('select').forEach(enhanceSelect);
        };

        window.pmsSyncSearchSelects = function(root) {
            const scope = root || document;
            scope.querySelectorAll('select').forEach(syncOne);
        };

        // Automatically detect dynamically JS-rendered <select> nodes (modals, dynamic room rows, etc.)
        let domScanTimer = null;
        const domObs = new MutationObserver((mutations) => {
            let hasNewSelect = false;
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType !== 1) continue;
                    if (node.tagName === 'SELECT' || (node.querySelector && node.querySelector('select'))) {
                        hasNewSelect = true;
                        break;
                    }
                }
                if (hasNewSelect) break;
            }
            if (hasNewSelect) {
                clearTimeout(domScanTimer);
                domScanTimer = setTimeout(() => window.pmsInitSearchSelects(document), 25);
            }
        });
        window.addEventListener('DOMContentLoaded', () => {
            domObs.observe(document.body, { childList: true, subtree: true });
        });
    })();
</script>
