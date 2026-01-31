document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.querySelector('.file-input');
    const fileList = document.getElementById('file-list');
    const labelText = document.querySelector('.file-custom-label .text');

    if (!fileInput || !fileList || !labelText) return;

    let storedFiles = [];

    // --- Mettre à jour l'input réel
    function updateFileInput() {
        const dataTransfer = new DataTransfer();
        storedFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }

    // --- Mettre à jour le label
    function updateFileLabel() {
        if (storedFiles.length === 0) {
            labelText.textContent = "Choisir des fichiers ou glisser-déposer";
        } else if (storedFiles.length === 1) {
            labelText.textContent = storedFiles[0].name;
        } else {
            labelText.textContent = `${storedFiles.length} fichiers sélectionnés`;
        }
    }

    // --- Afficher la liste
    function renderFileList() {
        fileList.innerHTML = '';
        storedFiles.forEach((file, index) => {
            const li = document.createElement('li');
            li.classList.add('file-item');
            li.innerHTML = `
                ${file.name} <button type="button" data-index="${index}" class="remove-file">✖</button>
            `;
            li.querySelector('.remove-file').addEventListener('click', () => {
                storedFiles.splice(index, 1);
                updateFileInput();
                renderFileList();
            });
            fileList.appendChild(li);
        });
        updateFileLabel();
        updateFileInput();
    }

    // --- Quand l'utilisateur sélectionne de nouveaux fichiers
    fileInput.addEventListener('change', (e) => {
        storedFiles = Array.from(e.target.files); // Remplacer complètement les fichiers
        renderFileList();
    });

    // --- Initialiser le label et la liste
    storedFiles = []; // Pas de persistance après une erreur
    renderFileList();
});
