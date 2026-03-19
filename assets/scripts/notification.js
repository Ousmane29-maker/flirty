(function () {
    // ── Filtres Toutes / Non lues ────────────────────────────────
    document.querySelectorAll('.notif-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            document.querySelectorAll('.notif-tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            const filter = this.dataset.filter;
            document.querySelectorAll('#notif-list .notif-item-wrap').forEach(function (item) {
                if (filter === 'unread') {
                    item.style.display = item.dataset.read === '0' ? '' : 'none';
                } else {
                    item.style.display = '';
                }
            });
        });
    });

    // ── Marquer comme lu au clic ─────────────────────────────────
    document.querySelectorAll('.notif-item').forEach(function (link) {
        link.addEventListener('click', async function (e) {
            e.preventDefault(); // bloque la navigation

            const wrap = this.closest('.notif-item-wrap');
            const id   = wrap?.dataset.id;
            const url  = this.href;

            if (!id) {
                window.location.href = url;
                return;
            }

            try {
                await fetch('/api/notifications/' + id + '/read', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
            } catch (_) {}

            window.location.href = url; // redirection après API
        });
    });


    document.querySelectorAll('.notif-delete').forEach(function (btn) {
        btn.addEventListener('click', async function (e) {
            e.preventDefault();
            e.stopPropagation();
            const id   = this.dataset.id;
            const wrap = this.closest('.notif-item-wrap');

            try {
                const res = await fetch('/api/notifications/' + id + '/delete', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    wrap.style.transition = 'opacity .2s, transform .2s';
                    wrap.style.opacity    = '0';
                    wrap.style.transform  = 'translateX(20px)';
                    setTimeout(() => wrap.remove(), 200);
                }
            } catch (_) {
                wrap.remove(); // supprimer visuellement même si réseau KO
            }
        });
    });

    // ── Tout marquer comme lu ────────────────────────────────────
    const markAllBtn = document.getElementById('mark-all-btn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', async function () {
            try {
                await fetch('/api/notifications/mark-all-read', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
            } catch (_) {}

            document.querySelectorAll('.notif-item.unread').forEach(function (item) {
                item.classList.remove('unread');
                const dot = item.querySelector('.notif-dot');
                if (dot) dot.remove();
                const msg = item.querySelector('.notif-message');
                if (msg) msg.style.fontWeight = '400';
            });

            document.querySelectorAll('#notif-list .notif-item-wrap').forEach(function (item) {
                item.dataset.read = '1';
            });

            markAllBtn.style.display = 'none';
            const label = document.querySelector('.notif-count-label');
            if (label) label.remove();
            const unreadTab = document.querySelector('[data-filter="unread"]');
            if (unreadTab) unreadTab.textContent = 'Non lues';
        });
    }
})();
