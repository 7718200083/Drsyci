document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) lucide.createIcons();

    const savedTheme = localStorage.getItem('ums-theme');
    if (savedTheme === 'dark') document.documentElement.classList.add('dark');

    document.querySelectorAll('.theme-toggle').forEach(button => {
        button.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('ums-theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
        });
    });

    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.getElementById('sidebar');
    if (menuBtn && sidebar) {
        menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    }

    const mobileNav = document.getElementById('mobileNav');
    const publicNav = document.getElementById('publicNavMenu');
    if (mobileNav && publicNav) {
        mobileNav.addEventListener('click', () => {
            const isOpen = publicNav.classList.toggle('open');
            mobileNav.setAttribute('aria-expanded', String(isOpen));
        });
        publicNav.querySelectorAll('a[href^="#"]').forEach(link => {
            link.addEventListener('click', () => {
                publicNav.classList.remove('open');
                mobileNav.setAttribute('aria-expanded', 'false');
            });
        });
    }

    const togglePassword = document.getElementById('togglePassword');
    if (togglePassword) {
        togglePassword.addEventListener('click', () => {
            const input = togglePassword.parentElement.querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    }

    document.querySelectorAll('[data-toast]').forEach(el => {
        el.addEventListener('click', () => showToast(el.dataset.toast));
    });

    document.querySelectorAll('[data-tab]').forEach(tab => {
        tab.addEventListener('click', () => {
            const group = tab.dataset.tab;
            document.querySelectorAll('[data-tab="'+group+'"]').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
        });
    });

    const counters = document.querySelectorAll('[data-count]');
    counters.forEach(counter => {
        const target = Number(counter.dataset.count);
        const duration = 900;
        const started = performance.now();
        const tick = now => {
            const progress = Math.min((now - started) / duration, 1);
            counter.textContent = Math.floor(target * (1 - Math.pow(1 - progress, 3))).toLocaleString();
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });

    const moduleSearch = document.getElementById('moduleSearch');
    const moduleTable = document.getElementById('moduleTable');
    if (moduleSearch && moduleTable) {
        moduleSearch.addEventListener('input', () => {
            const term = moduleSearch.value.toLowerCase();
            moduleTable.querySelectorAll('tbody tr').forEach(row => {
                row.hidden = !row.textContent.toLowerCase().includes(term);
            });
        });
    }

    const noticeTarget = document.getElementById('noticeTarget');
    if (noticeTarget) {
        const syncNoticeAudience = () => {
            document.querySelectorAll('.notice-target-select').forEach(field => {
                const active = field.dataset.audience === noticeTarget.value;
                field.hidden = !active;
                field.querySelectorAll('select').forEach(select => {
                    select.disabled = !active;
                    select.required = active;
                });
            });
        };
        noticeTarget.addEventListener('change', syncNoticeAudience);
        syncNoticeAudience();
    }
});

function showToast(message) {
    let toast = document.querySelector('.toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.className = 'toast';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 2800);
}
