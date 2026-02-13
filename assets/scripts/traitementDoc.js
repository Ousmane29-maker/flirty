let scale = 1, panX = 0, panY = 0, isDragging = false, startX, startY;

document.addEventListener('DOMContentLoaded', () => {

    // Ouvrir la modale
    document.querySelectorAll('.js-open-verification').forEach(button => {
        document.querySelectorAll('.js-open-verification').forEach(button => {
            button.addEventListener('click', () => {
                const userName = button.dataset.username;
                const userId = button.dataset.userid;
                const documents = JSON.parse(button.dataset.docs || '[]');

                // Appel à la fonction qui ouvre le modal
                openModal(userName, documents, userId);
            });
        });
    });

    const viewInner = document.getElementById('view-inner');

    // Zoom souris centré
    viewInner.addEventListener('wheel', e => {
        e.preventDefault();
        const wrapper = document.getElementById('view-image-wrapper');
        if (!wrapper) return;

        const rect = viewInner.getBoundingClientRect();
        const mouseX = e.clientX - rect.left;
        const mouseY = e.clientY - rect.top;

        const imageX = (mouseX - rect.width/2 - panX) / scale;
        const imageY = (mouseY - rect.height/2 - panY) / scale;

        const delta = e.deltaY < 0 ? 0.1 : -0.1;
        const newScale = Math.min(Math.max(scale + delta, 1), 5);

        panX -= imageX * (newScale - scale);
        panY -= imageY * (newScale - scale);

        scale = newScale;
        limitPan();
        updateTransform();
    });

    // Drag
    viewInner.addEventListener('mousedown', e => {
        const wrapper = document.getElementById('view-image-wrapper');
        if(!wrapper) return;
        isDragging = true;
        startX = e.clientX - panX;
        startY = e.clientY - panY;
        viewInner.style.cursor = 'grabbing';
    });

    window.addEventListener('mousemove', e => {
        if(!isDragging) return;
        panX = e.clientX - startX;
        panY = e.clientY - startY;
        limitPan();
        updateTransform();
    });

    window.addEventListener('mouseup', () => {
        isDragging = false;
        viewInner.style.cursor = 'grab';
    });
});

// Ouvrir modale et liste documents
function openModal(userName, documents, userId) {
    document.body.classList.add('modal-open');
    const modal = document.getElementById('verification-modal');
    modal.classList.remove('hidden');

    document.getElementById('modal-user-name').innerText = userName;

    // Mettre à jour le formulaire du modal avec l'ID utilisateur
    const form = document.getElementById('approve-form');
    form.action = '/moderation/verifications/' + userId + '/approve';

    // Affichage des documents dans le modal
    const docContainer = document.getElementById('modal-documents');
    docContainer.innerHTML = '';
    documents.forEach(doc => {
        const item = document.createElement('div');
        item.className = 'modal-doc-item';
        item.textContent = doc.path;
        item.addEventListener('click', () => {
            loadDocument('/moderation/document/' + doc.path);
            docContainer.querySelectorAll('.modal-doc-item').forEach(el => el.classList.remove('active'));
            item.classList.add('active');
        });
        docContainer.appendChild(item);
    });

    const rejectForm = document.getElementById('reject-form');
    rejectForm.action = '/moderation/verifications/' + userId + '/reject';

    rejectForm.addEventListener('submit', e => {
        e.preventDefault(); // empêcher submit si vide
        const reason = document.getElementById('rejection-reason').value.trim();
        if (!reason) {
            alert('Vous devez préciser un motif pour le refus des documents.');
            return;
        }
        // Mettre le motif dans le champ caché
        document.getElementById('reject-reason-input').value = reason;

        // Submit réel
        rejectForm.submit();
    });


}


// Afficher un document dans la vue droite
function loadDocument(path){
    const viewInner = document.getElementById('view-inner');
    viewInner.innerHTML = `
        <div class="view-image-wrapper" id="view-image-wrapper">
            ${path.endsWith('.pdf') ? `<iframe src="${path}"></iframe>` : `<img src="${path}">`}
        </div>
    `;
    scale = 1; panX = 0; panY = 0;
    updateTransform();
}

// Appliquer transform
function updateTransform(){
    const wrapper = document.getElementById('view-image-wrapper');
    if(wrapper){
        wrapper.style.transform = `translate(-50%, -50%) translate(${panX}px, ${panY}px) scale(${scale})`;
    }
}

// Limiter déplacement pour ne pas dépasser le conteneur
function limitPan(){
    const wrapper = document.getElementById('view-image-wrapper');
    if(!wrapper) return;

    const viewInner = document.getElementById('view-inner');
    const containerWidth = viewInner.offsetWidth;
    const containerHeight = viewInner.offsetHeight;

    const img = wrapper.querySelector('img, iframe');
    if(!img) return;

    const imageWidth = img.naturalWidth * scale || containerWidth;
    const imageHeight = img.naturalHeight * scale || containerHeight;

    const maxX = Math.max((imageWidth - containerWidth)/2, 0);
    const maxY = Math.max((imageHeight - containerHeight)/2, 0);

    panX = Math.min(Math.max(panX, -maxX), maxX);
    panY = Math.min(Math.max(panY, -maxY), maxY);
}

// Fermer modale
function closeModal(){
    document.getElementById('verification-modal').classList.add('hidden');
    document.body.classList.remove('modal-open');
}
