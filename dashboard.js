// dashboard.js - fonctions partagées pour tous les dashboards

// filtrer les lignes du tableau selon la recherche
// s'execute à chaque fois que l'utilisateur tape dans le champ search
function filterTable(searchInputId, tableId) {
    var query = document.getElementById(searchInputId).value.toLowerCase();
    var rows  = document.querySelectorAll('#' + tableId + ' tbody tr');

    rows.forEach(function(row) {
        if (row.textContent.toLowerCase().includes(query)) {
            row.style.display = '';   // afficher la ligne
        } else {
            row.style.display = 'none'; // cacher la ligne
        }
    });
}
