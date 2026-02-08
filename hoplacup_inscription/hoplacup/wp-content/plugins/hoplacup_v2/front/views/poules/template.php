<?php 
function nettoyer_poule_nom($poule_nom) {
    if (preg_match('/^(.*?)\s*\(.*?\)$/', $poule_nom, $matches)) {
        // S'il y a un texte avant la parenthèse, on garde uniquement ce texte
        $texte_avant_parenthese = trim($matches[1]);
        if ($texte_avant_parenthese !== '') {
            return $texte_avant_parenthese;
        }
    }
    // Si pas de texte avant ou pas de parenthèse, on retourne tel quel
    return $poule_nom;
}
?>

<div id="tournoi-container" data-tournoi-id="<?= $tournoi_id ?>">
    <div class="container">
        <div class="playoffs-header">
            <h1 class="playoffs-title"><?= POULE_TOURNOI ?></h1>
        </div>

        <div class="select-wrapper">
            <div class="filter-group">
                <label class="filter-label"><?= PHASE ?></label>
                <div class="poule-center">
                    <select class="poule-select" id="select_phase" name="phase">
                        <option value="all"><?= CHARGE ?></option>
                    </select>
                    <i class="fas fa-chevron-down select-arrow"></i>
                </div>
            </div>

            <div class="filter-group">
                <label class="filter-label"><?= POULE ?></label>
                <div class="poule-center">
                    <select class="poule-select" id="select_poule" name="poule">
                        <option value="all"><?= CHARGE ?></option>
                    </select>
                    <i class="fas fa-chevron-down select-arrow"></i>
                </div>
            </div>
        </div>

        <!-- Conteneur pour le classement -->
        <div id="classement-container">
            <div id="classement-content"></div>
        </div>
        
        <!-- Conteneur pour les matchs -->
        <div id="matches-content">
            <div class="loading-placeholder"><?= CHARGE_MATCHS ?></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // URL AJAX de WordPress
    var ajaxurl    = <?php echo wp_json_encode(admin_url('admin-ajax.php','relative')); ?>;
    // ID du tournoi depuis l'attribut data
    var tournoi_id = parseInt($('#tournoi-container').data('tournoi-id'));
    // On récupère les poules (non-playoff)
    var is_playoff = false;

    // Initialisation
    init();

    function init() {
        var urlParams  = new URLSearchParams(window.location.search);
        var phase_id   = urlParams.get('phase') || 'all';
        var poule_id   = urlParams.get('poule') || 'all';

        chargerPhases(phase_id, poule_id);
        initEvents();
    }

    function initEvents() {
        // Changement de phase
        $(document).on('change', '#select_phase', function() {
            var phase_id = $(this).val();
            chargerPoules(phase_id, 'all');
            updateURL('phase', phase_id);
            updateURL('poule', 'all');
        });

        // Changement de poule
        $(document).on('change', '#select_poule', function() {
            var poule_id = $(this).val();
            chargerMatchs($('#select_phase').val(), poule_id);
            chargerClassement(poule_id);
            updateURL('poule', poule_id);
        });
    }

    function updateURL(param, value) {
        var url = new URL(window.location.href);
        if (value === 'all' || value === '') {
            url.searchParams.delete(param);
        } else {
            url.searchParams.set(param, value);
        }
        history.pushState({}, '', url.toString());
    }

    function chargerPhases(selected_phase, selected_poule) {
        showLoading();
        $.ajax({
            url:  ajaxurl,
            type: 'POST',
            data: {
                action:     'get_phases',
                tournoi_id: tournoi_id,
                is_playoff: is_playoff
            },
            success: function(response) {
                if (response.success) {
                    updatePhaseSelect(response.data.phases, response.data.phase_counts, selected_phase);
                    chargerPoules(selected_phase, selected_poule);
                } else {
                    console.error('Erreur get_phases:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('AJAX get_phases error:', error);
                hideLoading();
            }
        });
    }

    function updatePhaseSelect(phases, phase_counts, selected_phase) {
        var $select = $('#select_phase').empty();
        // Option "Toutes les phases"
        $select.append($('<option>', {
            value: 'all',
            text:  '<?= TOUTES_PHASES ?>',
            selected: selected_phase === 'all'
        }));
        // Options par phase
        $.each(phases, function(_, phase) {
            var nb  = phase_counts[phase.ID] || 0;
            $select.append($('<option>', {
                value:    phase.ID,
                text:     phase.Nom + (nb === 0 ? ' (aucune poule)' : ''),
                disabled: nb === 0,
                selected: phase.ID.toString() === selected_phase.toString()
            }));
        });
    }

    function chargerPoules(phase_id, selected_poule) {
        showLoading();
        $.ajax({
            url:  ajaxurl,
            type: 'POST',
            data: {
                action:     'get_poules',
                tournoi_id: tournoi_id,
                phase_id:   phase_id,
                is_playoff: is_playoff
            },
            success: function(response) {
                if (response.success) {
                    updatePouleSelect(response.data.poules, selected_poule);
                    chargerMatchs(phase_id, selected_poule);
                    if (selected_poule !== 'all') {
                        chargerClassement(selected_poule);
                    } else {
                        $('#classement-content').empty();
                    }
                } else {
                    console.error('Erreur get_poules:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('AJAX get_poules error:', error);
                hideLoading();
            }
        });
    }

    function updatePouleSelect(poules, selected_poule) {
        var $select = $('#select_poule').empty();
        // Option "Toutes les poules"
        $select.append($('<option>', {
            value: 'all',
            text:  '<?= TOUTES_POULES ?>',
            selected: selected_poule === 'all'
        }));
        // Options par poule
        $.each(poules, function(_, p) {
            // Nettoyer le nom de la poule
            var poule_nom_clean = nettoyer_poule_nom(p.Nom);
            
            $select.append($('<option>', {
                value:    p.ID,
                text:     poule_nom_clean,
                selected: p.ID.toString() === selected_poule.toString()
            }));
        });
    }

    function chargerMatchs(phase_id, poule_id) {
        showLoading();
        $.ajax({
            url:  ajaxurl,
            type: 'POST',
            data: {
                action:     'get_matchs',
                tournoi_id: tournoi_id,
                phase_id:   phase_id,
                poule_id:   poule_id,
                is_playoff: is_playoff
            },
            success: function(response) {
                if (response.success) {
                    renderMatchs(response.data.matchs, response.data.poule_names);
                } else {
                    console.error('Erreur get_matchs:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('AJAX get_matchs error:', error);
                hideLoading();
            }
        });
    }

    function renderMatchs(matchs, poule_names) {
        var $c = $('#matches-content').empty();
        if (!matchs.length) {
            return $c.html('<div class="no-matches"><div class="no-matches-icon"><i class="fas fa-calendar-times"></i></div><div class="no-matches-text">Aucun match trouvé pour les critères sélectionnés.</div></div>');
        }
        
        var by = {};
        matchs.forEach(function(m) {
            by[m.Poules_ID] = by[m.Poules_ID] || [];
            by[m.Poules_ID].push(m);
        });
        
        $.each(by, function(pid, arr) {
            // Nettoyer le nom de la poule
            var poule_nom = poule_names[pid] || 'Poule inconnue';
            var poule_nom_clean = nettoyer_poule_nom(poule_nom);
            var phase_nom = matchs[0].Phase_Nom || 'Phase';
            
            var $table = $('<table class="matches-table"></table>');
            
            // En-tête de poule
            var $thead = $('<thead><tr><th colspan="7" class="match-header"><div class="match-poule-name"style="color: black;font-size: 1.2em;">' + phase_nom + ' – ' + poule_nom_clean + 
                          '</div></th></tr></thead>');
            $table.append($thead);
            
            var $tbody = $('<tbody></tbody>');
            
            arr.forEach(function(match) {
                // Date & lieu
                var lang = '<?= hoplacup_get_current_lang() ?: "fr" ?>';

                var joursParLangue = {
                    'fr': ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'],
                    'en': ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
                    'de': ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag']
                };
                var jours = joursParLangue[lang] || joursParLangue['fr'];

                var d = match.Horaire_depart ? new Date(match.Horaire_depart) : null;

                var dateHeure = d
                    ? jours[d.getDay()] + ' ' +
                    d.toLocaleDateString(lang === 'fr' ? 'fr-FR' : (lang === 'de' ? 'de-DE' : 'en-US'), { day: '2-digit', month: '2-digit' }) +
                    ' – ' + d.toLocaleTimeString(lang === 'fr' ? 'fr-FR' : (lang === 'de' ? 'de-DE' : 'en-US'), { hour: '2-digit', minute: '2-digit' })
                    : '<?= DATE_NON_DEFINIE ?>';

                var terrain = match.Terrain_Nom || '<?= TERRAIN_NON_DEFINI ?>';

                // Date et lieu du match
                var $dateRow = $('<tr><td colspan="7" class="match-header"><div class="match-details">' +
                            '<span style="color: black;font-weight:bold;">' + dateHeure + '</span> • ' +
                            '<span class="match-venue">' + terrain + '</span>' +
                            '</div></td></tr>');
                $tbody.append($dateRow);

                // Équipes et scores
                var logo1 = match.Logo_Club1 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
                var logo2 = match.Logo_Club2 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
                var eq1   = match.Nom_Equipe1 || (match.poule_origin_nom1 ? match.poule_origin_nom1 + ' ' + match.classement_origin1 + (match.classement_origin1==1?'er':'ème') : '');
                var eq2   = match.Nom_Equipe2 || (match.poule_origin_nom2 ? match.poule_origin_nom2 + ' ' + match.classement_origin2 + (match.classement_origin2==1?'er':'ème') : '');

                var $equipesRow = $('<tr class="equipe-info"></tr>');
                
                // Logo Équipe 1
                $equipesRow.append('<td class="logoEquipe"><img src="' + logo1 + '" alt="Logo ' + eq1 + '"></td>');
                
                // Nom Équipe 1
                $equipesRow.append('<td class="nomEquipe">' + 
                                  (match.Id_eq1 ? '<a href="/home-division/equipes/?id_tournoi=' + tournoi_id + '&id_equipe=' + match.Id_eq1 + '" onclick="showLoading()">' + eq1 + '</a>' : eq1) + 
                                  '</td>');
                
                // Score Équipe 1
                $equipesRow.append('<td class="scoreEquipe">' + (match.Score_e1 !== null ? match.Score_e1 : '') + '</td>');
                
                // Séparateur
                $equipesRow.append('<td class="separateur1">-</td>');
                
                // Score Équipe 2
                $equipesRow.append('<td class="scoreEquipe">' + (match.Score_e2 !== null ? match.Score_e2 : '') + '</td>');
                
                // Nom Équipe 2
                $equipesRow.append('<td class="nomEquipe">' + 
                                  (match.Id_eq2 ? '<a href="/home-division/equipes/?id_tournoi=' + tournoi_id + '&id_equipe=' + match.Id_eq2 + '" onclick="showLoading()">' + eq2 + '</a>' : eq2) + 
                                  '</td>');
                
                // Logo Équipe 2
                $equipesRow.append('<td class="logoEquipe"><img src="' + logo2 + '" alt="Logo ' + eq2 + '"></td>');

                $tbody.append($equipesRow);
            });
            
            $table.append($tbody);
            $c.append($table);
            
            // Ajouter un espacement entre les poules
            $c.append('<div class="section-spacer"></div>');
        });
    }

    function chargerClassement(poule_id) {
        showLoading();
        if (poule_id === 'all') {
            $('#classement-content').empty();
            return hideLoading();
        }
        $.ajax({
            url:  ajaxurl,
            type: 'POST',
            data: {
                action:   'get_classement_by_poule',
                poule_id: poule_id
            },
            success: function(response) {
                if (response.success) {
                    renderClassement(response.data.classement);
                } else {
                    console.error('Erreur get_classement_by_poule:', response.data);
                }
                hideLoading();
            },
            error: function(xhr, status, error) {
                console.error('AJAX classement error:', error);
                hideLoading();
            }
        });
    }

    function renderClassement(classement) {
        var $c = $('#classement-content').empty();
        if (!classement.length) {
            return $c.html('<div class="no-data"><?= esc_html(AUCUN_EQUIPE_DISPONIBLE) ?></div>');
        }

        // Table avec attributs d'accessibilité et responsive
        var $table = $('<table class="classement-table" role="table" aria-label="Classement des équipes"><thead>'
                    + '<tr role="row">'
                    + '<th class="position" scope="col" style="color:white;">#</th>'
                    + '<th class="logo" scope="col"></th>'
                    + '<th class="equipe" scope="col"><?= EQUIPE ?></th>'
                    + '<th class="stat" scope="col"><?= ABG_MATCHS_JOUES ?></th>'
                    + '<th class="stat" scope="col"><?= ABG_POINTS ?></th>'
                    + '<th class="stat" scope="col"><?= ABG_GOAL_AVERAGE ?></th>'
                    + '<th class="stat" scope="col"><?= ABG_BUTS_MARQUES ?></th>'
                    + '<th class="stat" scope="col"><?= ABG_BUTS_ENCAISSES ?></th>'
                    + '</tr></thead><tbody></tbody></table>');
        var $tbody = $table.find('tbody');

        // Tri d'abord sur les points, puis sur le goal average
        classement.sort(function(a, b) {
            return b.points !== a.points
                ? b.points - a.points
                : b.goal_average - a.goal_average;
        });

        classement.forEach(function(eq, index) {
            var logo = eq.Logo_Club || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
            var $row = $('<tr role="row"></tr>');
            var neutre = eq.goal_average > 0 ? 'ga-positive ' : (eq.goal_average < 0 ? 'ga-negative ' : '');
            
            // Ajouter les attributs data-label pour l'affichage mobile responsive
            const valeurClassement = eq.Classement != null ? eq.Classement : '';
            $row.append('<td class="position" data-label="#">' +valeurClassement +'</td>');
            $row.append('<td class="logo" data-label="Logo"><img src="'+logo+'" class="mini-logo" alt="Logo '+eq.Nom_Equipe+'"/></td>');
            $row.append('<td class="equipe" data-label="<?= EQUIPE ?>"><a href="/home-division/equipes/?id_tournoi='+tournoi_id+'&id_equipe='+eq.Equipes_ID+'" onclick="showLoading()">'+eq.Nom_Equipe+'</a></td>');
            $row.append('<td class="stat" data-label="<?= ABG_MATCHS_JOUES ?>">'+eq.matchs_joues+'</td>');
            $row.append('<td class="stat" data-label="<?= ABG_POINTS ?>"><span class="stats-badge points">'+eq.points+'</span></td>');
            $row.append(`<td class="stat" data-label="<?= ABG_GOAL_AVERAGE ?>"><span class="stats-badge ${neutre}">${eq.goal_average > 0 ? '+' + eq.goal_average : eq.goal_average}</span></td>`);
            $row.append('<td class="stat" data-label="<?= ABG_BUTS_MARQUES ?>">'+eq.buts_marques+'</td>');
            $row.append('<td class="stat" data-label="<?= ABG_BUTS_ENCAISSES ?>">'+eq.buts_encaisses+'</td>');
            
            // Ajouter une classe pour les trois premiers
            if (index < 3) {
                $row.addClass('rank-' + (index + 1));
            }
            
            $tbody.append($row);
        });

        // Encapsuler la table dans un conteneur pour le scroll horizontal
        $c.append('<div class="classement-container"></div>');
        $c.find('.classement-container').append($table);
        
        // IMPORTANT: Appliquer les améliorations responsives après chaque rendu
        setTimeout(function() {
            enhanceClassementResponsive();
        }, 100);
    }

    // Fonction pour nettoyer les noms de poules en JavaScript
    function nettoyer_poule_nom(poule_nom) {
        var regex = /^(.*?)\s*\(.*?\)$/;
        var match = poule_nom.match(regex);
        if (match && match[1].trim() !== '') {
            return match[1].trim();
        }
        return poule_nom;
    }

    function showLoading() {
        if (!$('#loading-indicator').length) {
            $('body').append('<div id="loading-indicator"><i class="fas fa-spinner fa-spin"></i><?= CHARGE ?></div>');
        } else {
            $('#loading-indicator').show();
        }
    }

    function hideLoading() {
        $('#loading-indicator').hide();
    }

    /* Fonctions JavaScript pour améliorer la vue carte du classement */
    function enhanceClassementResponsive() {
        // Ajouter les attributs data-label aux cellules pour l'affichage mobile en carte
        const classementTable = document.querySelector('.classement-table');
        if (!classementTable) return;
        
        const headers = Array.from(classementTable.querySelectorAll('thead th')).map(th => th.textContent.trim());
        const rows = classementTable.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            cells.forEach((cell, index) => {
                if (headers[index] && !cell.hasAttribute('data-label')) {
                    cell.setAttribute('data-label', headers[index]);
                }
            });
        });
    }

    // Observer pour surveiller les changements dans le contenu du classement
    function initClassementObserver() {
        const classementContent = document.getElementById('classement-content');
        if (!classementContent) return;

        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0) {
                    // Vérifier si une table de classement a été ajoutée
                    const hasClassementTable = Array.from(mutation.addedNodes).some(node => {
                        return node.nodeType === 1 && (
                            node.classList.contains('classement-table') ||
                            node.querySelector('.classement-table')
                        );
                    });
                    
                    if (hasClassementTable) {
                        // Attendre un peu pour s'assurer que le DOM est complètement mis à jour
                        setTimeout(function() {
                            enhanceClassementResponsive();
                        }, 50);
                    }
                }
            });
        });

        observer.observe(classementContent, { 
            childList: true, 
            subtree: true 
        });
    }

    // Initialiser l'observer au chargement de la page
    initClassementObserver();

    // S'assurer que les améliorations responsives sont appliquées au chargement initial
    $(document).ready(function() {
        // Petit délai pour s'assurer que tout est chargé
        setTimeout(function() {
            enhanceClassementResponsive();
        }, 500);
    });
});
</script>