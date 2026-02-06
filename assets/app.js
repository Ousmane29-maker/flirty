import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
//import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

/**
 * GESTION DU MENU DROPDOWN (HEADER)
 */

document.addEventListener('click', (e) => {
    const trigger = e.target.closest('.profile-trigger');
    const dropdown = document.querySelector('.profile-dropdown');

    // Cas 1 : On clique sur le bouton (ou ses enfants comme l'icône)
    if (trigger) {
        e.preventDefault();
        e.stopPropagation();
        dropdown.classList.toggle('is-active');
        return; // On arrête là
    }

    // Cas 2 : On clique ailleurs (Fermeture)
    if (dropdown && !dropdown.contains(e.target)) {
        dropdown.classList.remove('is-active');
    }
});
