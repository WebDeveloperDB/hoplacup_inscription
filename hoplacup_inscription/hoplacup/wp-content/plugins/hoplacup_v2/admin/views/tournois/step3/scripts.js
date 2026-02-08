
document.addEventListener('DOMContentLoaded', function () {
    const tabLinks = document.querySelectorAll('.tab-links li');
    const tabContents = document.querySelectorAll('.tab-content .tab');

    // Retrieve the active tab from localStorage
    const activeTab = localStorage.getItem('activeTab');
    if (activeTab) {
        tabLinks.forEach(link => link.classList.remove('active'));
        tabContents.forEach(content => content.classList.remove('active'));

        document.querySelector(`.tab-links li a[href="#${activeTab}"]`).parentElement.classList.add('active');
        document.getElementById(activeTab).classList.add('active');
    } else {
        tabLinks[0].classList.add('active');
        tabContents[0].classList.add('active');
    }

    tabLinks.forEach(link => {
        link.addEventListener('click', function (event) {
            event.preventDefault();

            // Remove active class from all tabs and links
            tabLinks.forEach(link => link.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));

            // Add active class to the clicked tab and corresponding content
            this.classList.add('active');
            const target = this.querySelector('a').getAttribute('href').substring(1);
            document.getElementById(target).classList.add('active');

            // Save the active tab to localStorage
            localStorage.setItem('activeTab', target);
        });
    });
});

function attachCopyPasteEvents() {
    // Gestion du bouton Copier
    document.querySelectorAll('.copy-time').forEach((button) => {
        button.addEventListener('click', function () {
            const currentForm = this.closest('form');
            const currentInput = currentForm.querySelector('input[type="datetime-local"]');
            if (currentInput && currentInput.value) {
                window.copiedTime = currentInput.value;
            }
        });
    });

    // Gestion du bouton Coller
    document.querySelectorAll('.paste-time').forEach((button) => {
        button.addEventListener('click', function () {
            const currentForm = this.closest('form');
            const currentInput = currentForm.querySelector('input[type="datetime-local"]');
            if (window.copiedTime && currentInput) {
                currentInput.value = window.copiedTime;
                // Déclencher l'envoi automatique
                $(currentInput).trigger('change');
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const editStartBtn = document.querySelector('.edit-tournoi-name-button');
    const editStartModal = document.getElementById('edit-phase-modal');
    const closeStartModal = document.getElementById('close-modal');

    editStartBtn.addEventListener('click', function () {
        editStartModal.style.display = 'flex';
    });
    closeStartModal.addEventListener('click', function () {
        editStartModal.style.display = 'none';
    });

    const editEndBtn = document.querySelector('.edit-tournoi-end-time-button');
    const editEndModal = document.getElementById('edit-end-time-modal');
    const closeEndModal = document.getElementById('close-end-time-modal');

    editEndBtn.addEventListener('click', function () {
        const tournoiId = this.getAttribute('data-tournoi-id');
        document.getElementById('edit-tournoi-end-id').value = tournoiId;
        editEndModal.style.display = 'flex';
    });
    closeEndModal.addEventListener('click', function () {
        editEndModal.style.display = 'none';
    });

    window.addEventListener('click', function (e) {
        if (e.target === editStartModal) editStartModal.style.display = 'none';
        if (e.target === editEndModal) editEndModal.style.display = 'none';
    });

});

let allMatches = [];
let currentPage = 1;
const matchesPerPage = 10;

const sortState = {};  // colonne -> true (asc) / false (desc)
const sortOrder = [];  // liste de colonnes dans l'ordre d'application

document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById("matches-table");
    allMatches = Array.from(table.querySelectorAll("tbody tr"));

    const storedPage = localStorage.getItem('currentPage');
    currentPage = storedPage ? parseInt(storedPage) : 1;

    sortState[4] = true;
    sortOrder.length = 0;
    sortOrder.push(4);

    allMatches.sort((a, b) => {
        const inputA = a.cells[4].querySelector("input[type='datetime-local']");
        const inputB = b.cells[4].querySelector("input[type='datetime-local']");
        const dateA = inputA?.value ? new Date(inputA.value) : null;
        const dateB = inputB?.value ? new Date(inputB.value) : null;
        
        // Gestion des valeurs null : on les place en fin
        if (!dateA && !dateB) return 0;
        if (!dateA) return 1;
        if (!dateB) return -1;
        
        return dateA - dateB; 
    });
    updateArrows();
    showPage(1);
    attachCopyPasteEvents();

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            localStorage.setItem('currentPage', currentPage);
        });
    });

    // Initialisation de Select2 pour les filtres (si besoin)
    $(document).ready(function() {
        $('#equipes_id').select2({
            placeholder: "<?php echo esc_html($selected_team_name); ?>",
            minimumInputLength: 0,
            allowClear: true,
        });
    });
});



function showPage(pageNumber) {
    currentPage = pageNumber;
    localStorage.setItem('currentPage', currentPage);
    const table = document.getElementById("matches-table");
    const tbody = table.querySelector("tbody");

    // Supprime les lignes affichées
    tbody.innerHTML = "";

    const start = (pageNumber - 1) * matchesPerPage;
    const end = start + matchesPerPage;
    const totalPages = Math.ceil(allMatches.length / matchesPerPage);

    const visibleRows = allMatches.slice(start, end);
    visibleRows.forEach(row => tbody.appendChild(row));

    updatePagination(totalPages, pageNumber);
    attachCopyPasteEvents();
}

function updatePagination(totalPages, pageNumber) {
    const paginationContainer = document.getElementById('pagination-container');
    const maxVisibleButtons = 3;
    paginationContainer.innerHTML = '';

    if (totalPages <= 1) return;

    const prevArrow = document.createElement('button');
    prevArrow.textContent = '«';
    prevArrow.disabled = pageNumber === 1;
    prevArrow.onclick = () => showPage(pageNumber - 1);
    paginationContainer.appendChild(prevArrow);

    const startPage = Math.max(1, pageNumber - Math.floor(maxVisibleButtons / 2));
    const endPage = Math.min(totalPages, startPage + maxVisibleButtons - 1);

    for (let i = startPage; i <= endPage; i++) {
        const button = document.createElement('button');
        button.textContent = i;
        button.classList.add('pagination-button');
        if (i === pageNumber) button.classList.add('current');
        button.onclick = () => showPage(i);
        paginationContainer.appendChild(button);
    }

    const nextArrow = document.createElement('button');
    nextArrow.textContent = '»';
    nextArrow.disabled = pageNumber === totalPages;
    nextArrow.onclick = () => showPage(pageNumber + 1);
    paginationContainer.appendChild(nextArrow);
}

function trier(columnIndex) {
    // Réinitialiser les autres tris
    Object.keys(sortState).forEach(key => {
        if (parseInt(key) !== columnIndex) {
            delete sortState[key];
        }
    });

    // Inverser le sens du tri pour la colonne cliquée
    sortState[columnIndex] = !sortState[columnIndex];

    // Réinitialiser ordre
    sortOrder.length = 0;
    sortOrder.push(columnIndex);

    allMatches.sort((a, b) => {
        for (let i = 0; i < sortOrder.length; i++) {
            const col = sortOrder[i];
            const dir = sortState[col];

            let valA = "", valB = "";

            if (col === 4) {
                // Tri par date (datetime-local)
                const inputA = a.cells[col].querySelector("input[type='datetime-local']");
                const inputB = b.cells[col].querySelector("input[type='datetime-local']");

                const dateA = inputA?.value ? new Date(inputA.value) : null;
                const dateB = inputB?.value ? new Date(inputB.value) : null;

                if (!dateA && !dateB) continue;
                if (!dateA) return dir ? 1 : -1;
                if (!dateB) return dir ? -1 : 1;

                valA = dateA;
                valB = dateB;
            } else if (col === 6) {
                // Tri par terrain (texte du <select>)
                const selectA = a.cells[col].querySelector("select");
                const selectB = b.cells[col].querySelector("select");

                valA = selectA?.selectedOptions[0]?.textContent.trim().toLowerCase() || "";
                valB = selectB?.selectedOptions[0]?.textContent.trim().toLowerCase() || "";

                if (!valA && !valB) continue;
                if (!valA) return dir ? 1 : -1;
                if (!valB) return dir ? -1 : 1;
            } else {
                valA = a.cells[col]?.textContent?.trim().toLowerCase() || "";
                valB = b.cells[col]?.textContent?.trim().toLowerCase() || "";
            }

            if (valA < valB) return dir ? -1 : 1;
            if (valA > valB) return dir ? 1 : -1;
        }

        return 0;
    });

    updateArrows();
    showPage(1);
}

function updateArrows() {
    const arrows = document.querySelectorAll(".tri");
    
    // Réinitialiser l'état actif sur tous les th
    document.querySelectorAll("th[data-column]").forEach(th => {
        th.classList.remove("active-sort");
    });
    
    arrows.forEach(arrow => {
        const th = arrow.closest("th");
        const colIndex = parseInt(th.getAttribute("data-column"));
        
        if (sortState.hasOwnProperty(colIndex)) {
            // Marquer l'en-tête actif
            th.classList.add("active-sort");
            // Tri actif : couleur verte et opacité pleine
            arrow.style.color = "green";
            arrow.style.opacity = "1";
            
            if (sortState[colIndex]) {
                // Tri ascendant : flèche vers le haut (-90°)
                arrow.style.transform = "rotate(90deg)";
            } else {
                // Tri descendant : flèche vers le bas (90°)
                arrow.style.transform = "rotate(-90deg)";
            }
        } else {
            // Non trié : flèche noire et opacité réduite
            arrow.style.color = "#000";
            arrow.style.transform = "rotate(0deg)";
            arrow.style.opacity = "0.3";
        }
    });
}


jQuery(document).ready(function ($) {
    // Lors du changement du select dans un formulaire d'assignation de terrain
    $(document).on('change', '.select-terrain', function () {
        var form = $(this).closest('.assign-terrain-form');
        // Récupérer match_id et tournoi_id via les data-attributes du formulaire
        var match_id = form.data('match-id');
        var tournoi_id = form.data('tournoi-id');
        // Récupérer la valeur sélectionnée pour le terrain
        var terrain_id = $(this).val();

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_assign_terrain',
                terrain_id: terrain_id,
                match_id: match_id,
                tournoi_id: tournoi_id
            },
            success: function (response) {
                if (response.success) {
                    // Affichage d'une notification ou mise à jour visuelle
                    console.log(response.data.message);
                    // Par exemple, vous pouvez ajouter une classe de succès sur le select temporairement
                    $(this).addClass('bg-success');
                } else {
                    alert("Erreur : " + response.data.message);
                }
            },
            error: function () {
                alert("Erreur de communication avec le serveur.");
            }
        });
    });

    // Mise à jour automatique de l'horaire via AJAX quand l'input change
    $(document).on('change', 'input[name="horaire_depart"]', function () {
        var form = $(this).closest('.modifier-horaire-form');
        var match_id = form.data('match-id');
        var nouvel_horaire = $(this).val();
        if (match_id && nouvel_horaire) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ajax_modifier_horaire',
                    match_id: match_id,
                    horaire_depart: nouvel_horaire
                },
                success: function (response) {
                    if (response.success) {
                        console.log("Horaire mis à jour :", response.data.message);
                    } else {
                        alert("Erreur lors de la mise à jour : " + response.data.message);
                    }
                },
                error: function () {
                    alert("Erreur de communication avec le serveur.");
                }
            });
        }
    });
});


