let isLoading = false;
let currentProfileData = null;
let currentPhotoIndex = 0;
let isProfileLiked = false;
let shouldSwipeOnClose = false; // Pour éviter le double swipe
let locationText = '';
let initialModalView = 'profile'; //

// ===== GESTION DU SWIPE =====
document.addEventListener('DOMContentLoaded', () => {
    // --- Gérer l'animation et l'envoi du swipe ---
    function handleSwipe(button) {
        const card = button.closest('.profile-card');
        const type = button.dataset.type;
        const userId = card.dataset.userId;

        if (!card || card.classList.contains('swiping')) return;
        card.classList.add('swiping');

        const direction = type === 'like' ? 1000 : -1000;
        const rotation = type === 'like' ? 20 : -20;

        card.style.transition = 'transform 0.6s ease-in-out, opacity 0.5s';
        card.style.transform = `translateX(${direction}px) rotate(${rotation}deg)`;
        card.style.opacity = '0';

        sendInteraction(userId, type);

        setTimeout(() => {
            card.remove();
            checkStackSize();
        }, 300);
    }

    // --- Vérifier la taille et charger en AJAX ---
    function checkStackSize() {
        const remainingCards = document.querySelectorAll('.profile-card').length;

        if (remainingCards === 0) {
            const emptyMsg = document.getElementById('empty-stack-message');
            if (emptyMsg) {
                emptyMsg.style.display = 'flex';
            }
        }
    }


    async function sendInteraction(id, type) {

        try {
            const response = await fetch(`/interaction/${id}/${type}`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const data = await response.json();

            console.log("Réponse serveur :", data);

            if (data.matched) {
                alert("C'est un MATCH !");
            }
        } catch (error) {
            console.error("Erreur interaction:", error);
        }
    }

    // === DÉLÉGATION D'ÉVÉNEMENTS ===

    // Délégation pour les boutons swipe
    document.addEventListener('click', function(e) {
        const swipeButton = e.target.closest('.btn-swipe-action');
        if (swipeButton) {
            e.preventDefault();
            handleSwipe(swipeButton);
        }
    });

    // Délégation pour les boutons info
    document.addEventListener('click', function(e) {
        const infoButton = e.target.closest('.btn-info');
        if (infoButton) {
            e.preventDefault();
            const profileCard = infoButton.closest('.profile-card');
            const userId = profileCard?.dataset?.userId;

            if (userId && typeof openProfileModal === 'function') {
                console.log('Ouverture profil:', userId);
                openProfileModal(userId);
            }
        }
    });

    // Délégation pour le bouton message (sur les cartes de profil)
    document.addEventListener('click', function(e) {
        const messageButton = e.target.closest('.btn-round.message');
        if (messageButton) {
            e.preventDefault();
            const profileCard = messageButton.closest('.profile-card');
            const userId = profileCard?.dataset?.userId;

            if (userId && typeof openProfileModalAndMessage === 'function') {
                console.log('Ouverture profil + message:', userId);
                openProfileModalAndMessage(userId);
            }
        }
    });

    initReportModal();
});


// ===== GESTION DE LA MODALE DE PROFIL =====
window.openProfileModal = async function(profileId) {

    initialModalView = 'profile';

    try {
        const modal = document.getElementById('profileModal');
        if (!modal) {
            console.error('Élément profileModal introuvable !');
            return;
        }

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';

        setModalView('profile');

        const response = await fetch(`/api/profile/${profileId}`);

        if (!response.ok) {
            throw new Error('Erreur lors du chargement du profil');
        }

        const profileData = await response.json();
        currentProfileData = profileData;
        currentPhotoIndex = 0;
        isProfileLiked = profileData.isLiked || false;

        populateModal(profileData);

    } catch (error) {
        console.error('Erreur:', error);
        alert('Impossible de charger le profil');
        closeProfileModal();
    }
}

// Nouvelle fonction : Ouvrir modale + Like automatique + Vue message
window.openProfileModalAndMessage = async function(profileId) {
    initialModalView = 'message';
    console.log('Ouverture modale + like + message pour profil:', profileId);

    try {
        const modal = document.getElementById('profileModal');
        if (!modal) {
            console.error('Élément profileModal introuvable !');
            return;
        }

        modal.classList.add('active');
        document.body.style.overflow = 'hidden';

        setModalView('message');

        const response = await fetch(`/api/profile/${profileId}`);

        if (!response.ok) {
            throw new Error('Erreur lors du chargement du profil');
        }

        const profileData = await response.json();
        console.log('Données profil reçues:', profileData);

        currentProfileData = profileData;
        currentPhotoIndex = 0;

        // Peupler la modale d'abord
        populateModal(profileData);

        // le like sera déclenché à l'envoi du message
        isProfileLiked = profileData.isLiked || false;
        updateLikeButton();


    } catch (error) {
        console.error('Erreur:', error);
        alert('Impossible de charger le profil');
        closeProfileModal();
    }
}

function populateModal(data) {
    console.log('Population de la modale');

    // Nom et âge
    const modalProfileName = document.getElementById('modalProfileName');
    if (modalProfileName) {
        const nameText = data.age ? `${data.pseudo}, ${data.age} ans` : data.pseudo;
        modalProfileName.textContent = nameText;
    }

    // Localisation
    const modalLocation = document.getElementById('modalLocation');
    if (modalLocation) {
        locationText = '';
        if (data.city) {
            locationText = data.city;
            if (data.distance) {
                locationText += ` • À ${data.distance.toFixed(1)} km`;
            }
        }
        modalLocation.textContent = locationText;
    }

    // Présentation
    const presentationEl = document.getElementById('modalPresentation');
    if (presentationEl) {
        if (data.presentation) {
            presentationEl.textContent = data.presentation;
            if (presentationEl.parentElement) {
                presentationEl.parentElement.style.display = 'block';
            }
        } else if (presentationEl.parentElement) {
            presentationEl.parentElement.style.display = 'none';
        }
    }

    // Distance et intérêts communs
    const modalDistance = document.getElementById('modalDistance');
    const modalCommonInterests = document.getElementById('modalCommonInterests');
    if (modalDistance) modalDistance.textContent = `${data.distance.toFixed(1)} km` || 'N/A';
    if (modalCommonInterests) modalCommonInterests.textContent = data.commonInterestsCount || 0;

    // Centres d'intérêt
    const interestsContainer = document.getElementById('modalInterests');
    if (interestsContainer) {
        interestsContainer.innerHTML = '';

        if (data.interests && data.interests.length > 0) {
            const commonInterests = data.interests.filter(i => i.isCommon);
            const otherInterests = data.interests.filter(i => !i.isCommon);

            [...commonInterests, ...otherInterests].forEach(interest => {
                const tag = document.createElement('span');
                tag.className = interest.isCommon ? 'interest-tag interest-common' : 'interest-tag';
                tag.textContent = interest.name;
                interestsContainer.appendChild(tag);
            });

            if (interestsContainer.parentElement) {
                interestsContainer.parentElement.style.display = 'block';
            }
        } else if (interestsContainer.parentElement) {
            interestsContainer.parentElement.style.display = 'none';
        }
    }

    // Photos
    if (data.photos && data.photos.length > 0) {
        const photoUrls = data.photos.map(photo => `/profile/photo/${photo.path}`);
        console.log('Chargement de', photoUrls.length, 'photos');
        loadPhotos(photoUrls);
    } else {
        console.warn('Aucune photo trouvée');
        loadPhotos([]);
    }

    // Mettre à jour les boutons
    updateLikeButton();

    if (initialModalView === 'message') {
        showMessageView();
    } else {
        showProfileView();
    }
}

function setModalView(view) {
    const profileView = document.getElementById('profileView');
    const messageView = document.getElementById('messageView');

    if (!profileView || !messageView) return;

    if (view === 'message') {
        profileView.style.display = 'none';
        messageView.style.display = 'block';
    } else {
        profileView.style.display = 'block';
        messageView.style.display = 'none';
    }
}

function loadPhotos(photos) {
    const mainPhoto = document.getElementById('modalMainPhoto');
    const thumbnailsContainer = document.getElementById('modalThumbnails');
    const dotsContainer = document.getElementById('galleryDots');

    if (!mainPhoto) {
        console.error('modalMainPhoto introuvable');
        return;
    }

    if (photos.length === 0) {
        mainPhoto.src = '/images/default-avatar.jpg';
        if (thumbnailsContainer) thumbnailsContainer.innerHTML = '';
        if (dotsContainer) dotsContainer.innerHTML = '';
        updateArrows(0);
        return;
    }

    // Photo principale
    mainPhoto.src = photos[0];
    mainPhoto.onerror = () => {
        console.error('Erreur chargement photo:', photos[0]);
        mainPhoto.src = '/images/default-avatar.jpg';
    };

    // Miniatures
    if (thumbnailsContainer) {
        thumbnailsContainer.innerHTML = '';
        if (photos.length > 1) {
            photos.forEach((photo, index) => {
                const thumb = document.createElement('div');
                thumb.className = `thumbnail-item ${index === 0 ? 'active' : ''}`;
                thumb.innerHTML = `<img src="${photo}" alt="Photo ${index + 1}">`;
                thumb.onclick = () => selectPhoto(index);
                thumbnailsContainer.appendChild(thumb);
            });
        }
    }

    // Points de navigation
    if (dotsContainer) {
        dotsContainer.innerHTML = '';
        if (photos.length > 1) {
            photos.forEach((photo, index) => {
                const dot = document.createElement('div');
                dot.className = `gallery-dot ${index === 0 ? 'active' : ''}`;
                dot.onclick = () => selectPhoto(index);
                dotsContainer.appendChild(dot);
            });
        }
    }

    updateArrows(photos.length);

    if (currentProfileData) {
        currentProfileData.photoUrls = photos;
    }
}

window.changePhoto = async function(direction) {
    if (!currentProfileData || !currentProfileData.photoUrls) return;

    const photos = currentProfileData.photoUrls;
    currentPhotoIndex += direction;

    if (currentPhotoIndex < 0) currentPhotoIndex = photos.length - 1;
    if (currentPhotoIndex >= photos.length) currentPhotoIndex = 0;

    selectPhoto(currentPhotoIndex);
}

window.selectPhoto = async function(index) {
    if (!currentProfileData || !currentProfileData.photoUrls) return;

    const photos = currentProfileData.photoUrls;
    currentPhotoIndex = index;

    const mainPhoto = document.getElementById('modalMainPhoto');
    if (mainPhoto) {
        mainPhoto.src = photos[index];
    }

    document.querySelectorAll('.thumbnail-item').forEach((thumb, i) => {
        thumb.classList.toggle('active', i === index);
    });

    document.querySelectorAll('.gallery-dot').forEach((dot, i) => {
        dot.classList.toggle('active', i === index);
    });
}

function updateArrows(photoCount) {
    const prevBtn = document.getElementById('prevPhoto');
    const nextBtn = document.getElementById('nextPhoto');

    if (prevBtn && nextBtn) {
        const display = photoCount <= 1 ? 'none' : 'flex';
        prevBtn.style.display = display;
        nextBtn.style.display = display;
    }
}

window.closeProfileModal = async function() {
    console.log('Fermeture de la modale - isProfileLiked:', isProfileLiked);

    const modal = document.getElementById('profileModal');
    if (modal) {
        modal.classList.remove('active');
    }
    document.body.style.overflow = '';

    // Si le profil a été liké, déclencher le swipe automatiquement
    if (isProfileLiked && currentProfileData && !shouldSwipeOnClose) {
        const profileId = currentProfileData.id;
        setTimeout(() => {
            const profileCard = document.querySelector(`.profile-card[data-user-id="${profileId}"]`);
            if (profileCard) {
                const likeBtn = profileCard.querySelector('.btn-swipe-action[data-type="like"]');
                if (likeBtn) {
                    console.log('Déclenchement du swipe automatique (like)');
                    likeBtn.click();
                } else {
                    console.error('Bouton like introuvable');
                }
            } else {
                console.error('Carte profil introuvable pour ID:', profileId);
            }
        }, 400); // Augmenter le délai à 400ms
    }

    // Reset
    currentProfileData = null;
    currentPhotoIndex = 0;
    isProfileLiked = false;
    shouldSwipeOnClose = false;
}

window.likeProfileFromModal = async function () {
    if (!currentProfileData || isProfileLiked) return;

    try {
        const response = await fetch(`/interaction/${currentProfileData.id}/like`, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (response.ok) {
            isProfileLiked = true;
            updateLikeButton();
            console.log('Profil liké !');
        }
    } catch (error) {
        console.error('Erreur like:', error);
    }
}

function updateLikeButton() {
    const btnLike = document.getElementById('btnLikeProfile');
    const btnLikeText = document.getElementById('btnLikeText');
    const btnMessage = document.getElementById('btnSendMessage');
    const btnPass = document.getElementById('btnPassProfile');

    if (!btnLike || !btnLikeText || !btnMessage) return;

    if (isProfileLiked) {
        btnLike.classList.add('already-liked');
        btnLikeText.textContent = 'Profil déjà liké';
        btnMessage.style.display = 'flex';

        // Désactiver le bouton passer
        if (btnPass) {
            btnPass.disabled = true;
            btnPass.style.opacity = '0.5';
            btnPass.style.cursor = 'not-allowed';
            btnPass.style.pointerEvents = 'none';
        }
    } else {
        btnLike.classList.remove('already-liked');
        btnLikeText.textContent = 'J\'aime';
        btnMessage.style.display = 'none';

        // Réactiver le bouton passer
        if (btnPass) {
            btnPass.disabled = false;
            btnPass.style.opacity = '';
            btnPass.style.cursor = '';
            btnPass.style.pointerEvents = '';
        }
    }
}

function showProfileView() {
    const profileView = document.getElementById('profileView');
    const messageView = document.getElementById('messageView');

    if (profileView) profileView.style.display = 'block';
    if (messageView) messageView.style.display = 'none';
}

window.showMessageView = async function() {
    if (!currentProfileData) return;

    const messageRecipientName = document.getElementById('messageRecipientName');
    const messageTextarea = document.getElementById('messageTextarea');
    const messageCharCount = document.getElementById('messageCharCount');

    if (messageRecipientName) messageRecipientName.textContent = currentProfileData.pseudo;
    if (messageTextarea) messageTextarea.value = '';
    if (messageCharCount) messageCharCount.textContent = '0';

    const profileView = document.getElementById('profileView');
    const messageView = document.getElementById('messageView');

    if (profileView) profileView.style.display = 'none';
    if (messageView) messageView.style.display = 'block';
}

window.hideMessageView = async function() {
    showProfileView();
}

window.sendMessage = async function() {
    if (!currentProfileData) return;

    const messageTextarea = document.getElementById('messageTextarea');
    if (!messageTextarea) return;

    const messageText = messageTextarea.value.trim();

    if (!messageText) {
        alert('Veuillez écrire un message');
        return;
    }

    if (messageText.length > 500) {
        alert('Le message est trop long (max 500 caractères)');
        return;
    }

    try {
        // Liker le profil au moment de l'envoi (si pas déjà liké)
        if (!isProfileLiked) {
            console.log('Like du profil au moment de l\'envoi du message...');
            const likeResponse = await fetch(`/interaction/${currentProfileData.id}/like`, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (likeResponse.ok) {
                isProfileLiked = true;
                updateLikeButton();
                console.log('Profil liké !');
            } else {
                alert('Erreur lors du like, message non envoyé.');
                return;
            }
        }

        const response = await fetch('/api/premier-message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                recipientId: currentProfileData.id,
                message: messageText
            })
        });

        let data = null;
        try { data = await response.json(); } catch (e) {}

        if (response.ok && data?.success) {
            alert(data.message || 'Message envoyé !');
            showProfileView();
        } else {
            alert(data?.error || `Erreur (HTTP ${response.status})`);
        }
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors de l\'envoi');
    }
}

window.passProfile = async function() {
    if (!currentProfileData) return;

    shouldSwipeOnClose = true; // Empêcher le swipe automatique du like
    const profileId = currentProfileData.id;

    // Fermer la modale
    const modal = document.getElementById('profileModal');
    if (modal) {
        modal.classList.remove('active');
    }
    document.body.style.overflow = '';

    // Puis déclencher le swipe
    setTimeout(() => {
        const profileCard = document.querySelector(`.profile-card[data-user-id="${profileId}"]`);
        if (profileCard) {
            const passBtn = profileCard.querySelector('.btn-swipe-action[data-type="pass"]');
            if (passBtn) {
                console.log('Déclenchement du swipe (pass)');
                passBtn.click();
            }
        }
    }, 400);

    // Reset
    currentProfileData = null;
    currentPhotoIndex = 0;
    isProfileLiked = false;
    shouldSwipeOnClose = false;
}

// Événements
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('profileModal');
    if (!modal || !modal.classList.contains('active')) return;

    if (e.key === 'Escape') {
        closeProfileModal();
    } else if (e.key === 'ArrowLeft') {
        changePhoto(-1);
    } else if (e.key === 'ArrowRight') {
        changePhoto(1);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('profileModal');

    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                closeProfileModal();
            }
        });
    }

    const messageTextarea = document.getElementById('messageTextarea');
    const messageCharCount = document.getElementById('messageCharCount');

    if (messageTextarea && messageCharCount) {
        messageTextarea.addEventListener('input', function() {
            messageCharCount.textContent = this.value.length;
        });
    }

    console.log('Modale initialisée');
});


// ── Dropdown profil — au niveau global ──
document.addEventListener('click', function (e) {
    if (e.target.closest('#profile-more-btn')) {
        e.stopPropagation();
        const dropdown = document.getElementById('profile-dropdown');
        if (dropdown) dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        return;
    }

    const dropdown = document.getElementById('profile-dropdown');
    if (dropdown && !e.target.closest('#profile-dropdown')) {
        dropdown.style.display = 'none';
    }

    if (e.target.closest('#profile-report-btn')) {
        e.stopPropagation();
        const dd = document.getElementById('profile-dropdown');
        if (dd) dd.style.display = 'none';
        if (!currentProfileData) return;

        const overlay  = document.getElementById('report-modal-overlay');
        const pseudoEl = document.getElementById('report-pseudo');
        if (!overlay || !pseudoEl) { console.error('Modale signalement introuvable'); return; }

        pseudoEl.textContent       = currentProfileData.pseudo;
        overlay.dataset.userId     = currentProfileData.id;
        overlay.dataset.reportType = 'user';

        document.querySelectorAll('input[name="report-reason"]').forEach(r => r.checked = false);
        const desc = document.getElementById('report-description');
        if (desc) desc.value = '';
        const wrap = document.getElementById('report-details-wrap');
        if (wrap) wrap.style.display = 'none';

        overlay.style.display = 'flex';
    }
});


function initReportModal() {
    const overlay = document.getElementById('report-modal-overlay');
    const closeBtn = document.getElementById('report-modal-close');
    const cancelBtn = document.getElementById('report-btn-cancel');
    const submitBtn = document.getElementById('report-btn-submit');
    const pseudoEl = document.getElementById('report-pseudo');

    if (!overlay) return;

    function openModal(userId, pseudo) {
        pseudoEl.textContent = pseudo;
        overlay.dataset.reportType = 'conversation';
        overlay.dataset.userId = userId;

        document.querySelectorAll('input[name="report-reason"]').forEach(r => r.checked = false);
        document.getElementById('report-description').value = '';

        const wrap = document.getElementById('report-details-wrap');
        if (wrap) wrap.style.display = 'none';

        submitBtn.disabled = false;
        submitBtn.textContent = 'Signaler';

        overlay.style.display = 'flex';
    }

    function closeModal() {
        overlay.style.display = 'none';
    }

    // Délégation — fonctionne même après rechargement AJAX du chat
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('#report-user');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();
        openModal(btn.dataset.userId, btn.dataset.pseudo);
    });

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) closeModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
    });

    submitBtn.addEventListener('click', async function () {
        const reason = document.querySelector('input[name="report-reason"]:checked')?.value;
        if (!reason) {
            alert('Veuillez choisir une raison.');
            return;
        }

        // Après la vérification de reason
        if (reason === 'Autre') {
            const description = document.getElementById('report-description').value.trim();
            if (!description) {
                alert('Veuillez décrire la situation.');
                return;
            }
        }

        const description = document.getElementById('report-description').value.trim();
        const userId = overlay.dataset.userId;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Envoi...';

        try {
            const reportType = overlay.dataset.reportType || 'conversation';
            const res = await fetch(`/api/report/${reportType}/${userId}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: JSON.stringify({reason, description}),
            });

            const data = await res.json();

            if (res.ok && data.success) {
                closeModal();
                const toast = document.createElement('div');
                toast.textContent = 'Signalement envoyé.';
                Object.assign(toast.style, {
                    position: 'fixed', bottom: '1.5rem', left: '50%',
                    transform: 'translateX(-50%)',
                    background: '#111827', color: '#fff',
                    padding: '.65rem 1.25rem', borderRadius: '8px',
                    fontSize: '.875rem', zIndex: '9999',
                    boxShadow: '0 4px 12px rgba(0,0,0,.2)',
                });
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 3000);
            } else {
                alert(data.error || 'Erreur lors de l\'envoi du signalement.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Signaler';
            }
        } catch {
            alert('Erreur réseau.');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Signaler';
        }
    });

    // Afficher/masquer le champ détails selon la sélection
    document.addEventListener('change', function (e) {
        const radio = e.target.closest('input[name="report-reason"]');
        if (!radio) return;
        const wrap = document.getElementById('report-details-wrap');
        if (wrap) wrap.style.display = radio.value === 'Autre' ? 'block' : 'none';
    });
}

    //  FILTRES TEMPORAIRES
    const filterPanel  = document.getElementById('filter-panel');
    const filterOverlay = document.getElementById('filter-overlay');

// ouvrir/fermer
    document.addEventListener('click', function(e) {
        if (!filterPanel) return;

        const isFilterBtn = e.target.closest('.btn-filter-global') || e.target.closest('[data-open-filter]');
        const isCloseBtn = e.target.closest('#filter-close');
        const isInsidePanel = filterPanel.contains(e.target);

        // 1. Si on clique sur un bouton d'ouverture
        if (isFilterBtn) {
            e.preventDefault();
            filterPanel.classList.toggle('open');
            filterOverlay?.classList.toggle('open');
            return;
        }

        // 2. Si on clique sur le bouton fermer ou sur l'overlay
        if (isCloseBtn || e.target === filterOverlay) {
            filterPanel.classList.remove('open');
            filterOverlay?.classList.remove('open');
            return;
        }

        // 3. Fermer si on clique en dehors du panel (et que ce n'est pas un bouton d'ouverture)
        if (!isInsidePanel) {
            filterPanel.classList.remove('open');
            filterOverlay?.classList.remove('open');
        }
    });

    function closeFilterPanel() {
        filterPanel?.classList.remove('open');
    }

    document.getElementById('filter-close')?.addEventListener('click', closeFilterPanel);
    filterOverlay?.addEventListener('click', closeFilterPanel);

// Sliders - mise à jour des labels
    document.getElementById('filter-age-min')?.addEventListener('input', function() {
        const ageMax = document.getElementById('filter-age-max');
        if (parseInt(this.value) > parseInt(ageMax.value)) {
            ageMax.value = this.value;
            document.getElementById('label-age-max').textContent = this.value;
        }
        document.getElementById('label-age-min').textContent = this.value;
    });

    document.getElementById('filter-age-max')?.addEventListener('input', function() {
        const ageMin = document.getElementById('filter-age-min');
        if (parseInt(this.value) < parseInt(ageMin.value)) {
            ageMin.value = this.value;
            document.getElementById('label-age-min').textContent = this.value;
        }
        document.getElementById('label-age-max').textContent = this.value;
    });

    document.getElementById('filter-distance')?.addEventListener('input', function() {
        document.getElementById('label-distance').textContent = this.value;
    });

// Genre
    document.querySelectorAll('.gender-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.gender-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
        });
    });

// Appliquer - recharge avec les params GET
    document.getElementById('filter-apply')?.addEventListener('click', function() {
        const params = new URLSearchParams({
            ageMin:      document.getElementById('filter-age-min').value,
            ageMax:      document.getElementById('filter-age-max').value,
            distanceMax: document.getElementById('filter-distance').value,
            genderType:  document.querySelector('.gender-btn.active')?.dataset.gender ?? 'both',
        });
        window.location.href = `/discover?${params.toString()}`;
    });

// Réinitialiser - retour aux préférences en base
document.getElementById('filter-reset')?.addEventListener('click', async function() {
    try {
        await fetch('/discover/reset-filters', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
    } catch (e) {
        console.error('Erreur reset:', e);
    }
    window.location.href = '/discover';
});



