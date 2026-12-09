<!-- Status Bar (Inspired by Image Footer) -->
<footer class="bg-pms-dark text-slate-300 px-4 py-2 fixed bottom-0 left-0 right-0 z-50 flex justify-between items-center text-[10px] font-bold tracking-widest shadow-2xl">
    <div class="flex gap-6">
        <span class="flex items-center gap-2"><i class="cil-user"></i> User: <?= esc(session()->get('pms_user_name') ?? 'Guest') ?></span>
        <span class="flex items-center gap-2 border-l border-slate-700 pl-4"><i class="cil-calendar"></i> <?= date('d-M-Y (D)') ?></span>
        <span class="flex items-center gap-2 border-l border-slate-700 pl-4"><i class="cil-clock"></i> Shift: 1</span>
    </div>
    <div class="flex gap-6">
        <span class="text-pms-primary"><?= ld('App.app_name') ?> v1.0.0</span>
        <span class="border-l border-slate-700 pl-4">Database: Online</span>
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
        document.body.classList.add('overflow-hidden');
    }

    function pmsCloseModal(id) {
        const m = typeof id === 'string' ? document.getElementById(id) : id;
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
        if (!pmsHasOpenModal()) {
            document.body.classList.remove('overflow-hidden');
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
     * Global SweetAlert2 Confirmation Helper for Delete / Toggle Status / Default forms.
     * Usage: onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Data?', text: '...', icon: 'warning', confirmText: 'Ya, Hapus', danger: true })"
     */
    function pmsConfirmSubmit(form, opts = {}) {
        if (form.dataset.confirmed === '1') {
            form.dataset.confirmed = '';
            return true;
        }

        const isDanger = opts.danger === true;
        Swal.fire({
            title: opts.title || '<?= esc(ld('App.confirm_action'), 'js') ?>',
            html: opts.html || opts.text || '<?= esc(ld('App.confirm_action_text'), 'js') ?>',
            icon: opts.icon || (isDanger ? 'warning' : 'question'),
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
    async function loadPage(url) {
        if (!url || url === '#' || isPageLoading) return;
        
        const progressBar = document.getElementById('page-progress');
        const mainContent = document.getElementById('main-content');
        if (!mainContent) return;

        isPageLoading = true;
        
        try {
            // Start progress bar & Fade out
            progressBar.style.width = '30%';
            mainContent.style.opacity = '0.3';
            
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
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
                
                // 3. Update Sidebar Active State
                updateSidebarActive(url);

                // 4. Update Browser URL
                history.pushState(null, '', url);
                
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

                // 6. Scroll to top
                const mainArea = mainContent.closest('main');
                if (mainArea) mainArea.scrollTo({ top: 0, behavior: 'smooth' });

                // 7. Finish Animation
                progressBar.style.width = '100%';
                setTimeout(() => { 
                    progressBar.style.width = '0'; 
                    mainContent.style.opacity = '1';
                }, 200);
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

    /**
     * Helper to update Sidebar Active State on AJAX load
     */
    function updateSidebarActive(url) {
        const sidebarNav = document.getElementById('sidebar-nav');
        if (!sidebarNav) return;

        const currentUrlObj = new URL(url, window.location.origin);
        const currTarget = (currentUrlObj.origin + currentUrlObj.pathname + currentUrlObj.search).replace(/\/$/, '');

        const links = sidebarNav.querySelectorAll('a');
        const lastClickedLabel = localStorage.getItem('pms_last_clicked_sidebar');
        
        let exactMatchFound = false;
        
        // Pass 1: Check if last clicked item matches the current URL
        links.forEach(link => {
            if (!link.href || link.href.includes('#')) return;
            try {
                const linkUrlObj = new URL(link.href);
                const linkTarget = (linkUrlObj.origin + linkUrlObj.pathname + linkUrlObj.search).replace(/\/$/, '');
                const labelSpan = link.querySelector('span.font-medium');
                const label = labelSpan ? labelSpan.innerText.trim() : '';
                
                if (linkTarget === currTarget && label === lastClickedLabel) {
                    exactMatchFound = true;
                }
            } catch(e) {}
        });

        let hasActiveItem = false;
        
        // Pass 2: Apply classes
        links.forEach(link => {
            if (!link.href || link.href.includes('#')) {
                link.className = 'flex items-center gap-2.5 py-1.5 px-3 rounded-lg mb-0.5 transition-colors text-slate-600 hover:bg-slate-50 hover:text-pms-primary text-sm';
                return;
            }
            
            try {
                const linkUrlObj = new URL(link.href);
                const linkTarget = (linkUrlObj.origin + linkUrlObj.pathname + linkUrlObj.search).replace(/\/$/, '');
                const labelSpan = link.querySelector('span.font-medium');
                const label = labelSpan ? labelSpan.innerText.trim() : '';
                
                let isMatch = false;
                if (linkTarget === currTarget) {
                    if (exactMatchFound) {
                        if (label === lastClickedLabel) isMatch = true;
                    } else if (!hasActiveItem) {
                        isMatch = true;
                        hasActiveItem = true;
                    }
                }
                
                if (isMatch) {
                    link.className = 'flex items-center gap-2.5 py-1.5 px-3 rounded-lg mb-0.5 transition-colors pms-sidebar-active text-sm';
                } else {
                    link.className = 'flex items-center gap-2.5 py-1.5 px-3 rounded-lg mb-0.5 transition-colors text-slate-600 hover:bg-slate-50 hover:text-pms-primary text-sm';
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
                // Save clicked sidebar item label
                const sidebarNav = document.getElementById('sidebar-nav');
                if (sidebarNav && sidebarNav.contains(link)) {
                    const labelSpan = link.querySelector('span.font-medium');
                    if (labelSpan) {
                        localStorage.setItem('pms_last_clicked_sidebar', labelSpan.innerText.trim());
                    }
                }
                
                e.preventDefault();
                loadPage(link.href);
            }
        }
    });

    // Initialize
    window.addEventListener('DOMContentLoaded', () => {
        console.log('OnePMS Ready');
    });
</script>
