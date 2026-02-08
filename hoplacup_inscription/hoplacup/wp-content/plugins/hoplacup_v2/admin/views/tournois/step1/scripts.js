
jQuery(document).ready(function ($) {
    // Variables globales
    let currentPage = 1;
    let totalPages = 1;
    let tournoiId;
    let equipesParticipantes = {};

    // Configuration SweetAlert2 pour les notifications toast
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    // Initialisation
    init();

    function init() {
        // Récupérer l'ID du tournoi depuis l'URL ou une variable globale
        tournoiId = getTournamentId();
        
        if (!tournoiId) {
            console.error('ID du tournoi non trouvé');
            return;
        }

        // Initialiser les composants
        initializeComponents();
        loadInitialData();
        bindEvents();
    }

    function getTournamentId() {
        // Essayer de récupérer l'ID depuis l'URL
        const urlParams = new URLSearchParams(window.location.search);
        let id = urlParams.get('tournoi_id') || urlParams.get('id');
        
        // Si pas dans l'URL, essayer depuis une variable globale
        if (!id && typeof tournament_id !== 'undefined') {
            id = tournament_id;
        }
        
        return id ? parseInt(id) : null;
    }

    function initializeComponents() {
        // Initialiser Select2
        $('#terrain_id').select2({
            placeholder: 'Rechercher un terrain',
            allowClear: true
        });

        $('#club_filter, #division_filter, #pays_filter, #ville_filter').select2();
        
    }

    function loadInitialData() {
        // Initialiser les données du tournoi
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'init_tournament_data',
                tournoi_id: tournoiId
            },
            success: function (response) {
                if (response.success) {
                    loadTournamentData();
                    loadEquipesParticipantes();
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur initialisation:', error);
            }
        });
    }

    function loadTournamentData() {
        // Charger les données initiales du tournoi
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'get_tournament_initial_data',
                tournoi_id: tournoiId
            },
            success: function (response) {
                if (response.success) {
                    populateTournamentData(response.data);
                    loadFilterOptions();
                    loadTeams();
                    loadTerrains();
                    loadTournamentTerrains();
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement données:', error);
            }
        });
    }

    function populateTournamentData(data) {
        const tournoi = data.tournoi;
        const points = data.points;
        const phaseNom = data.phase_nom;
        const dureeMatch = data.duree_match;

        // Nom du tournoi
        $('#tournament-name').text(tournoi.Nom || 'Tournoi');

        // Dates
        if (tournoi.Date_debut) {
            $('#start-date').val(formatDateForInput(tournoi.Date_debut));
        }
        if (tournoi.Date_fin) {
            $('#end-date').val(formatDateForInput(tournoi.Date_fin));
        }

        // Points
        $('#points_win').val(points.Points_Victoire);
        $('#points_draw').val(points.Points_Égalité);
        $('#points_loss').val(points.Points_Défaite);

        // Phase
        $('#phase-name').text(phaseNom);

        // Durée des matchs
        $('#duree-match-affiche').text(dureeMatch + ' minutes');
        $('#duree_match').val(dureeMatch);

        // Fair-play
        if (tournoi.isFairplay) {
            $('input[name="isFairplay"][value="' + tournoi.isFairplay + '"]').prop('checked', true);
        }
    }

    function formatDateForInput(dateStr) {
        const date = new Date(dateStr);
        return date.toISOString().slice(0, 16);
    }

    function loadFilterOptions() {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'get_filter_options'
            },
            success: function (response) {
                if (response.success) {
                    populateFilters(response.data);
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement filtres:', error);
            }
        });
    }

    function populateFilters(data) {
        // Clubs
        const clubSelect = $('#club_filter');
        clubSelect.empty().append('<option value="">Par défaut</option>');
        data.clubs.forEach(club => {
            clubSelect.append(`<option value="${club.id}">${club.Nom}</option>`);
        });

        // Divisions
        const divisionSelect = $('#division_filter');
        divisionSelect.empty().append('<option value="">Par défaut</option>');
        data.divisions.forEach(division => {
            divisionSelect.append(`<option value="${division.id}">${division.Division}</option>`);
        });

        // Pays
        const paysSelect = $('#pays_filter');
        paysSelect.empty().append('<option value="">Par défaut</option>');
        data.countries.forEach(country => {
            if (country) {
                paysSelect.append(`<option value="${country}">${country}</option>`);
            }
        });

        // Villes
        const villeSelect = $('#ville_filter');
        villeSelect.empty().append('<option value="">Par défaut</option>');
        data.cities.forEach(city => {
            if (city) {
                villeSelect.append(`<option value="${city}">${city}</option>`);
            }
        });
    }

    function loadTeams(page = 1) {
        const filters = {
            action: 'get_teams_data',
            tournoi_id: tournoiId,
            current_page: page,
            club_filter: $('#club_filter').val() || '',
            division_filter: $('#division_filter').val() || '',
            pays_filter: $('#pays_filter').val() || '',
            ville_filter: $('#ville_filter').val() || ''
        };

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: filters,
            success: function (response) {
                if (response.success) {
                    displayTeams(response.data);;
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement équipes:', error);
            },
        });
    }

    function displayTeams(data) {
        const container = $('#teams-container');
        currentPage = data.current_page;
        totalPages = data.total_pages;

        if (data.teams.length === 0) {
            container.html('<p>Aucune équipe disponible</p>');
            updatePagination();
            return;
        }

        let html = '';
        data.teams.forEach(team => {
            html += `
                <div class="equipe" data-id="${team.id}">
                    <h4>${team.NomEquipe}</h4>
                    <p><strong>Club:</strong> ${team.NomClub}</p>
                    <p><strong>Division:</strong> ${team.NomDivision || 'Non définie'}</p>
                </div>
            `;
        });

        container.html(html).data('tournoi', tournoiId);
        updatePagination();
        initDragAndDrop();
    }

    function updatePagination() {
        const container = $('#pagination-container');
        let html = '';

        if (totalPages > 1) {
            // Bouton précédent
            if (currentPage > 1) {
                html += `<button class="pagination-btn" data-page="${currentPage - 1}">Précédent</button>`;
            }

            // Numéros de pages
            for (let i = 1; i <= totalPages; i++) {
                const active = i === currentPage ? 'active' : '';
                html += `<button class="pagination-btn ${active}" data-page="${i}">${i}</button>`;
            }

            // Bouton suivant
            if (currentPage < totalPages) {
                html += `<button class="pagination-btn" data-page="${currentPage + 1}">Suivant</button>`;
            }
        }

        container.html(html);
    }

    function loadTerrains() {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'get_terrains'
            },
            success: function (response) {
                if (response.success) {
                    populateTerrainSelect(response.data);
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement terrains:', error);
            }
        });
    }

    function populateTerrainSelect(terrains) {
        const select = $('#terrain_id');
        select.empty().append('<option value="" disabled selected>Choisissez un terrain</option>');
        
        terrains.forEach(terrain => {
            select.append(`<option value="${terrain.ID}">${terrain.Nom}</option>`);
        });
    }

    function loadTournamentTerrains() {
        showContainerLoader('#terrains-list');
        
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'get_tournament_terrains',
                tournoi_id: tournoiId
            },
            success: function (response) {
                if (response.success) {
                    displayTournamentTerrains(response.data);
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement terrains tournoi:', error);
            },
            complete: function () {
                hideContainerLoader('#terrains-list');
            }
        });
    }

    function displayTournamentTerrains(terrains) {
        const container = $('#terrains-list');
        
        if (terrains.length === 0) {
            container.html('<p>Aucun terrain associé au tournoi</p>');
            return;
        }

        let html = '';
        terrains.forEach(terrain => {
            html += `
                <div class="terrain-item">
                    <h4>${terrain.Nom}</h4>
                    <button class="button button-danger terrain-btn" data-terrain-id="${terrain.ID}">
                        Retirer <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            `;
        });

        container.html(html);
    }
    // Modifier la fonction loadInitialData
    function loadInitialData() {
        // Initialiser les données du tournoi
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'init_tournament_data',
                tournoi_id: tournoiId
            },
            success: function (response) {
                if (response.success) {
                    loadTournamentData();
                    loadEquipesParticipantes(); // Ajouter cette ligne
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur initialisation:', error);
            }
        });
    }

    // Fonction pour charger les équipes participantes
    function loadEquipesParticipantes() {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'get_equipes_participantes',
                tournoi_id: tournoiId
            },
            success: function (response) {
                if (response.success) {
                    equipesParticipantes = response.data;
                    displayEquipesParticipantes(response.data);
                }
            },
            error: function (xhr, status, error) {
                console.error('Erreur chargement équipes participantes:', error);
            },
        });
    }

    // Fonction pour afficher les équipes participantes
    function displayEquipesParticipantes(equipes) {
        const container = $('#equipes-participantes-container');
        container.empty(); // Vider le conteneur avant d'ajouter les équipes
        if (equipes.length === 0) {
            container.html('<p>Aucune équipe inscrite au tournoi</p>');
            return;
        }
        let html = '';
        equipes.forEach(equipe => {
            html += `
                <div class="equipe" data-id="${equipe.equipe_id}">
                    <h4>${equipe.NomEquipe}</h4>
                    <p><strong>Club:</strong> ${equipe.NomClub}</p>
                    <p><strong>Division:</strong> ${equipe.NomDivision || 'Non définie'}</p>
                </div>
            `;
        });
        container.html(html);
        initDragAndDrop(); // Initialiser le drag and drop après l'affichage
    }


    // Fonction pour afficher les équipes disponibles
    function displayEquipesDisponibles(equipes) {
        const container = $('#teams-container');
        container.empty(); // Vider le conteneur avant d'ajouter les équipes
        if (equipes.length === 0) {
            container.html('<p>Aucune équipe disponible</p>');
            return;
        }
        let html = '';
        equipes.forEach(equipe => {
            html += `
                <div class="equipe" data-id="${equipe.equipe_id}">
                    <h4>${equipe.NomEquipe}</h4>
                    <p><strong>Club:</strong> ${equipe.NomClub}</p>
                    <p><strong>Division:</strong> ${equipe.NomDivision || 'Non définie'}</p>
                </div>
            `;
        });
        container.html(html);
        initDragAndDrop(); // Initialiser le drag and drop après l'affichage
    }

    // Fonction pour ajouter une équipe participante
    function ajouterEquipeParticipante(equipeId) {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'add_equipe_participante',
                tournoi_id: tournoiId,
                equipe_id: equipeId
            },
            success: function (response) {
                if (response.success) {
                    loadEquipesParticipantes(); // Recharger les équipes inscrites
                    loadTeams(); // Recharger les équipes disponibles
                    showNotification('Équipe ajoutée au tournoi avec succès', 'success');
                } else {
                    showNotification(response.data || 'Erreur lors de l\'ajout', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de l\'ajout', 'error');
            }
        });
    }

    // Fonction pour retirer une équipe participante
    function retirerEquipeParticipante(equipeId) {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'remove_equipe_participante',
                tournoi_id: tournoiId,
                equipe_id: equipeId
            },
            success: function (response) {
                if (response.success) {
                    loadEquipesParticipantes(); // Recharger les équipes inscrites
                    loadTeams(); // Recharger les équipes disponibles
                    showNotification('Équipe retirée du tournoi', 'success');
                } else {
                    showNotification('Erreur lors du retrait', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors du retrait', 'error');
            }
        });
    }

    // Fonction unifiée pour initialiser le drag and drop
    function initDragAndDrop() {
        $(".equipe").draggable({
            revert: "invalid", // Revenir si le drop est invalide
            helper: "clone",   // Utiliser un clone pour le déplacement
            cursor: "move",
            start: function(event, ui) {
                ui.helper.css("z-index", 1000); // Mettre en avant l'élément draggable
            }
        });

        $("#equipes-participantes-container").droppable({
            accept: ".equipe",
            drop: function(event, ui) {
                var equipeId = ui.draggable.data('id');
                var clonedElement = ui.draggable.clone();
                clonedElement.appendTo("#equipes-participantes-container").css({ top: 0, left: 0 });
                ui.draggable.remove(); // Supprimer l'original
                ajouterEquipeParticipante(equipeId);
            }
        });

        $("#teams-container").droppable({
            accept: ".equipe",
            drop: function(event, ui) {
                var equipeId = ui.draggable.data('id');
                ui.draggable.appendTo("#teams-container").css({ top: 0, left: 0 });
                retirerEquipeParticipante(equipeId);
            }
        });
    }



    function returnToTeamList($item, $teamlist) {
        var $dropzone = $item.closest('.drop-zone');
        $item.appendTo($teamlist).css({
            top: 0,
            left: 0,
            position: 'relative'
        }).draggable({ // Réinitialise le drag-and-drop
            revert: "invalid",
            zIndex: 100
        });
        if ($dropzone.children('.equipe').length === 0) {
            $dropzone.append('<p>Glissez une équipe ici</p>');
        }
    }


    function bindEvents() {
        // Événements existants...
        $('#date-form').on('submit', saveDates);
        $('#points-form').on('submit', savePoints);
        $('#fairplay-form').on('change', 'input[name="isFairplay"]', saveFairplay);
        $('#terrain-form').on('submit', addTerrain);
        $('#open-duration-modal').on('click', openDurationModal);
        $('#edit-phase-button').on('click', openPhaseModal);

        $('#club_filter, #division_filter, #pays_filter, #ville_filter').on('change', function () {
            currentPage = 1;
            loadTeams(1);
        });

        $(document).on('click', '.pagination-btn', function () {
            const page = parseInt($(this).data('page'));
            if (page !== currentPage) {
                loadTeams(page);
            }
        });

        $(document).on('click', '.terrain-btn', function (e) {
            e.preventDefault();
            const terrainId = $(this).data('terrain-id');
            confirmRemoveTerrain(terrainId);
        });

        $(document).on('click', '.delete-btn', function (e) {
            e.preventDefault();
            const deleteUrl = $(this).data('href');
            confirmDelete(deleteUrl);
        });

    }

    // Nouvelle fonction de confirmation pour retirer une équipe participante
    function confirmRemoveEquipeParticipante(equipeId) {
        Swal.fire({
            title: 'Êtes-vous sûr ?',
            text: "Cette action retirera l'équipe du tournoi !",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, retirer l\'équipe !',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                retirerEquipeParticipante(equipeId);
            }
        });
    }


    // Modale SweetAlert2 pour la durée des matchs
    function openDurationModal() {
        const currentDuration = $('#duree_match').val() || 90;
        
        Swal.fire({
            title: 'Modifier la durée des matchs',
            html: `
                <div style="text-align: left;">
                    <label for="swal-duration-input" style="display: block; margin-bottom: 8px; font-weight: bold;">
                        Durée (en minutes) :
                    </label>
                    <input type="number" 
                        id="swal-duration-input" 
                        class="swal2-input" 
                        value="${currentDuration}" 
                        min="1" 
                        max="200"
                        style="margin: 0; width: 100%;">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Sauvegarder',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const duration = parseInt(document.getElementById('swal-duration-input').value);
                if (!duration || duration <= 0) {
                    Swal.showValidationMessage('Veuillez entrer une durée valide');
                    return false;
                }
                return duration;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                saveDuration(result.value);
            }
        });
    }

    // Modale SweetAlert2 pour modifier le nom de la phase
    function openPhaseModal() {
        const currentName = $('#phase-name').text().trim();
        
        Swal.fire({
            title: 'Modifier le nom de la phase',
            html: `
                <div style="text-align: left;">
                    <label for="swal-phase-input" style="display: block; margin-bottom: 8px; font-weight: bold;">
                        Nom de la phase :
                    </label>
                    <input type="text" 
                        id="swal-phase-input" 
                        class="swal2-input" 
                        value="${currentName}"
                        placeholder="Entrez le nom de la phase"
                        style="margin: 0; width: 100%;">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Sauvegarder',
            cancelButtonText: 'Annuler',
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#6c757d',
            preConfirm: () => {
                const phaseName = document.getElementById('swal-phase-input').value.trim();
                if (!phaseName) {
                    Swal.showValidationMessage('Veuillez entrer un nom de phase');
                    return false;
                }
                return phaseName;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                savePhase(result.value);
            }
        });
    }

    function saveDates(e) {
        e.preventDefault();
        
        const startDate = $('#start-date').val();
        const endDate = $('#end-date').val();

        if (!startDate || !endDate) {
            showNotification('Veuillez remplir toutes les dates', 'error');
            return;
        }

        if (new Date(startDate) >= new Date(endDate)) {
            showNotification('La date de début doit être antérieure à la date de fin', 'error');
            return;
        }

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'save_tournament_dates',
                tournoi_id: tournoiId,
                start_date: startDate,
                end_date: endDate
            },
            success: function (response) {
                if (response.success) {
                    showNotification('Dates sauvegardées avec succès', 'success');
                } else {
                    showNotification('Erreur lors de la sauvegarde', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de la sauvegarde', 'error');
            }
        });
    }

    function savePoints(e) {
        e.preventDefault();
        
        const pointsWin = parseInt($('#points_win').val());
        const pointsDraw = parseInt($('#points_draw').val());
        const pointsLoss = parseInt($('#points_loss').val());

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'save_points',
                tournoi_id: tournoiId,
                points_win: pointsWin,
                points_draw: pointsDraw,
                points_loss: pointsLoss
            },
            success: function (response) {
                if (response.success) {
                    showNotification('Points sauvegardés avec succès', 'success');
                } else {
                    showNotification('Erreur lors de la sauvegarde', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de la sauvegarde', 'error');
            }
        });
    }

    function saveDuration(duration) {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'save_match_duration',
                tournoi_id: tournoiId,
                duree_match: duration
            },
            success: function (response) {
                if (response.success) {
                    $('#duree-match-affiche').text(duration + ' minutes');
                    $('#duree_match').val(duration);
                    showNotification('Durée mise à jour avec succès', 'success');
                } else {
                    showNotification('Erreur lors de la mise à jour', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de la mise à jour', 'error');
            }
        });
    }

    function saveFairplay() {
        const isFairplay = $('input[name="isFairplay"]:checked').val();

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'save_fairplay',
                tournoi_id: tournoiId,
                is_fairplay: isFairplay
            },
            success: function (response) {
                if (response.success) {
                    showNotification('Option Fair-Play mise à jour', 'success');
                } else {
                    showNotification('Erreur lors de la mise à jour', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de la mise à jour', 'error');
            }
        });
    }

    function addTerrain(e) {
        e.preventDefault();
        
        const terrainId = $('#terrain_id').val();

        if (!terrainId) {
            showNotification('Veuillez sélectionner un terrain', 'error');
            return;
        }

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'add_terrain_tournoi',
                tournoi_id: tournoiId,
                terrain_id: terrainId
            },
            success: function (response) {
                if (response.success) {
                    $('#terrain_id').val('').trigger('change');
                    loadTournamentTerrains();
                    showNotification('Terrain associé avec succès', 'success');
                } else {
                    showNotification(response.data || 'Erreur lors de l\'association', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors de l\'association', 'error');
            }
        });
    }

    function savePhase(phaseName) {
        // Ici vous devriez avoir une fonction AJAX pour sauvegarder le nom de la phase
        // Pour l'instant, on met juste à jour l'affichage
        $('#phase-name').text(phaseName);
        showNotification('Nom de la phase mis à jour', 'success');
    }

    function confirmRemoveTerrain(terrainId) {
        Swal.fire({
            title: 'Êtes-vous sûr ?',
            text: "Cette action retirera le terrain de ce tournoi !",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, retirer le terrain !',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                removeTerrain(terrainId);
            }
        });
    }

    function removeTerrain(terrainId) {
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'remove_terrain',
                tournoi_id: tournoiId,
                terrain_id: terrainId
            },
            success: function (response) {
                if (response.success) {
                    loadTournamentTerrains();
                    showNotification('Terrain retiré avec succès', 'success');
                } else {
                    showNotification('Erreur lors du retrait', 'error');
                }
            },
            error: function (xhr, status, error) {
                showNotification('Erreur lors du retrait', 'error');
            }
        });
    }

    function confirmDelete(deleteUrl) {
        Swal.fire({
            title: 'Êtes-vous sûr ?',
            text: "Cette action est irréversible !",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Oui, supprimer !',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = deleteUrl;
            }
        });
    }


    function showContainerLoader(containerSelector) {
        const container = $(containerSelector);
        if (!container.find('.container-loader').length) {
            container.append('<div class="container-loader" style="text-align: center; padding: 20px;"><i class="fa fa-spinner fa-spin"></i> Chargement...</div>');
        }
    }

    function hideContainerLoader(containerSelector) {
        $(containerSelector).find('.container-loader').remove();
    }

    function showNotification(message, type = 'info') {
        const icon = type === 'success' ? 'success' : type === 'error' ? 'error' : 'info';
        
        Toast.fire({
            icon: icon,
            title: message
        });
    }



    $('#toggleDisplayMode').on('change', function(){
        // Nouveau mode en base = 'general' si checked, sinon 'cup'
        const newMode = this.checked ? 'general' : 'cup';

        // Persiste en base
        $.post( ajaxurl, {
            action: 'ajax_change_mode_classement_tournoi',
            tournoi_id: tournoiId,
            display_mode: newMode
        })
        .done(resp => {
            if (resp.success) {
                // Met à jour JS et label
                currentMode = newMode;
                $('#mode-label').text( currentMode === 'general' ? 'Mode général' : 'Mode cup' );
            } else {
                console.error('Échec mise à jour mode :', resp.data);
            }
        })
        .fail(() => {
            console.error('Erreur AJAX lors de la mise à jour du mode');
            alert('Une erreur est survenue. Veuillez réessayer.');
        })
        .done(resp => {
            if (resp.success) {
                currentMode = newMode;
                $('#mode-label').text(currentMode === 'general' ? 'Mode général' : 'Mode cup');
            } else {
                alert('Échec de la mise à jour : ' + (resp.data || 'Erreur inconnue'));
            }
        });
    });

        $(document).on('click', '.edit-tournoi', function(e) {
        e.preventDefault();
        var icon     = $(this);
        var tournoiId = icon.data('tournoi-id');
        // Récupérer le nom actuel depuis le DOM
        var currentName = $('.nom-tournoi').text().trim();

        // Ouvrir la modal SweetAlert2
        Swal.fire({
            title: 'Modifier le nom du tournoi',
            input: 'text',
            inputLabel: 'Nouveau nom',
            inputValue: currentName,
            showCancelButton: true,
            confirmButtonText: 'Enregistrer',
            cancelButtonText: 'Annuler',
            inputValidator: (value) => {
                if (!value || value.trim().length === 0) {
                    return 'Le nom ne peut pas être vide.'; 
                }
                if (value.trim().length > 100) {
                    return 'Le nom est trop long (max 100 caractères).';
                }
                return null;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                var newName = result.value.trim();
                // Désactiver l’icône pendant la requête
                icon.prop('disabled', true).css('opacity', 0.6);

                // Envoi AJAX
                $.ajax({
                    url: ajaxurl,
                    method: 'POST',
                    data: {
                        action: 'ajax_update_tournoi_name',
                        tournoi_id: tournoiId,
                        nouveau_nom: newName
                    },
                    success: function(response) {
                        icon.prop('disabled', false).css('opacity', 1);
                        if (response.success) {
                            // Mettre à jour à l’écran
                            $('.nom-tournoi').text(newName);
                            showNotification('Nom du tournoi mis à jour.', 'success');
                        } else {
                            var msg = response.data && response.data.message 
                                        ? response.data.message 
                                        : 'Erreur inconnue côté serveur.';
                            showNotification(msg, 'error');
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        icon.prop('disabled', false).css('opacity', 1);
                        console.error('AJAX Error:', textStatus, errorThrown);
                        showNotification('Erreur de connexion lors de la mise à jour.', 'error');
                    }
                });
            }
        });
    });

            $('.step-item a').on('click', function(e) {
        var urlCible   = $(this).attr('href');
        var configstep = parseInt(getParameterByName('configstep', urlCible), 10) || 0;
        // Pour la génération des matchs, on utilisera toujours phaseId = 0 (toutes les phases)
        var phaseId    = 0;

        // Si on est à l'étape 2 (configstep == 2), on ne fait que la vérification de la date
        if (configstep === 2) {
            e.preventDefault();
            // Vérifier que les dates du tournoi sont bien définies
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_DateTournoi',
                    tournoi_id: tournoiId
                },
                success: function(responseDate) {
                    if (responseDate.success) {
                        // Les dates sont définies → on navigue vers l'étape 2
                        window.location.href = urlCible;
                    } else {
                        // Dates non définies : on affiche une erreur
                        Swal.fire({
                            icon: 'error',
                            title: 'Dates non définies',
                            text: 'Veuillez définir les dates du tournoi avant de continuer.',
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Une erreur est survenue lors de la vérification des dates.',
                    });
                }
            });
            return;
        }

        // Si on est à partir de l'étape 3 (configstep > 2), on fait vérif date puis génération/check matchs
        if (configstep > 2) {
            e.preventDefault();

            // 1) Vérifier que les dates du tournoi sont bien définies
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_DateTournoi',
                    tournoi_id: tournoiId
                },
                success: function(responseDate) {
                    if (responseDate.success) {
                        // Les dates sont définies → on passe à la vérification des matchs
                        checkMatchesPuisAction(urlCible, phaseId);
                    } else {
                        // Dates non définies : on affiche une erreur
                        Swal.fire({
                            icon: 'error',
                            title: 'Dates non définies',
                            text: 'Veuillez définir les dates du tournoi avant de continuer.',
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Une erreur est survenue lors de la vérification des dates.',
                    });
                }
            });
            return;
        }

        // Si configstep <= 1, navigation normale
    });

    /**
     * Fonction pour appeler ajax_check_matches et gérer la suite (rediriger ou créer les matchs).
     *
     * @param {string} urlCible  – L’URL vers laquelle on veut finalement rediriger.
     * @param {number} phaseId   – 0 pour générer sur toutes les phases.
     */
    function checkMatchesPuisAction(urlCible, phaseId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_check_matches',
                tournoi_id: tournoiId,
                phase_id: phaseId // =0 → compte tous les matchs du tournoi
            },
            success: function(responseMatch) {
                if (responseMatch.success) {
                    var count = parseInt(responseMatch.data.matchesCount, 10);
                    if (count > 0) {
                        // Il y a déjà des matchs → on redirige immédiatement
                        window.location.href = urlCible;
                    } else {
                        // Aucun match → on affiche la modal simplifiée
                        Swal.fire({
                            icon: 'warning',
                            title: 'Aucun match trouvé',
                            html: ''
                            + 'Aucun match n’a encore été créé pour le tournoi.<br>'
                            + 'Vous devez d’abord configurer le tournoi avant de créer les matchs.<br>'
                            + '<strong>Cette action est irréversible.</strong><br>'
                            + 'Voulez-vous créer les matchs&nbsp;?',
                            showCancelButton: true,
                            confirmButtonText: 'Oui, créer les matchs',
                            cancelButtonText: 'Annuler'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // L’utilisateur a confirmé → on appelle l’AJAX de génération
                                createMatchesPuisRedirige(urlCible, phaseId);
                            }
                            // Sinon on ne fait rien (on reste sur la page)
                        });
                    }
                } else {
                    // Erreur côté serveur : on affiche une alerte
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: responseMatch.data.message || 'Impossible de vérifier les matchs.',
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Une erreur est survenue lors de la vérification des matchs.',
                });
            }
        });
    }

    /**
     * Fonction pour appeler ajax_generate_phase_matches (sur toutes les phases),
     * puis rediriger sur urlCible quand c’est réussi.
     *
     * @param {string} urlCible  – L’URL de redirection finale.
     * @param {number} phaseId   – 0 pour générer sur toutes les phases.
     */
    function createMatchesPuisRedirige(urlCible, phaseId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_generate_phase_matches',
                tournoi_id: tournoiId,
                phase_id: phaseId
            },
            success: function(responseGen) {
                if (responseGen.success) {
                    // Les matchs ont été créés → on affiche un succès puis on redirige
                    Swal.fire({
                        icon: 'success',
                        title: 'Matchs créés',
                        html: responseGen.data.message.replace(/\n/g, '<br>'),
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = urlCible;
                    });
                } else {
                    // Erreur lors de la génération
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: responseGen.data.message || 'Impossible de créer les matchs.',
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Une erreur est survenue lors de la création des matchs.',
                });
            }
        });
    }
});

// Fonction utilitaire pour extraire un paramètre de l’URL (déjà présente chez vous)
function getParameterByName(name, url) {
    if (!url) url = window.location.href;
    name = name.replace(/[\[\]]/g, '\\$&');
    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}

