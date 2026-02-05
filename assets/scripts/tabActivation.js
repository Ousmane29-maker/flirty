document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.tabs-header .tab');
    const panels = document.querySelectorAll('.tab-panel');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {

            // Désactiver tous les tabs
            tabs.forEach(t => t.classList.remove('active'));
            // Cacher tous les panels
            panels.forEach(p => p.classList.remove('active'));

            // Activer le tab cliqué
            tab.classList.add('active');

            // Afficher le panel correspondant
            const target = tab.dataset.target;
            const panel = document.getElementById(target);
            if(panel){
                panel.classList.add('active');
            }
        });
    });
});
