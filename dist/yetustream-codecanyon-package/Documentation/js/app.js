/**
 * YetuStream Documentation — Application Scripts
 */
document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // 1. Mobile Sidebar Toggle
    const mobileBtn = document.getElementById('mobile-toggle-btn');
    const sidebar = document.getElementById('doc-sidebar');

    if (mobileBtn && sidebar) {
        mobileBtn.addEventListener('click', function() {
            const open = sidebar.classList.toggle('open');
            mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        // Close sidebar on link click (mobile)
        const sidebarLinks = sidebar.querySelectorAll('.sidebar-nav-link');
        sidebarLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    sidebar.classList.remove('open');
                    mobileBtn.setAttribute('aria-expanded', 'false');
                }
            });
        });
    }

    // 2. 1-Click Copy-to-Clipboard for Code Blocks
    const copyButtons = document.querySelectorAll('.btn-copy');
    copyButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const codeBlock = this.closest('.code-block-wrapper').querySelector('pre code');
            if (!codeBlock) return;

            const textToCopy = codeBlock.innerText.trim();
            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalText = this.textContent;
                this.textContent = 'Copied! ✓';
                this.style.background = '#10b981';
                setTimeout(() => {
                    this.textContent = originalText;
                    this.style.background = '';
                }, 2000);
            }).catch(err => {
                console.error('Failed to copy: ', err);
            });
        });
    });

    // 3. ScrollSpy Navigation
    const sections = document.querySelectorAll('.doc-section');
    const navLinks = document.querySelectorAll('.sidebar-nav-link');

    function onScroll() {
        const scrollPos = window.scrollY + 100;

        sections.forEach(function(section) {
            const top = section.offsetTop;
            const height = section.offsetHeight;
            const id = section.getAttribute('id');

            if (scrollPos >= top && scrollPos < top + height) {
                navLinks.forEach(function(link) {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === '#' + id) {
                        link.classList.add('active');
                    }
                });
            }
        });
    }

    window.addEventListener('scroll', onScroll);
    onScroll(); // Run on initial load

    // 4. Live Sidebar Search Filter
    const searchInput = document.getElementById('doc-search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            const navItems = document.querySelectorAll('.sidebar-nav-item');

            navItems.forEach(function(item) {
                const text = item.textContent.toLowerCase();
                if (text.includes(query)) {
                    item.style.display = '';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
});
