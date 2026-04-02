// ══ INIT CHAT (scroll + envoi) ══
function initChat() {
    const messagesEl = document.getElementById('chat-messages');
    const input      = document.getElementById('msg-input');
    const sendBtn    = document.getElementById('send-btn');

    if (!messagesEl) return;

    messagesEl.scrollTop = messagesEl.scrollHeight;

    const moreBtn  = document.getElementById('chat-more-btn');
    const dropdown = document.getElementById('chat-dropdown');

    if (moreBtn && dropdown) {
        moreBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('open');
        });
        document.addEventListener('click', function () {
            dropdown.classList.remove('open');
        });
    }

    if (!input || !sendBtn) return;

    const SEND_URL = document.querySelector('.chat-input-bar')?.dataset.sendUrl;
    const CAN_SEND = input.dataset.canSend === 'true';

    input.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 100) + 'px';
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); doSend(); }
    });

    sendBtn.addEventListener('click', doSend);

    async function doSend() {
        if (!CAN_SEND) return;
        const text = input.value.trim();
        if (!text) return;
        sendBtn.disabled = true;
        try {
            const res  = await fetch(SEND_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ message: text }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                input.value = '';
                input.style.height = 'auto';

                const allSeps = messagesEl.querySelectorAll('.date-sep span');
                const lastSep = allSeps[allSeps.length - 1];
                const alreadyToday = lastSep && lastSep.textContent.includes("Aujourd'hui");

                if (!alreadyToday) {
                    const sep = document.createElement('div');
                    sep.className = 'date-sep';
                    sep.innerHTML = "<span>Aujourd'hui</span>";
                    messagesEl.appendChild(sep);
                }

                appendBubble(data.content, data.sendingDate, true);
                messagesEl.scrollTop = messagesEl.scrollHeight;

                const activeItem = document.querySelector('.conv-item.active');
                if (activeItem) {
                    const preview = activeItem.querySelector('.conv-preview');
                    if (preview) {
                        const t = data.content.length > 45 ? data.content.slice(0, 45) + '…' : data.content;
                        preview.textContent = 'Vous : ' + t;
                    }
                    const timestamp = activeItem.querySelector('.conv-timestamp');
                    if (timestamp) timestamp.textContent = data.sendingDate;
                    activeItem.querySelector('.unread-badge')?.remove();
                    activeItem.closest('.conv-items')?.prepend(activeItem);
                }
            } else {
                alert(data.error || 'Erreur lors de l\'envoi');
            }
        } catch (err) {
            alert('Erreur réseau');
        } finally {
            sendBtn.disabled = false;
            input.focus();
        }
    }

    function appendBubble(content, time, isMe) {
        const row        = document.createElement('div');
        row.className    = 'bubble-row ' + (isMe ? 'me' : 'other');
        const bubble     = document.createElement('div');
        bubble.className = 'bubble';
        bubble.textContent = content;
        const timeEl     = document.createElement('span');
        timeEl.className = 'bubble-time';
        timeEl.textContent = time;
        bubble.appendChild(timeEl);
        row.appendChild(bubble);
        messagesEl.appendChild(row);
    }
}

// ══ BLOCAGE ══
async function reloadChat() {
    window.location.reload();
}

function getOtherIdFromUrl() {
    const parts = window.location.pathname.split('/');
    return parts[parts.length - 1];
}

document.addEventListener('click', async function (e) {
    const btn = e.target.closest('#block-user');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (!confirm('Voulez-vous vraiment bloquer cette conversation ?')) return;
    const otherId = getOtherIdFromUrl();
    try {
        const res  = await fetch(`/messages/${otherId}/block`, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.ok && data.success) { await reloadChat(); } else { alert(data.error || 'Erreur lors du blocage.'); }
    } catch { alert('Erreur réseau.'); }
});

document.addEventListener('click', async function (e) {
    const btn = e.target.closest('#unblock-user');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (!confirm('Voulez-vous débloquer cette conversation ?')) return;
    const otherId = getOtherIdFromUrl();
    try {
        const res  = await fetch(`/messages/${otherId}/unblock`, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.ok && data.success) { await reloadChat(); } else { alert(data.error || 'Erreur lors du déblocage.'); }
    } catch { alert('Erreur réseau.'); }
});

// ══ FILTRES ══
function initFilters() {
    const savedFilter = localStorage.getItem('convFilter') || 'all';
    document.querySelectorAll('.conv-filter-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.filter === savedFilter);
    });

    function applyFilters() {
        const q      = document.getElementById('conv-search-input').value.toLowerCase().trim();
        const filter = document.querySelector('.conv-filter-btn.active')?.dataset.filter || 'all';
        document.querySelectorAll('.conv-searchable').forEach(el => {
            const matchesSearch = (el.dataset.name || '').includes(q);
            const matchesFilter =
                filter === 'all' ||
                (filter === 'matches' && el.classList.contains('conv-group-matches')) ||
                (filter === 'pending' && el.classList.contains('conv-group-pending')) ||
                (filter === 'blocked' && el.classList.contains('conv-group-blocked'));
            el.style.display = (matchesSearch && matchesFilter) ? '' : 'none';
        });
    }

    applyFilters();
    document.querySelector('.conv-items').style.visibility = 'visible';
    document.getElementById('conv-search-input').addEventListener('input', applyFilters);
    document.querySelectorAll('.conv-filter-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.conv-filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            localStorage.setItem('convFilter', this.dataset.filter);
            applyFilters();
        });
    });
}

// ══ NAVIGATION AJAX ══
function initNavigation() {
    document.addEventListener('click', async function (e) {
        const link = e.target.closest('[data-conv-id]');
        if (!link) return;

        e.preventDefault();

        document.querySelectorAll('.conv-item').forEach(i => i.classList.remove('active'));
        link.classList.add('active');

        const id         = link.dataset.convId;
        const chatWindow = document.getElementById('chat-window');

        // Sur index.html.twig (pas de chat-window) → navigation normale
        if (!chatWindow) {
            window.location.href = link.href;
            return;
        }

        try {
            const res = await fetch(`/messages/${id}/partial`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!res.ok) {
                window.location.href = link.href;
                return;
            }

            const html = await res.text();
            chatWindow.outerHTML = html;
            window.history.pushState({}, '', `/messages/${id}`);

            // Retirer le badge et remettre l'heure en normal
            const activeItem = document.querySelector('.conv-item.active');
            if (activeItem) {
                activeItem.querySelector('.unread-badge')?.remove();
                activeItem.querySelector('.conv-timestamp')?.classList.remove('unread');
            }

            // Réinitialiser scroll + envoi
            initChat();

            // Stoppe l'ancien polling et relance pour la nouvelle conv
            if (window._msgPollingInterval) {
                clearInterval(window._msgPollingInterval);
                window._msgPollingInterval = null;
            }
            initMessagePolling();

        } catch (err) {
            window.location.href = link.href;
        }
    });
}

// ══ REPORT MODAL ══
function initReportModal() {
    const overlay   = document.getElementById('report-modal-overlay');
    const closeBtn  = document.getElementById('report-modal-close');
    const cancelBtn = document.getElementById('report-btn-cancel');
    const submitBtn = document.getElementById('report-btn-submit');
    const pseudoEl  = document.getElementById('report-pseudo');

    if (!overlay) return;

    function openModal(userId, pseudo) {
        pseudoEl.textContent = pseudo;
        overlay.dataset.reportType = 'conversation';
        overlay.dataset.userId = userId;
        document.querySelectorAll('input[name="report-reason"]').forEach(r => r.checked = false);
        document.getElementById('report-description').value = '';
        const wrap = document.getElementById('report-details-wrap');
        if (wrap) wrap.style.display = 'none';
        submitBtn.disabled    = false;
        submitBtn.textContent = 'Signaler';
        overlay.style.display = 'flex';
    }

    function closeModal() { overlay.style.display = 'none'; }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('#report-user');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        openModal(btn.dataset.userId, btn.dataset.pseudo);
    });

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModal(); });

    submitBtn.addEventListener('click', async function () {
        const reason = document.querySelector('input[name="report-reason"]:checked')?.value;
        if (!reason) { alert('Veuillez choisir une raison.'); return; }
        if (reason === 'Autre') {
            const description = document.getElementById('report-description').value.trim();
            if (!description) { alert('Veuillez décrire la situation.'); return; }
        }
        const description = document.getElementById('report-description').value.trim();
        const userId      = overlay.dataset.userId;
        submitBtn.disabled    = true;
        submitBtn.textContent = 'Envoi...';
        try {
            const reportType = overlay.dataset.reportType || 'conversation';
            const res  = await fetch(`/api/report/${reportType}/${userId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ reason, description }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                closeModal();
                const toast = document.createElement('div');
                toast.textContent = 'Signalement envoyé.';
                Object.assign(toast.style, {
                    position: 'fixed', bottom: '1.5rem', left: '50%',
                    transform: 'translateX(-50%)', background: '#111827', color: '#fff',
                    padding: '.65rem 1.25rem', borderRadius: '8px', fontSize: '.875rem',
                    zIndex: '9999', boxShadow: '0 4px 12px rgba(0,0,0,.2)',
                });
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 3000);
            } else {
                alert(data.error || 'Erreur lors de l\'envoi signalement.');
                submitBtn.disabled    = false;
                submitBtn.textContent = 'Signaler';
            }
        } catch {
            alert('Erreur réseau.');
            submitBtn.disabled    = false;
            submitBtn.textContent = 'Signaler';
        }
    });

    document.addEventListener('change', function (e) {
        const radio = e.target.closest('input[name="report-reason"]');
        if (!radio) return;
        const wrap = document.getElementById('report-details-wrap');
        if (wrap) wrap.style.display = radio.value === 'Autre' ? 'block' : 'none';
    });
}

// ══ POLLING MESSAGES (conv active) ══
function initMessagePolling() {
    const messagesEl = document.getElementById('chat-messages');
    if (!messagesEl) return;

    const otherId    = getOtherIdFromUrl();
    if (!otherId || isNaN(otherId)) return;

    const otherPhoto  = messagesEl.dataset.otherPhoto  || '';
    const otherPseudo = messagesEl.dataset.otherPseudo || '?';

    let lastId = 0;

    fetch(`/api/conversation/${otherId}/messages?after=0`)
        .then(r => r.json())
        .then(msgs => {
            if (msgs.length) lastId = Math.max(...msgs.map(m => m.id));
            window._msgPollingInterval = setInterval(pollMessages, 5_000);
        })
        .catch(() => {
            window._msgPollingInterval = setInterval(pollMessages, 5_000);
        });

    async function pollMessages() {
        const el = document.getElementById('chat-messages');
        if (!el) { clearInterval(window._msgPollingInterval); return; }

        try {
            const res  = await fetch(`/api/conversation/${otherId}/messages?after=${lastId}`);
            if (!res.ok) return;
            const msgs = await res.json();
            if (!msgs.length) return;

            msgs.forEach(msg => {
                lastId = Math.max(lastId, msg.id);
                if (msg.isMe) return;

                // Séparateur aujourd'hui si nécessaire
                const allSeps = el.querySelectorAll('.date-sep span');
                const lastSep = allSeps[allSeps.length - 1];
                if (!lastSep || !lastSep.textContent.includes("Aujourd'hui")) {
                    const sep = document.createElement('div');
                    sep.className = 'date-sep';
                    sep.innerHTML = "<span>Aujourd'hui</span>";
                    el.appendChild(sep);
                }

                // Avatar de l'autre
                const avatarHtml = otherPhoto
                    ? `<img src="${otherPhoto}" alt="${otherPseudo}">`
                    : otherPseudo.charAt(0).toUpperCase();

                const row = document.createElement('div');
                row.className = 'bubble-row other';
                row.innerHTML = `
                    <div class="bubble-mini-av">${avatarHtml}</div>
                    <div class="bubble">${msg.contenu}<span class="bubble-time">${msg.time}</span></div>`;
                el.appendChild(row);
                el.scrollTop = el.scrollHeight;
            });

            const badge = document.getElementById('message-badge');
            if (badge) badge.style.display = 'none';

        } catch (_) {}
    }
}

// ══ POLLING SIDEBAR (conversations non actives) ══
function initSidebarPolling() {
    if (!document.querySelector('.conv-items')) return;

    async function pollSidebar() {
        try {
            const summaryRes = await fetch('/api/conversations/summary');
            if (!summaryRes.ok) return;
            const entries = await summaryRes.json();

            entries.forEach(entry => {
                const item = document.querySelector(`.conv-item[data-conv-id="${entry.otherId}"]`);
                if (!item || item.classList.contains('active')) return;

                // Badge non lus
                let badge = item.querySelector('.unread-badge');
                if (entry.unreadCount > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'unread-badge';
                        item.querySelector('.conv-preview-row')?.appendChild(badge);
                    }
                    badge.textContent = entry.unreadCount;
                    item.querySelector('.conv-timestamp')?.classList.add('unread');
                } else {
                    badge?.remove();
                    item.querySelector('.conv-timestamp')?.classList.remove('unread');
                }

                // Preview du dernier message
                if (entry.preview) {
                    const preview = item.querySelector('.conv-preview');
                    if (preview) {
                        preview.textContent = entry.preview.length > 45
                            ? entry.preview.slice(0, 45) + '…'
                            : entry.preview;
                    }
                }
            });
        } catch (_) {}
    }

    setInterval(pollSidebar, 5_000);
}

// ══ POINT D'ENTRÉE ══
document.addEventListener('DOMContentLoaded', function () {
    initChat();
    initFilters();
    initNavigation();
    initReportModal();
    initMessagePolling();
    initSidebarPolling();
});
