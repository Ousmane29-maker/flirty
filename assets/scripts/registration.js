
let storedFiles = [];

function renderFileList() {
    const fileList = document.getElementById('file-list');
    const labelText = document.querySelector('.file-custom-label .text');
    const fileInput = document.querySelector('.file-input');

    if (!fileList || !labelText) return;

    fileList.innerHTML = '';
    storedFiles.forEach((file, index) => {
        const li = document.createElement('li');
        li.classList.add('file-item');
        li.innerHTML = `${file.name} <button type="button" data-index="${index}" class="remove-file">✖</button>`;
        fileList.appendChild(li);
    });

   
    if (storedFiles.length === 0) labelText.textContent = "Choisir des fichiers ou glisser-déposer";
    else if (storedFiles.length === 1) labelText.textContent = storedFiles[0].name;
    else labelText.textContent = `${storedFiles.length} fichiers sélectionnés`;

    if (fileInput) {
        const dataTransfer = new DataTransfer();
        storedFiles.forEach(file => dataTransfer.items.add(file));
        fileInput.files = dataTransfer.files;
    }
}

//  DÉLÉGATION : On ecoute tout le doc
document.addEventListener('change', (e) => {
    if (e.target && e.target.classList.contains('file-input')) {
        storedFiles = Array.from(e.target.files);
        renderFileList();
    }
});

document.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-file');
    if (btn) {
        const index = btn.getAttribute('data-index');
        storedFiles.splice(index, 1);
        renderFileList();
    }
});
