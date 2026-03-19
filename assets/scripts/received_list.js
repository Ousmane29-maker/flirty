document.addEventListener('DOMContentLoaded', () => {
    let cards = Array.from(document.querySelectorAll('.profile-card'));
    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const empty = document.getElementById('empty-stack-message');

    let index = 0;

    function setEmpty(show) {
        if (empty) empty.style.display = show ? 'flex' : 'none';
        if (btnPrev) btnPrev.style.display = show ? 'none' : '';
        if (btnNext) btnNext.style.display = show ? 'none' : '';
    }

    function clamp() {
        if (index < 0) index = 0;
        if (index >= cards.length) index = Math.max(0, cards.length - 1);
    }

    function updateNavButtons(currentIndex, total) {
        const prevBtn = document.getElementById('btnPrev');
        const nextBtn = document.getElementById('btnNext');

        if (!prevBtn || !nextBtn) return;

        const prevDisabled = currentIndex === 0;
        const nextDisabled = currentIndex === total - 1;

        prevBtn.disabled = prevDisabled;
        nextBtn.disabled = nextDisabled;

        prevBtn.classList.toggle('disabled', prevDisabled);
        nextBtn.classList.toggle('disabled', nextDisabled);
    }

    function render() {
        if (cards.length === 0) {
            setEmpty(true);
            return;
        }

        setEmpty(false);
        clamp();

        cards.forEach((card, i) => {
            card.classList.toggle('is-hidden', i !== index);
        });

        updateNavButtons(index, cards.length)
    }

    btnPrev?.addEventListener('click', (e) => {
        e.preventDefault();
        index--;
        render();
    });

    btnNext?.addEventListener('click', (e) => {
        e.preventDefault();
        index++;
        render();
    });

    async function postInteraction(userId, action) {
        const response = await fetch(`/interaction/${userId}/${action}`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const contentType = response.headers.get('content-type') || '';
        const text = await response.text();

        if (!response.ok) {
            console.error('Erreur serveur like back:', text);
            throw new Error(`HTTP ${response.status}`);
        }

        if (contentType.includes('application/json') && text) {
            return JSON.parse(text);
        }

        return {};
    }

    // Supprime une carte du DOM et du tableau, puis re-render
    function removeCard(card) {
        const pos = cards.indexOf(card);
        if (pos !== -1) {
            cards.splice(pos, 1);
        }
        card.remove();

        if (index >= cards.length) {
            index = Math.max(0, cards.length - 1);
        }

        render();
    }

    // Like en retour via bouton directement sur la carte
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action="like"]');
        if (!btn) return;

        // Ignorer si c'est le bouton de la modale (géré séparément ci-dessous)
        if (btn.id === 'btnLikeProfile') return;

        e.preventDefault();

        const card = btn.closest('.profile-card');
        const userId = card?.dataset?.userId;

        if (!card || !userId) return;

        try {
            const data = await postInteraction(userId, 'like');

            if (data.matched) {
                alert("C'est un MATCH !");
            }

            removeCard(card);
        } catch (error) {
            console.error(error);
            alert("Erreur lors de l'action");
        }
    });

    // Ouverture de la modale via .js-open-profile-modal
    document.addEventListener('click', function(e) {
        const infoButton = e.target.closest('.js-open-profile-modal');
        if (!infoButton) return;

        e.preventDefault();

        const profileId = infoButton.dataset.profileId;
        if (profileId && typeof window.openProfileModal === 'function') {
            window.openProfileModal(profileId);
        }

        // Adapter les boutons de la modale pour le contexte "received"
        setTimeout(() => {
            const btnLike = document.getElementById('btnLikeProfile');
            const btnLikeText = document.getElementById('btnLikeText');
            const btnPass = document.getElementById('btnPassProfile');
            const btnMessage = document.getElementById('btnSendMessage');

            if (btnLikeText) btnLikeText.textContent = '❤️ Aimer en retour';
            if (btnLike) {
                btnLike.classList.remove('already-liked');
                btnLike.setAttribute('data-action', 'like');
            }
            if (btnPass) btnPass.style.display = 'none';
            if (btnMessage) btnMessage.style.display = 'none';
        }, 300);
    });

    // Like en retour via le bouton de la modale
    document.addEventListener('click', async (e) => {
        const modalLikeBtn = e.target.closest('#btnLikeProfile');
        if (!modalLikeBtn) return;

        e.preventDefault();

        const activeCard = cards[index];
        const userId = activeCard?.dataset?.userId;

        if (!activeCard || !userId) return;

        try {
            const data = await postInteraction(userId, 'like');

            if (data.matched) {
                alert("C'est un MATCH !");
            }

            // Fermer la modale
            const modal = document.getElementById('profileModal');
            if (modal) modal.classList.remove('active');
            document.body.style.overflow = '';

            removeCard(activeCard);
        } catch (err) {
            console.error(err);
            alert("Erreur lors de l'action");
        }
    });

    render();
});
