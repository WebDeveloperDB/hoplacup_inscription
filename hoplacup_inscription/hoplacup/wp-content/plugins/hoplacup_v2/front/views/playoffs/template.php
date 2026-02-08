
<div id="tournoi-container" data-tournoi-id="<?= $id_tournoi ?>">
    <div class="container">
        <div class="playoffs-header">
            <h1 class="playoffs-title"><?= PLAYOFF_TOURNOI ?></h1>
        </div>

        <div class="select-wrapper">
            <div class="filter-group">
                <label class="filter-label"><?= PHASE ?></label>
                <div class="poule-center">
                    <select class="poule-select" id="select_phase" name="phase">
                        <option value="all">CHARGE</option>
                    </select>
                    <i class="fas fa-chevron-down select-arrow"></i>
                </div>
            </div>

            <div class="filter-group">
                <label class="filter-label"><?= MATCHS ?></label>
                <div class="poule-center">
                    <select class="poule-select" id="select_poule" name="poule">
                        <option value="all">CHARGE</option>
                    </select>
                    <i class="fas fa-chevron-down select-arrow"></i>
                </div>
            </div>
        </div>

        <!-- Conteneur pour les matchs -->
        <div id="matches-content">
            <div class="loading-placeholder"><?= CHARGE_MATCHS ?></div>
        </div>
        
        <!-- Conteneur pour le classement -->
        <div id="classement-container">
            <div id="classement-content"></div>
        </div>
    </div>
</div>

<!-- Indicateur de chargement -->
<div id="loading-indicator">
    <i class="fas fa-spinner"></i>
    <span><?= CHARGE ?></span>
</div>

<script>
/**
 * Script jQuery pour l'affichage dynamique des matchs et classements
 */
jQuery(document).ready(function($) {
    // Variables globales
    var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php','relative')); ?>;
    var tournoi_id = parseInt($('#tournoi-container').data('tournoi-id'));
    var is_playoff = true; // On utilise toujours les playoffs comme indiqué
    
    // Initialisation
    init();
    
    /**
     * Initialise les composants et charge les données
     */
    function init() {
        // Récupérer les paramètres depuis l'URL
        var urlParams = new URLSearchParams(window.location.search);
        var phase_id = urlParams.get('phase') || 'all';
        var poule_id = urlParams.get('poule') || 'all';
        
        // Charger les phases
        chargerPhases(phase_id, poule_id);
        
        // Initialiser les événements
        initEvents();
        
        // Masquer l'indicateur de chargement une fois la page chargée
        $(document).ready(function() {
            hideLoading();
        });
    }
    
    /**
     * Initialise les gestionnaires d'événements
     */
    function initEvents() {
        // Changement de phase
        $(document).on('change', '#select_phase', function() {
            var phase_id = $(this).val();
            
            // Charger les poules associées à cette phase
            chargerPoules(phase_id, 'all');
            
            // Mettre à jour l'URL
            updateURL('phase', phase_id);
            updateURL('poule', 'all');
        });
        
        // Changement de poule
        $(document).on('change', '#select_poule', function() {
            var poule_id = $(this).val();
            
            // Charger les matchs pour cette poule
            chargerMatchs($('#select_phase').val(), poule_id);
            
            // Mettre à jour l'URL
            updateURL('poule', poule_id);
        });
        
        // Ajouter l'événement de clic pour tous les liens pertinents
        $(document).on('click', 'a[href*="/home-division/"]', function() {
            showLoading();
        });
    }
    
    /**
     * Met à jour l'URL sans recharger la page
     */
    function updateURL(param, value) {
        var url = new URL(window.location.href);
        
        if (value === 'all' || value === '') {
            url.searchParams.delete(param);
        } else {
            url.searchParams.set(param, value);
        }
        
        history.pushState({}, '', url.toString());
    }
    
    /**
     * Charge les phases via AJAX
     */
    function chargerPhases(selected_phase, selected_poule) {
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_phases',
                tournoi_id: tournoi_id,
                is_playoff: true // Toujours true comme demandé
            },
            success: function(response) {
                if (response.success) {
                    // Mettre à jour le sélecteur de phases
                    updatePhaseSelect(response.data.phases, response.data.phase_counts, selected_phase);
                    
                    // Charger les poules associées
                    chargerPoules(selected_phase, selected_poule);
                } else {
                    console.error('Erreur lors du chargement des phases:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error);
                hideLoading();
            }
        });
    }
    
    /**
     * Met à jour le sélecteur de phases
     */
    function updatePhaseSelect(phases, phase_counts, selected_phase) {
        var $select = $('#select_phase');
        $select.empty();
        
        // Option "Toutes les phases"
        $select.append($('<option>', {
            value: 'all',
            text: '<?= TOUTES_PHASES ?>',
            selected: selected_phase === 'all'
        }));
        
        // Options pour chaque phase
        $.each(phases, function(index, phase) {
            var nb_poules = phase_counts[phase.ID] || 0;
            var disabled = nb_poules === 0;
            var text = phase.Nom + (disabled ? ' (aucune poule)' : '');
            
            $select.append($('<option>', {
                value: phase.ID,
                text: text,
                disabled: disabled,
                selected: phase.ID.toString() === selected_phase.toString()
            }));
        });
    }
    
    /**
     * Charge les poules via AJAX
     */
    function chargerPoules(phase_id, selected_poule) {
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_poules',
                tournoi_id: tournoi_id,
                phase_id: phase_id,
                is_playoff: true // Toujours true comme demandé
            },
            success: function(response) {
                if (response.success) {
                    // Mettre à jour le sélecteur de poules
                    updatePouleSelect(response.data.poules, selected_poule);
                    
                    // Charger les matchs
                    chargerMatchs(phase_id, selected_poule);
                } else {
                    console.error('Erreur lors du chargement des poules:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error);
                hideLoading();
            }
        });
    }
    
    /**
     * Met à jour le sélecteur de poules
     */
    function updatePouleSelect(poules, selected_poule) {
        var $select = $('#select_poule');
        $select.empty();
        
        // Option "Tous les matchs"
        $select.append($('<option>', {
            value: 'all',
            text: '<?= TOUS_MATCHS ?>',
            selected: selected_poule === 'all'
        }));
        
        // Options pour chaque poule
        $.each(poules, function(index, poule) {
            $select.append($('<option>', {
                value: poule.ID,
                text: nettoyer_poule_nom_js(poule.Nom),
                selected: poule.ID.toString() === selected_poule.toString()
            }));
        });
        
    }
    
    /**
     * Charge les matchs via AJAX
     */
    function chargerMatchs(phase_id, poule_id) {
        showLoading();
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_matchs',
                tournoi_id: tournoi_id,
                phase_id: phase_id,
                poule_id: poule_id,
                is_playoff: true // Toujours true comme demandé
            },
            success: function(response) {
                if (response.success) {
                    // Afficher les matchs
                    renderMatchs(response.data.matchs, response.data.poule_names);
                } else {
                    console.error('Erreur lors du chargement des matchs:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error);
                hideLoading();
            }
        });
    }
    
    function renderMatchs(matchs, poule_names) {
    var $content = $('#matches-content');
    $content.empty();
    
    if (matchs.length === 0) {
        $content.html('<div class="no-matches"><div class="no-matches-icon"><i class="fas fa-calendar-times"></i></div><div class="no-matches-text"><?= AUCUN_MATCH_TROUVE ?></div></div>');
        return;
    }
    
    // Regrouper les matchs par poule tout en préservant l'ordre initial des matchs
    var matchsByPoule = {};
    var pouleOrder = []; // Pour conserver l'ordre des poules
    
    matchs.forEach(function(match) {
        var pouleId = match.Poules_ID;
        if (!matchsByPoule[pouleId]) {
            matchsByPoule[pouleId] = [];
            pouleOrder.push(pouleId); // Enregistrer l'ordre d'apparition des poules
        }
        matchsByPoule[pouleId].push(match);
    });
    
    // Pour chaque poule, dans l'ordre d'apparition, créer une table de matchs
    pouleOrder.forEach(function(pouleId) {
        var pouleName = poule_names[pouleId] || 'Poule inconnue';
        var poulesMatchs = matchsByPoule[pouleId];
        var pouleNomClean = nettoyer_poule_nom_js(pouleName);
        var phase_nom = poulesMatchs[0].Phase_Nom || 'Phase';
        
        // Créer la table pour cette poule
        var $table = $('<table class="matches-table"></table>');
        
        // En-tête de la poule
        var $thead = $('<thead><tr><th colspan="7" class="match-header"><div class="match-poule-name" style="color: black;font-size: 1.2em;">' + phase_nom + ' – ' + pouleNomClean + '</div></th></tr></thead>');
        
        $table.append($thead);
        
        var $tbody = $('<tbody></tbody>');
        
        var currentDate = null;
        var currentTerrain = null;
        
        // Ajouter chaque match en maintenant l'ordre de tri
        poulesMatchs.forEach(function(match) {
            // Image de logo par défaut
            var defaultLogo = 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
            var logo1 = match.Logo_Club1 || defaultLogo;
            var logo2 = match.Logo_Club2 || defaultLogo;
            
            // Noms des équipes
            var equipe1 = match.Nom_Equipe1;
            var equipe2 = match.Nom_Equipe2;
            
            // Fallback pour les noms d'équipes
            if (!equipe1 && match.poule_origin_nom1) {
                var suffix1 = match.classement_origin1 == 1 ? 'er' : 'ème';
                equipe1 = match.poule_origin_nom1 + ' ' + match.classement_origin1 + suffix1;
            }
            
            if (!equipe2 && match.poule_origin_nom2) {
                var suffix2 = match.classement_origin2 == 1 ? 'er' : 'ème';
                equipe2 = match.poule_origin_nom2 + ' ' + match.classement_origin2 + suffix2;
            }
            
            // Traitement de la date et de l'heure
            var dateHeure = '';
            var terrain = match.Terrain_Nom || '<?= TERRAIN_NON_DEFINI ?>';
            var matchDate = null;
            
            if (match.Horaire_depart) {
                    const CURRENT_LANG = "<?= hoplacup_get_current_lang() ?>";
                    const matchDate = new Date(match.Horaire_depart);

                    // Format selon la langue
                    const langMap = {
                        'fr': 'fr-FR',
                        'en': 'en-US',
                        'de': 'de-DE'
                    };

                    const lang = langMap[CURRENT_LANG] || 'fr-FR'; // fallback FR

                    // Nom du jour dans la langue cible
                    const jour = matchDate.toLocaleDateString(lang, { weekday: 'long' });

                    // Date formatée (toujours format européen jj/mm)
                    const formattedDate = matchDate.toLocaleDateString('fr-FR', {
                        day: '2-digit',
                        month: '2-digit'
                    });

                    // Heure formatée
                    const formattedTime = matchDate.toLocaleTimeString('fr-FR', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    dateHeure = jour.charAt(0).toUpperCase() + jour.slice(1) + ' ' + formattedDate + ' – ' + formattedTime;
                } else {
                    dateHeure = '<?= DATE_NON_DEFINIE ?>';
                }

            // Vérifier si la date ou le terrain a changé pour ajouter un en-tête
            var dateChanged = !currentDate ||
                !matchDate ||
                !isSameDay(currentDate, matchDate);

            var terrainChanged = terrain !== currentTerrain;

            if (dateChanged || terrainChanged) {
                // Ligne pour la date et le lieu
                $tbody.append('<tr><td colspan="7" class="match-header"><div class="match-details"><span style="color: black;font-weight:bold;">' + dateHeure + '</span> • <span class="match-venue">' + terrain + '</span></div></td></tr>');
                
                currentDate = matchDate;
                currentTerrain = terrain;
            }
            
            // Ligne pour les équipes et les scores
            var $matchRow = $('<tr class="equipe-info"></tr>');
            
            // Logo équipe 1
            $matchRow.append('<td class="logoEquipe"><img src="' + logo1 + '" alt="Logo ' + equipe1 + '"></td>');
            
            // Nom équipe 1
            var nomEquipe1Html = '';
            if (match.Id_eq1) {
                nomEquipe1Html = '<a href="/home-division/equipes/?id_tournoi='+tournoi_id+'&id_equipe='+match.Id_eq1+'" onclick="showLoading()">' + equipe1 + '</a>';
            } else {
                nomEquipe1Html = equipe1;
            }
            $matchRow.append('<td class="nomEquipe">' + nomEquipe1Html + '</td>');
            
            // Score équipe 1
            $matchRow.append('<td class="scoreEquipe">' + (match.Score_e1 !== null ? match.Score_e1 : '') + '</td>');
            
            // Séparateur
            $matchRow.append('<td class="separateur1">-</td>');
            
            // Score équipe 2
            $matchRow.append('<td class="scoreEquipe">' + (match.Score_e2 !== null ? match.Score_e2 : '') + '</td>');
            
            // Nom équipe 2
            var nomEquipe2Html = '';
            if (match.Id_eq2) {
                nomEquipe2Html = '<a href="/home-division/equipes/?id_tournoi='+tournoi_id+'&id_equipe='+match.Id_eq2+'" onclick="showLoading()">' + equipe2 + '</a>';
            } else {
                nomEquipe2Html = equipe2;
            }
            $matchRow.append('<td class="nomEquipe">' + nomEquipe2Html + '</td>');
            
            // Logo équipe 2
            $matchRow.append('<td class="logoEquipe"><img src="' + logo2 + '" alt="Logo ' + equipe2 + '"></td>');
            
            $tbody.append($matchRow);
        });
        
        $table.append($tbody);
        $content.append($table);
    });
    
    // Ajouter un séparateur de section
    $content.append('<div class="section-spacer"></div>');
}

/**
 * Fonction utilitaire pour vérifier si deux dates sont le même jour
 */
function isSameDay(date1, date2) {
    if (!date1 || !date2) return false;
    
    return date1.getFullYear() === date2.getFullYear() &&
           date1.getMonth() === date2.getMonth() &&
           date1.getDate() === date2.getDate();
}
    
    /**
     * Charge le classement d'une poule via AJAX
     */
    function chargerClassement(poule_id) {
        showLoading();
        
        if (poule_id === 'all') {
            // Vider le conteneur de classement si "Tous les matchs" est sélectionné
            $('#classement-content').empty();
            hideLoading();
            return;
        }
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_classement_by_poule',
                poule_id: poule_id
            },
            success: function(response) {
                if (response.success) {
                    // Afficher le classement
                    renderClassement(response.data.classement);
                } else {
                    console.error('Erreur lors du chargement du classement:', response.data);
                    $('#classement-content').html('<div class="no-data">Erreur lors du chargement du classement.</div>');
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('Erreur AJAX:', error);
                $('#classement-content').html('<div class="no-data">Erreur de connexion lors du chargement du classement.</div>');
                hideLoading();
            }
        });
    }
    
    /**
     * Affiche le classement dans le DOM
     */
    function renderClassement(classement) {
        var $content = $('#classement-content');
        $content.empty();
        
        if (classement.length === 0) {
            $content.html('<div class="no-data">Aucune équipe trouvée dans cette poule.</div>');
            return;
        }
        
        // Titre du classement
        $content.append('<h3>Classement</h3>');
        
        // Créer la table pour le classement
        var $table = $('<table class="classement-table"></table>');
        var $thead = $('<thead><tr>' +
                      '<th class="position">#</th>' +
                      '<th class="logo"></th>' +
                      '<th class="equipe">Équipe</th>' +
                      '<th class="stat">MJ</th>' +
                      '<th class="stat">BP</th>' +
                      '<th class="stat">BC</th>' +
                      '<th class="stat">Diff</th>' +
                      '<th class="stat">Pts</th>' +
                      '</tr></thead>');
        var $tbody = $('<tbody></tbody>');
        
        $table.append($thead);
        $table.append($tbody);
        
        // Trier par points puis par goal average
        classement.sort(function(a, b) {
            if (a.points !== b.points) {
                return b.points - a.points;
            }
            return b.goal_average - a.goal_average;
        });
        
        // Ajouter chaque équipe au classement
        classement.forEach(function(equipe, index) {
            // Image de logo par défaut
            var defaultLogo = 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
            var logo = equipe.Logo_Club || defaultLogo;
            
            var $row = $('<tr></tr>');
            $row.append('<td class="position">' + equipe.Classement + '</td>');
            $row.append('<td class="logo"><img src="' + logo + '" alt="Logo ' + equipe.Nom_Equipe + '" class="mini-logo"></td>');
            $row.append('<td class="equipe">' + equipe.Nom_Equipe + '</td>');
            $row.append('<td class="stat">' + equipe.matchs_joues + '</td>');
            $row.append('<td class="stat">' + equipe.buts_marques + '</td>');
            $row.append('<td class="stat">' + equipe.buts_encaisses + '</td>');
            $row.append('<td class="stat">' + equipe.goal_average + '</td>');
            $row.append('<td class="stat points">' + equipe.points + '</td>');
            
            $tbody.append($row);
        });
        
        $content.append($table);
    }
    
    /**
     * Nettoie le nom d'une poule (version JavaScript)
     */
    function nettoyer_poule_nom_js(poule_nom) {
        var match = poule_nom.match(/^(.*?)\s*\(.*?\)$/);
        if (match && match[1].trim() !== '') {
            return match[1].trim();
        }
        return poule_nom;
    }
    
    /**
     * Affiche l'indicateur de chargement
     */
    function showLoading() {
        $('#loading-indicator').css('display', 'flex');
    }
    
    /**
     * Cache l'indicateur de chargement
     */
    function hideLoading() {
        $('#loading-indicator').css('display', 'none');
    }
});
</script>