
// ══ INIT CHAT (scroll + envoi) ══
function initChat() {
    const messagesEl = document.getElementById('chat-messages');
    const input      = document.getElementById('msg-input');
    const sendBtn    = document.getElementById('send-btn');

    if (!messagesEl) return;

    // Scroll en bas
    messagesEl.scrollTop = messagesEl.scrollHeight;

    if (!input || !sendBtn) return;

    const SEND_URL = document.querySelector('.chat-input-bar')?.dataset.sendUrl;
    const CAN_SEND = input.dataset.canSend === 'true';

    // Auto-resize textarea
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
                // Ajouter "Aujourd'hui" seulement si aucun séparateur aujourd'hui n'existe déjà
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
                // Mettre à jour la preview dans la sidebar
                const activeItem = document.querySelector('.conv-item.active');
                if (activeItem) {
                    const preview = activeItem.querySelector('.conv-preview');
                    if (preview) {
                        const text = data.content.length > 45
                            ? data.content.slice(0, 45) + '…'
                            : data.content;
                        preview.textContent = 'Vous : ' + text;
                    }

                    // Mettre à jour le timestamp
                    const timestamp = activeItem.querySelector('.conv-timestamp');
                    if (timestamp) {
                        timestamp.textContent = data.sendingDate;
                    }

                    const badge = activeItem.querySelector('.unread-badge');
                    if (badge) badge.remove();

                    // Remonter la conversation en haut de la liste
                    const convItems = activeItem.closest('.conv-items');
                    if (convItems) {
                        convItems.prepend(activeItem);
                    }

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
        const row          = document.createElement('div');
        row.className      = 'bubble-row ' + (isMe ? 'me' : 'other');
        const bubble       = document.createElement('div');
        bubble.className   = 'bubble';
        bubble.textContent = content;
        const timeEl       = document.createElement('span');
        timeEl.className   = 'bubble-time';
        timeEl.textContent = time;
        bubble.appendChild(timeEl);
        row.appendChild(bubble);
        messagesEl.appendChild(row);
    }

    // Menu déroulant
    const moreBtn  = document.getElementById('chat-more-btn');
    const dropdown = document.getElementById('chat-dropdown');

    if (moreBtn && dropdown) {
        moreBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.classList.toggle('open');
        });
        //click ailleur
        document.addEventListener('click', function closeDropdown() {
            dropdown.classList.remove('open');
        });
    }
}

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
                (filter === 'pending' && el.classList.contains('conv-group-pending'));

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

            // ── Retirer le badge et remettre l'heure en normal ──
            const activeItem = document.querySelector('.conv-item.active');
            if (activeItem) {
                const badge = activeItem.querySelector('.unread-badge');
                if (badge) badge.remove();

                const timestamp = activeItem.querySelector('.conv-timestamp');
                if (timestamp) timestamp.classList.remove('unread');
            }

            // Réinitialiser scroll + envoi sur le nouveau fragment
            initChat();

        } catch (err) {
            window.location.href = link.href;
        }
    });
}



// ══ POINT D'ENTRÉE ══
document.addEventListener('DOMContentLoaded', function () {
    initChat();
    initFilters();
    initNavigation();
});
