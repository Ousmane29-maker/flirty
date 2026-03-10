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

        if (btnPrev) btnPrev.disabled = (index === 0);
        if (btnNext) btnNext.disabled = (index === cards.length - 1);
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
            console.error('Erreur serveur unlike:', text);
            throw new Error(`HTTP ${response.status}`);
        }

        if (contentType.includes('application/json') && text) {
            return JSON.parse(text);
        }

        return {};
    }

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action="unlike"]');
        if (!btn) return;

        e.preventDefault();

        const card = btn.closest('.profile-card');
        const userId = card?.dataset?.userId;

        if (!card || !userId) return;

        try {
            await postInteraction(userId, 'unlike');

            const pos = cards.indexOf(card);
            if (pos !== -1) {
                cards.splice(pos, 1);
            }

            card.remove();

            if (index >= cards.length) {
                index = Math.max(0, cards.length - 1);
            }

            render();
        } catch (error) {
            console.error(error);
            alert("Erreur lors de l'action");
        }
    });

    document.addEventListener('click', function (e) {
        const infoButton = e.target.closest('.js-open-profile-modal');
        if (!infoButton) return;

        e.preventDefault();

        const profileId = infoButton.dataset.profileId;
        if (profileId && typeof window.openProfileModal === 'function') {
            window.openProfileModal(profileId);
        }
    });

    document.addEventListener('click', (e) => {
        const infoBtn = e.target.closest('.btn-info');
        if (!infoBtn) return;

        const page = document.querySelector('[data-likes-page="given"]');
        if (!page) return;


        setTimeout(() => {
            const btnLike = document.getElementById('btnLikeProfile');
            const btnLikeText = document.getElementById('btnLikeText');
            const btnPass = document.getElementById('btnPassProfile');
            const btnMessage = document.getElementById('btnSendMessage');

            if (btnLike) {
                btnLike.classList.add('already-liked');
                btnLike.setAttribute('data-action', 'unlike');
                btnLike.setAttribute('title', 'Ne plus aimer ce profil');
            }

            if (btnLikeText) {
                btnLikeText.textContent = 'Ne plus aimer';
            }

            if (btnPass) {
                btnPass.style.display = 'none';
            }

            if (btnMessage) {
                btnMessage.style.display = 'flex';
            }
        }, 200);
    });

    // Bouton principal de la modale sur la page liked
    document.addEventListener('click', async (e) => {
        const modalLikeBtn = e.target.closest('#btnLikeProfile');
        if (!modalLikeBtn) return;

        const page = document.querySelector('[data-likes-page="given"]');
        if (!page) return;

        e.preventDefault();

        const activeCard = document.querySelector('.profile-card:not(.is-hidden)');
        const userId = activeCard?.dataset?.userId;

        if (!userId) return;

        try {
            await postInteraction(userId, 'unlike');

            const pos = cards.indexOf(activeCard);
            if (pos !== -1) cards.splice(pos, 1);
            activeCard.remove();

            const modal = document.getElementById('profileModal');
            if (modal) {
                modal.classList.remove('active');
            }
            document.body.style.overflow = '';

            if (index >= cards.length) index = Math.max(0, cards.length - 1);

            render();
        } catch (err) {
            console.error(err);
            alert("Erreur lors de l'action");
        }
    });

    render();
});
