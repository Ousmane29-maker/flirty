// public/js/register.js

function updateFileName(input) {
    const wrapper = input.closest('.file-upload-wrapper');
    const labelText = wrapper.querySelector('.text');
    
    if (input.files && input.files.length > 1) {
        labelText.textContent = input.files.length + " fichiers sélectionnés";
    } else if (input.files && input.files.length === 1) {
        labelText.textContent = input.files[0].name;
    } else {
        labelText.textContent = "Cliquez pour ajouter vos documents";
    }
}

// Optionnel : Si tu veux gérer d'autres interactions spécifiques à l'inscription
document.addEventListener('DOMContentLoaded', () => {
    const fileInput = document.querySelector('.file-input');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            updateFileName(this);
        });
    }
});