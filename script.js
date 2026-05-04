(function () {
    const theme = localStorage.getItem('smart_theme') || 'light';
    document.documentElement.setAttribute('data-theme', theme);
})();

function toggleDark() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme') || 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', next);
    localStorage.setItem('smart_theme', next);
}

function toggleSidebar() {
    document.getElementById('sidebar')?.classList.toggle('show');
}

function printArea(id) {
    const area = document.getElementById(id);
    if (!area) return window.print();
    const old = document.body.innerHTML;
    document.body.innerHTML = area.innerHTML;
    window.print();
    document.body.innerHTML = old;
    location.reload();
}

document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('globalSearch');
    if (search) {
        search.addEventListener('keyup', function () {
            const value = this.value.toLowerCase();
            document.querySelectorAll('table tbody tr').forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(value) ? '' : 'none';
            });
        });
    }

    document.querySelectorAll('[data-confirm-delete]').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Delete this record?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                confirmButtonText: 'Yes, delete it'
            }).then(result => {
                if (result.isConfirmed) window.location.href = this.href;
            });
        });
    });

    document.querySelectorAll('[data-confirm-logout]').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'Logout now?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Logout'
            }).then(result => {
                if (result.isConfirmed) window.location.href = this.href;
            });
        });
    });

    const notifBtn = document.getElementById('notifBtn');
    const notifMenu = document.getElementById('notifMenu');
    if (notifBtn && notifMenu) {
        // Move dropdown directly to <body> so dashboard cards/announcement cards can never cover it.
        notifMenu.classList.add('notif-menu-fixed');
        if (notifMenu.parentElement !== document.body) {
            document.body.appendChild(notifMenu);
        }

        function positionNotifMenu() {
            const rect = notifBtn.getBoundingClientRect();
            const menuWidth = notifMenu.offsetWidth || 285;
            const gap = 10;
            let left = rect.right - menuWidth;
            left = Math.max(12, Math.min(left, window.innerWidth - menuWidth - 12));
            notifMenu.style.left = left + 'px';
            notifMenu.style.top = (rect.bottom + gap) + 'px';
            notifMenu.style.right = 'auto';
        }

        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            notifMenu.classList.toggle('show');
            if (notifMenu.classList.contains('show')) positionNotifMenu();
        });

        notifMenu.addEventListener('click', function (e) {
            e.stopPropagation();
        });

        document.addEventListener('click', function () {
            notifMenu.classList.remove('show');
        });

        window.addEventListener('resize', function () {
            if (notifMenu.classList.contains('show')) positionNotifMenu();
        });

        window.addEventListener('scroll', function () {
            if (notifMenu.classList.contains('show')) positionNotifMenu();
        }, true);
    }

    document.querySelectorAll('.auto-final').forEach(input => {
        input.addEventListener('input', computeGradePreview);
    });
});

function computeGradePreview() {
    const act = parseFloat(document.getElementById('activity_score')?.value || 0);
    const quiz = parseFloat(document.getElementById('quiz_score')?.value || 0);
    const exam = parseFloat(document.getElementById('exam_score')?.value || 0);
    const finalGrade = (act * 0.30) + (quiz * 0.30) + (exam * 0.40);
    const target = document.getElementById('finalPreview');
    if (target) target.innerText = finalGrade.toFixed(2) + ' - ' + (finalGrade >= 75 ? 'Passed' : 'Failed');
}

/* ===== SmartSMS Upgrade V11: Advanced grading preview ===== */
function smartsmsComponentPercent(term, component) {
    const score = parseFloat(document.querySelector(`[name="${term}_${component}_score"]`)?.value || 0);
    const max = parseFloat(document.querySelector(`[name="${term}_${component}_max"]`)?.value || 0);
    if (!max || max <= 0) return 0;
    return (score / max) * 100;
}

function smartsmsTermGrade(term) {
    const activity = smartsmsComponentPercent(term, 'activity');
    const quiz = smartsmsComponentPercent(term, 'quiz');
    const exam = smartsmsComponentPercent(term, 'exam');
    const project = smartsmsComponentPercent(term, 'project');
    return (activity * 0.20) + (quiz * 0.20) + (exam * 0.40) + (project * 0.20);
}

function computeAdvancedGradePreview() {
    if (!window.SMARTSMS_ADVANCED_GRADING) return;
    const prelim = smartsmsTermGrade('prelim');
    const midterm = smartsmsTermGrade('midterm');
    const finalterm = smartsmsTermGrade('finalterm');
    const overall = (prelim * 0.30) + (midterm * 0.30) + (finalterm * 0.40);

    const pairs = {
        prelim_preview: prelim,
        midterm_preview: midterm,
        finalterm_preview: finalterm,
        prelimFinalPreview: prelim,
        midtermFinalPreview: midterm,
        finaltermFinalPreview: finalterm
    };
    Object.keys(pairs).forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerText = pairs[id].toFixed(2);
    });
    const overallEl = document.getElementById('overallFinalPreview');
    if (overallEl) overallEl.innerText = overall.toFixed(2) + ' - ' + (overall >= 75 ? 'Passed' : 'Failed');
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.grade-input').forEach(input => {
        input.addEventListener('input', computeAdvancedGradePreview);
    });
    computeAdvancedGradePreview();
});

/* ===== SmartSMS Upgrade V12: soft page animations and count-up stats ===== */
document.addEventListener('DOMContentLoaded', function () {
    const revealTargets = document.querySelectorAll('.content-card, .glass-card, .announcement-card, .notification-card, .grade-term-card');
    revealTargets.forEach((el, index) => {
        el.classList.add('v12-reveal');
        el.style.transitionDelay = Math.min(index * 45, 360) + 'ms';
    });

    const revealObserver = 'IntersectionObserver' in window
        ? new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 })
        : null;

    revealTargets.forEach(el => {
        if (revealObserver) revealObserver.observe(el);
        else el.classList.add('show');
    });

    document.querySelectorAll('.stat-card h3').forEach(counter => {
        const raw = counter.textContent.trim();
        if (!/^\d+(\.\d+)?$/.test(raw)) return;
        const end = parseFloat(raw);
        const duration = 850;
        const startTime = performance.now();
        function tick(now) {
            const progress = Math.min((now - startTime) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const value = end * eased;
            counter.textContent = Number.isInteger(end) ? Math.round(value) : value.toFixed(2);
            if (progress < 1) requestAnimationFrame(tick);
            else counter.textContent = raw;
        }
        requestAnimationFrame(tick);
    });

    const themeButton = document.querySelector('[onclick="toggleDark()"] i');
    if (themeButton) {
        const syncThemeIcon = () => {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            themeButton.className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        };
        syncThemeIcon();
        const oldToggle = window.toggleDark;
        window.toggleDark = function () {
            oldToggle();
            syncThemeIcon();
        };
    }
});
