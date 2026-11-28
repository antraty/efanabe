document.addEventListener('DOMContentLoaded', function() {
    // Sidebar responsive avec overlay
    var hamburger = document.getElementById('tsindry-hamburger');
    var sidebar = document.getElementById('menu-ankavia');

    // Créer l'overlay dynamiquement
    var overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);

    function ouvrirSidebar() {
        sidebar.classList.add('miseho');
        overlay.classList.add('miseho');
        document.body.style.overflow = 'hidden';
    }
    function fermerSidebar() {
        sidebar.classList.remove('miseho');
        overlay.classList.remove('miseho');
        document.body.style.overflow = '';
    }

    if (hamburger && sidebar) {
        hamburger.addEventListener('click', function(e) {
            e.stopPropagation();
            if (sidebar.classList.contains('miseho')) {
                fermerSidebar();
            } else {
                ouvrirSidebar();
            }
        });
        // Fermer quand on clique sur l'overlay
        overlay.addEventListener('click', fermerSidebar);
        // Fermer quand on clique sur un lien du menu (mobile UX)
        sidebar.querySelectorAll('a').forEach(function(lien) {
            lien.addEventListener('click', function() {
                if (window.innerWidth < 992) fermerSidebar();
            });
        });
    }

    // Dropdown matières (sokajy)
    var sokajyBtn = document.getElementById('sokajy-fianarana');
    var sokajyList = document.getElementById('lisitra-sokajy');
    var chevron = document.getElementById('chevron-sokajy');
    if (sokajyBtn && sokajyList) {
        sokajyBtn.addEventListener('click', function(e) {
            e.preventDefault();
            sokajyList.classList.toggle('miseho');
            if (chevron) {
                chevron.classList.toggle('fa-chevron-down');
                chevron.classList.toggle('fa-chevron-up');
            }
        });
        // Fermer le dropdown si on clique ailleurs
        document.addEventListener('click', function(e){
            if (
                sokajyList.classList.contains('miseho') &&
                !sokajyList.contains(e.target) &&
                e.target !== sokajyBtn &&
                (!chevron || e.target !== chevron)
            ) {
                sokajyList.classList.remove('miseho');
                if (chevron && !chevron.classList.contains('fa-chevron-down')) {
                    chevron.classList.add('fa-chevron-down');
                    chevron.classList.remove('fa-chevron-up');
                }
            }
        });
    }
});