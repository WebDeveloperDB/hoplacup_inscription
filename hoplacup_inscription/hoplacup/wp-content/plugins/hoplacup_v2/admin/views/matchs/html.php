<?php
// Improved input validation and handling

use WpOrg\Requests\Session;

$selected_tournoi_id = isset($_GET['tournois_id']) && is_numeric($_GET['tournois_id']) ? intval($_GET['tournois_id']) : null;
$selected_poule_id = isset($_GET['poules_id']) && is_numeric($_GET['poules_id']) ? intval($_GET['poules_id']) : null;
$selected_terrain_id = isset($_GET['terrains_id']) && is_numeric($_GET['terrains_id']) ? intval($_GET['terrains_id']) : null;
$selected_equipe_id = isset($_GET['equipes_id']) && $_GET['equipes_id'] !== "all" ? intval($_GET['equipes_id']) : 'all';
$selected_team_name = "Toutes les équipes"; // Fixed typo in default value

$id = isset($_GET['id']) ? intval($_GET['id']) : ''; // Use intval for IDs
$configstep = isset($_GET['configstep']) ? sanitize_text_field($_GET['configstep']) : '';

if (empty($selected_tournoi_id) || !isset($_GET['tournois_id']) || $selected_tournoi_id == '0') :?>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<div class="wrap">
    <div class="wrap">
        <div class="titre">
            <h1>Sélectionner un tournoi</h1>
        </div>
    </div>
    <div class="tab-content">
    <div class="tournament-section">
        
        <div class="tournaments-grid">
            <?php
            // Pour ajouter une journée au cas où
            $now = new DateTime();
            $now->modify('+1 day');

            foreach ($tournois as $tournoi) : ?>
                <div class="tournament-card" data-tournament-id="<?php echo esc_attr($tournoi->ID ?? ''); ?>">
                    <!-- Indicateur de sélection -->
                    <div class="selection-indicator">✓</div>
                    
                    <!-- Nom du tournoi -->
                    <div class="tournament-name">
                        <?php echo esc_html($tournoi->Nom); ?>
                    </div>
                    
                    <!-- Dates du tournoi -->
                    <div class="tournament-dates">
                        <div class="date-item date-start">
                            <span class="date-icon">📅</span>
                            <span>
                                <span class="date-label">Début:</span> 
                                <?php echo esc_html($tournoi->Date_debut); ?>
                            </span>
                        </div>
                        <div class="date-item date-end">
                            <span class="date-icon">🏁</span>
                            <span>
                                <span class="date-label">Fin:</span> 
                                <?php echo esc_html($tournoi->Date_fin); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Formulaire de sélection -->
                    <form method="GET" action="" class="tournament-form">
                        <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page'] ?? ''); ?>">
                        <input type="hidden" name="view" value="<?php echo esc_attr($_GET['view'] ?? ''); ?>">
                        <input type="hidden" name="subview" value="<?php echo esc_attr($_GET['subview'] ?? ''); ?>">
                        <input type="hidden" name="tournois_id" value="<?php echo esc_attr($tournoi->ID ?? ''); ?>">
                        <div class="select-container">
                            <button type="submit" class="select-button">
                                Sélectionner
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</div>

<?php else :?>
<div class="wrap">
    <div class="wrap">
        <div class="titre">
            <h1>
                <strong>
                    <?php
                    if ($tournoi_name == null) {
                        echo "Veuillez sélectionner un tournoi";
                    } else {
                        echo $tournoi_name;
                    }
                    ?>
                </strong>: Saisie des scores
            </h1>
            <div class="navigation-buttons">
                <!-- bouton pour le retour arrière -->
                <div class="button-prev-container">
                    <button class="button-primary" id="prevButton" onclick="window.location.href='admin.php?page=hoplacup-v2-settings&view=matchs';">
                        <i class="fa-solid fa-arrow-left"></i> 
                        <span class="button-text">Liste des tournois</span>
                    </button>
                </div>
            </div>
        </div>

    <!-- Filters -->
    <div class="filters">
            <form method="GET" action="">
                <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>">
                <input type="hidden" name="view" value="<?php echo esc_attr($_GET['view']); ?>">
                <input type="hidden" name="subview" value="<?php echo esc_attr($_GET['subview']); ?>">
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
                <input type="hidden" name="id" value="<?php echo esc_attr($_GET['id'] ?? ''); ?>">
                <input type="hidden" name="configstep" value="<?php echo esc_attr($_GET['configstep'] ?? ''); ?>">
                <input type="hidden" name="tournois_id" value="<?php echo esc_attr($selected_tournoi_id); ?>">
                <!-- Sélection des phases -->
                <select name="phases_id" id="phases_id" onchange="this.form.submit()">
                        <option value="all">Toutes les phases</option>
                        <?php foreach ($phases as $phase): ?>
                            <?php if (!empty($phase->Nom)): ?>
                                <option value="<?php echo esc_attr($phase->ID); ?>" <?php echo ($phase_filter && $phase->ID == $phase_filter) ? 'selected' : ''; ?>>
                                    <?php echo esc_html($phase->Nom); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>

                    <!-- Sélection des poules -->
                    <select name="poules_id" id="poules_id" onchange="this.form.submit()">
                        <option value="all">Toutes les poules</option>
                        <?php foreach ($poules as $poule): ?>
                            <option value="<?php echo esc_attr($poule->id); ?>" <?php echo ($poule_filter && $poule->id == $poule_filter) ? 'selected' : ''; ?>>
                                <?php echo esc_html($poule->Nom); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Sélection des terrains -->
                    <select name="terrains_id" id="terrains_id" onchange="this.form.submit()">
                        <option value="all">Tous les terrains</option>
                        <?php foreach ($terrains as $terrain): ?>
                            <?php if (!empty($terrain->Nom)): ?>
                                <option value="<?php echo esc_attr($terrain->id); ?>" <?php echo ($terrain_filter && $terrain->id == $terrain_filter) ? 'selected' : ''; ?>>
                                    <?php echo esc_html($terrain->Nom); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>

                    <!-- Sélection des équipes -->
                    <select name="equipes_id" id="equipes_id" class="searchable-select" onchange="this.form.submit()">
                        <option value="all"><?php echo esc_html(isset($selected_team_name) ? $selected_team_name : "Toutes les équipes"); ?></option>
                        <?php foreach ($equipes_filters as $equipe): ?>
                            <?php if (!empty($equipe->Nom)): ?>
                                <option value="<?php echo esc_attr($equipe->ID); ?>" <?php echo ($team_filter && $equipe->ID == $team_filter) ? 'selected' : ''; ?>>
                                    <?php echo esc_html($equipe->Nom); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
            </form>
        </div>
    </div>

    <!-- Onglets de navigation -->
    <div class="nav-tab-wrapper">
        <a href="javascript:void(0);" class="nav-tab nav-tab-active" data-tab="actuel">Matchs en cours</a>
        <a href="javascript:void(0);" class="nav-tab" data-tab="fini">Matchs terminés</a>
    </div>

    <div class="tab-content">
        <div id="actuel" class="tab active">
            <h2>Matchs</h2>
            <table class="wp-list-table widefat striped" id="matches-table">
                <thead>
                    <tr>
                        <th onclick="trierFromHeader(this)">Équipe 1 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th>Score équipe 1</th>
                        <?php if ($tournoi_isFairplay): ?>
                            <th class="fairplay-column" style="color: var(--success);">Fairplay équipe 1</th>
                        <?php endif; ?>
                        
                        <th onclick="trierFromHeader(this)">Équipe 2 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th>Score équipe 2</th>
                        <?php if ($tournoi_isFairplay): ?>
                            <th class="fairplay-column" style="color: var(--success);">Fairplay équipe 2</th>
                        <?php endif; ?>
                        
                        <th>Actions</th>
                        <th onclick="trierFromHeader(this)">Phase <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Terrain <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Poule <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Horaire <i class="fa-solid fa-arrow-right tri"></i></th>
                    </tr>
                </thead>
                <tbody>
                <?php
                foreach ($matchs as $match) :
                    $has_equipe1 = isset($match->id_equipe1);
                    $has_equipe2 = isset($match->id_equipe2);

                    $has_scores = isset($match->score_eq1) && isset($match->score_eq2);

                    if (($has_equipe1 || $has_equipe2) && !$has_scores) :
                        // Si une seule équipe est définie, désactivation de tous les champs
                        $score_eq1_disabled = !($has_equipe1 && $has_equipe2) ? 'disabled' : '';
                        $score_eq2_disabled = !($has_equipe1 && $has_equipe2) ? 'disabled' : '';
                        $fairplay_eq1_disabled = !($has_equipe1 && $has_equipe2) ? 'disabled' : '';
                        $fairplay_eq2_disabled = !($has_equipe1 && $has_equipe2) ? 'disabled' : '';
                        $button_disabled = !($has_equipe1 && $has_equipe2) ? 'disabled' : '';
                        ?>
                        <tr class="match-item" id="actuel">
                            <td>
                                <img src="<?= esc_url(!empty($match->logo1) ? $match->logo1 : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'); ?>" alt="Logo équipe 1">
                                <p><?= esc_html(text: $match->equipe1 ?? $match->poule_origin_nom1 . ' ' . $match->classement_origin1 . ($match->classement_origin1 == 1 ? 'er' : 'eme'))  ?></p>
                            </td>
                                <form method="POST" class="submit-score">
                                    <input type="hidden" name="is_playoff" value="<?= esc_attr($match->is_playoff ? 'true' : 'false') ?>">
                                    <input type="hidden" name="poule_all_matches_played" value="<?= esc_attr($grouped_poules[$match->poule_id]['all_matches_played'] ? 'true' : 'false'); ?>">
                                    <input type="hidden" name="poule_id" value="<?= esc_attr($match->poule_id) ?>">
                                    <input type="hidden" name="action" value="save_match_result">
                                    <input type="hidden" name="match_id" value="<?= esc_attr($match->id) ?>">
                                    <input type="hidden" name="tournoi_id" value="<?= esc_attr($match->selected_tournoi_id) ?>">
                                    
                                    <!-- Équipe 1 - Score -->
                                    <td>
                                        <input type="number" name="score_eq1" value="<?= esc_attr($match->score_eq1 ?? 0) ?>" class="score-input" <?= $score_eq1_disabled ?> min="0" max="100">
                                    </td>
                                    
                                    <!-- Fairplay Équipe 1 (si activé) -->
                                    <?php if ($tournoi_isFairplay): ?>
                                    <td>
                                        <input type="number"
                                            class="fairplay-input"
                                            data-match-id="<?= esc_attr($match->id) ?>"
                                            data-equipe-id="<?= esc_attr($match->id_equipe1) ?>"
                                            data-tournoi-id="<?= esc_attr($match->selected_tournoi_id) ?>"
                                            value="<?= esc_attr($match->fairplay_e1 ?? 0) ?>"
                                            style="width: 50px;color: var(--success);background-color: var(--success-light);" <?= $fairplay_eq1_disabled ?>
                                            min="0" max="10"
                                            >
                                    </td>
                                    <?php endif; ?>
                                    
                                    <!-- Équipe 2 - Nom et Logo -->
                                    <td>
                                        <img src="<?= esc_url(!empty($match->logo2) ? $match->logo2 : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'); ?>" alt="Logo équipe 2">
                                        <p><?= esc_html($match->equipe2 ?? $match->poule_origin_nom2 . ' ' . $match->classement_origin2 . ($match->classement_origin2 == 1 ? 'er' : 'eme')) ?></p>
                                    </td>
                                    
                                    <!-- Équipe 2 - Score -->
                                    <td>
                                        <input type="number" name="score_eq2" value="<?= esc_attr($match->score_eq2 ?? 0) ?>" class="score-input" <?= $score_eq2_disabled ?> min="0" max="100">
                                    </td>
                                    
                                    <!-- Fairplay Équipe 2 (si activé) -->
                                    <?php if ($tournoi_isFairplay): ?>
                                    <td>
                                        <input type="number"
                                            class="fairplay-input fairplay"
                                            data-match-id="<?= esc_attr($match->id) ?>"
                                            data-equipe-id="<?= esc_attr($match->id_equipe2) ?>"
                                            data-tournoi-id="<?= esc_attr($match->selected_tournoi_id) ?>"
                                            value="<?= esc_attr($match->fairplay_e2 ?? 0) ?>"
                                            style="width: 50px;color: var(--success);background-color: var(--success-light);" <?= $fairplay_eq2_disabled ?>
                                            min="0" max="10">
                                    </td>
                                    <?php endif; ?>
                                    
                                    <!-- Bouton de soumission -->
                                    <td>
                                        <button type="submit" class="action-btn button-primary" name="save_resultat" <?= $button_disabled ?>>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </form>
                            <?php
                            if (!empty($match->horaire_depart)) {
                                $date = new DateTime($match->horaire_depart);
                                $formatted_datetime = $date->format('d/m/Y H:i');
                            } else {
                                $formatted_datetime = 'N/A';
                            }
                            ?>
                            <td><?= esc_html($match->nom_phase ?? 'N/A') ?></td>
                            <td><?= esc_html($match->terrain ?? 'N/A') ?></td>
                            <td><?= esc_html($match->poule ?? 'N/A') ?></td>
                            <td><?= esc_html($formatted_datetime ?? 'N/A') ?></td>
                        </tr>
                    <?php
                    endif;
                endforeach;
                ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination" id="pagination-actuel"></div>
        </div>

        <div id="fini" class="tab">
            <h2>Matchs terminés</h2>
            <table class="wp-list-table widefat striped" id="matches-table-termines">
                <thead>
                    <tr>
                        <th onclick="trierFromHeader(this)">Équipe 1 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th>Score équipe 1</th>
                        <?php if ($tournoi_isFairplay): ?>
                            <th class="fairplay-column" style="color: var(--success);">Fairplay équipe 1</th>
                        <?php endif; ?>
                        
                        <th onclick="trierFromHeader(this)">Équipe 2 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th>Score équipe 2</th>
                        <?php if ($tournoi_isFairplay): ?>
                            <th class="fairplay-column" style="color: var(--success);">Fairplay équipe 2</th>
                        <?php endif; ?>
                        
                        <th>Actions</th>
                        <th onclick="trierFromHeader(this)">Phase <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Terrain <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Poule <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th onclick="trierFromHeader(this)">Horaire <i class="fa-solid fa-arrow-right tri"></i></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($matchs as $match):
                    if ($match->score_eq1 !== null && $match->score_eq2 !== null): ?>
                        <tr class="match-item-termine" id="fini">
                            <!-- Équipe 1 -->
                            <td>
                            <img src="<?= esc_url(!empty($match->logo1) ? $match->logo1 : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'); ?>" 
                                     alt="Logo de <?= esc_html($match->equipe1); ?>"
                                     style="width: 40px; height: 40px;">
                                <p><?= esc_html($match->equipe1 ?? 'N/A') ?></p>
                            </td>
                                <form method="POST" class="submit-score-termine">
                                    <input type="hidden" name="is_playoff" value="<?= esc_attr($match->is_playoff ? 'true' : 'false') ?>">
                                    <input type="hidden" name="poule_all_matches_played" value="<?= esc_attr($grouped_poules[$match->poule_id]['all_matches_played'] ? 'true' : 'false'); ?>">
                                    <input type="hidden" name="poule_id" value="<?= esc_attr($match->poule_id) ?>">
                                    
                                    <!-- Score équipe 1 -->
                                    <td>
                                        <input type="number" name="score_eq1" value="<?= esc_attr($match->score_eq1 ?? 0) ?>" class="score-input" disabled min="0" max="100">
                                    </td>

                                    <!-- Fairplay équipe 1 -->
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                class="fairplay-input fairplay"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe1) ?>"
                                                data-tournoi-id="<?= esc_attr($match->selected_tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e1 ?? '0') ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);" disabled
                                                min="0" max="10">
                                        </td>
                                    <?php endif; ?>

                                    <!-- Équipe 2 -->
                                    <td>
                                        <img src="<?= esc_url(!empty($match->logo2) ? $match->logo2 : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'); ?>"
                                            alt="Logo de <?= esc_html($match->equipe2); ?>"
                                            style="width: 40px; height: 40px;">
                                        <p><?= esc_html($match->equipe2 ?? 'N/A') ?></p>
                                    </td>

                                    <!-- Score équipe 2 -->
                                    <td>
                                        <input type="number" name="score_eq2" value="<?= esc_attr($match->score_eq2 ?? 0) ?>" class="score-input" disabled min="0" max="100">
                                    </td>

                                    <!-- Fairplay équipe 2 -->
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                class="fairplay-input fairplay"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe2) ?>"
                                                data-tournoi-id="<?= esc_attr($match->selected_tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e2 ?? '0') ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);" disabled
                                                min="0" max="10">
                                        </td>
                                    <?php endif; ?>

                                    <!-- Bouton de soumission -->
                                    <td>
                                        <input type="hidden" name="action" value="save_match_result">
                                        <input type="hidden" name="match_id" value="<?= esc_attr($match->id) ?>">
                                        <input type="hidden" name="tournoi_id" value="<?= esc_attr($match->selected_tournoi_id) ?>">
                                        <button type="submit" class="action-btn button-primary" name="save_resultat" disabled>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </form>
                            <?php
                            if (!empty($match->horaire_depart)) {
                                $date = new DateTime($match->horaire_depart);
                                $formatted_datetime = $date->format('d/m/Y H:i');
                            } else {
                                $formatted_datetime = 'N/A';
                            }
                            ?>
                            <td><?= esc_html($match->nom_phase ?? 'N/A') ?></td>
                            <td><?= esc_html($match->terrain ?? 'N/A') ?></td>
                            <td><?= esc_html($match->poule ?? 'N/A') ?></td>
                            <td><?= esc_html($formatted_datetime ?? 'N/A') ?></td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="pagination" id="pagination-fini"></div>
        </div>
    </div>
</div>
<?php endif;?>

<script>

jQuery(document).ready(function($) {
  // Variables globales
  const breakpointMobile = 992;
  let isMobileView = window.innerWidth <= breakpointMobile;
  
  // Fonction pour ajouter des attributs data-label aux cellules de tableau
  function addDataLabelsToTables() {
    $('.wp-list-table').each(function() {
      const $table = $(this);
      const $headers = $table.find('thead th');
      
      $headers.each(function(index) {
        // Extraire le texte sans les icônes de tri
        let columnLabel = $(this).clone()
          .children()
          .remove()
          .end()
          .text()
          .trim();
        
        $table.find('tbody tr').each(function() {
          $(this).find('td').eq(index).attr('data-label', columnLabel);
        });
      });
    });
  }

  // Fonction pour envelopper les tableaux dans un conteneur
  function wrapTablesInContainers() {
    $('.wp-list-table').each(function() {
      if (!$(this).parent().hasClass('table-container')) {
        $(this).wrap('<div class="table-container"></div>');
      }
    });
  }

  // OPTIMISÉ: Affichage amélioré des informations en mode mobile avec format "VS"
  function optimizeResponsiveDisplay() {
    // D'abord, nettoyons les éléments existants
    $('.responsive-info-container').remove();
    
    if (isMobileView) {
      $('#matches-table tbody tr, #matches-table-termines tbody tr').each(function() {
        const $row = $(this);
        
        // Récupérer les équipes/joueurs (supposés être dans la première et deuxième colonne pour un match)
        const team1Index = 0;
        const team2Index = 3; // Ajusté pour correspondre à l'index réel après les colonnes de score/fairplay
        
        // Trouver l'index de la colonne score
        const scoreIndex1 = 1; // Score équipe 1
        const scoreIndex2 = 4; // Score équipe 2
        
        // Récupérer les noms des équipes
        let team1 = $row.find('td').eq(team1Index).clone().children('.responsive-info').remove().end().find('p').text().trim();
        let team2 = $row.find('td').eq(team2Index).clone().children('.responsive-info').remove().end().find('p').text().trim();
        
        // Récupérer les scores
        let score1 = $row.find('td').eq(scoreIndex1).find('input').val() || '0';
        let score2 = $row.find('td').eq(scoreIndex2).find('input').val() || '0';
        
        // Informations importantes à afficher
        const infoFields = ['Phase', 'Terrain', 'Poule', 'Horaire'];
        let infoHTML = '<div class="match-details">';
        
        // Collecter les informations importantes
        infoFields.forEach(field => {
          const index = $row.closest('table').find('thead th').filter(function() {
            return $(this).text().trim().includes(field);
          }).index();
          
          if (index >= 0) {
            const cellValue = $row.find('td').eq(index).text().trim();
            if (cellValue) {
              infoHTML += `<div class="detail-item detail-${field.toLowerCase()}"><strong>${field}</strong> ${cellValue}</div>`;
            }
          }
        });
        infoHTML += '</div>';
        
        // Créer le conteneur d'informations responsive avec indication claire des scores
        const responsiveContainer = `
          <div class="responsive-info-container">
              <div class="match-teams">
              <div class="team-score-group">
                <div class="team-label">Équipe 1</div>
                <div class="team-name">${team1}</div>
              </div>
              <div class="team-score-group">
                <div class="team-label">Équipe 2</div>
                <div class="team-name">${team2}</div>
              </div>
            </div>
            ${infoHTML}
          </div>
        `;
        
        // Ajouter le conteneur au début de la rangée
        if (!$row.find('.responsive-info-container').length) {
          $row.prepend(responsiveContainer);
        }
      });
      
      // Ajouter les styles pour l'affichage des informations et scores
      if (!$('#responsive-info-styles').length) {
        $('head').append(`
          <style id="responsive-info-styles">
            @media screen and (max-width: ${breakpointMobile}px) {
              .responsive-info-container {
                display: flex;
                flex-direction: column;
                width: 100%;
                margin-bottom: var(--spacing-sm);
                background-color: var(--primary-ultra-light);
                border-radius: var(--border-radius);
              }
              
              .match-details {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-evenly;
                gap: var(--spacing-xs);
                margin-bottom: var(--spacing-xs);
              }
              
              .detail-item {
                display: inline-flex;
                align-items: center;
                font-size: 0.85rem;
                padding: 2px 8px;
                border-radius: 4px;
                margin-right: 4px;
                white-space: nowrap;
                color: var(--primary-dark);
              }
              
              .detail-item strong {
                margin-right: 4px;
                color: var(--primary);
                font-weight: 600;
              }
              
              .detail-terrain {
                background-color: var(--warning-light);
                color: var(--warning);
              }
              
              .detail-phase {
                background-color: var(--success-light);
                color: var(--success-dark);
              }
              
              .detail-horaire {
                background-color: var(--primary-light);
                color: var(--primary);
              }
              
              .match-teams {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: var(--spacing-xs);
                font-weight: 600;
                padding: var(--spacing-sm);
                border-bottom: 1px solid var(--border-color);
              }
              
              .team-score-group {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                max-width: 40%;
              }
              
              .team-label {
                font-size: 0.7rem;
                text-transform: uppercase;
                color: var(--gray);
                margin-bottom: 2px;
              }
              
              .team-name {
                font-weight: 600;
                color: var(--primary-dark);
              }
              
              .match-score {
                background-color: var(--primary);
                color: white;
                padding: 4px 12px;
                border-radius: 12px;
                font-weight: bold;
                font-size: 1.1rem;
              }
              
              .wp-list-table tr {
                display: flex;
                flex-direction: column;
                margin-bottom: var(--spacing-md);
                border: 1px solid var(--border-color);
                border-radius: var(--border-radius);
                box-shadow: var(--shadow);
                background-color: white;
              }
              
              .wp-list-table td {
                display: flex;
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: var(--spacing-sm) !important;
                border-bottom: 1px dashed var(--border-color);
              }
              
              .wp-list-table td:last-child {
                border-bottom: none;
              }
              
              .hide-on-mobile {
                display: none !important;
              }
              
              /* Pour les cellules avec attribut data-label */
              .wp-list-table tbody td[data-label]:before {
                content: attr(data-label);
                font-weight: 600;
                flex: 1;
                font-size: 0.85em;
                color: var(--gray);
                margin-right: var(--spacing-sm);
              }
              
              /* Styles améliorés pour les inputs de score */
              input.score-input {
                font-size: 1.1rem;
                font-weight: 600;
                color: var(--primary-dark);
                text-align: center;
                background-color: var(--primary-ultra-light);
                border: 2px solid var(--primary-light);
              }
              
              input.score-input:focus {
                border-color: var(--primary);
                box-shadow: 0 0 0 3px rgba(34, 113, 177, 0.2);
              }
              
              /* Styles améliorés pour les inputs de fairplay */
              input.fairplay-input {
                background-color: var(--success-light);
                border: 2px solid var(--success-light);
                color: var(--success-dark);
                font-weight: 600;
              }
              
              input.fairplay-input:focus {
                border-color: var(--success);
                box-shadow: 0 0 0 3px rgba(46, 133, 64, 0.2);
              }
              
              /* Ajouter des labels explicites */
              td[data-label="Score équipe 1"]:before,
              td[data-label="Score équipe 2"]:before {
                color: var(--primary);
                font-weight: bold;
              }
              
              td[data-label="Fairplay équipe 1"]:before,
              td[data-label="Fairplay équipe 2"]:before {
                color: var(--success);
                font-weight: bold;
              }
            }
          </style>
        `);
      }
    } else {
      // En mode desktop, on nettoie les éléments responsives
      $('.responsive-info-container').remove();
    }
  }

  // Améliorer les select pour le filtrage
  function enhanceFilterSelects() {
    // Initialiser select2 sur tous les selects
    if ($.fn.select2) {
      $('.searchable-select').select2({
        width: '100%',
        placeholder: "Rechercher une équipe...",
        allowClear: true,
        dropdownAutoWidth: true
      });
      
      // Adapter select2 pour les petits écrans
      $(window).on('resize', function() {
        $('.select2-container').css('width', '100%');
      });
    }
    
    // Ajouter un effet de feedback lors de la soumission des filtres
    $('select[onchange]').on('change', function() {
      // Ajouter un indicateur visuel pendant le chargement
      if (!$('.loading-overlay').length) {
        $('.filters').append('<div class="loading-overlay"><span class="loading-spinner"></span> Chargement des résultats...</div>');
      }
      
      // Soumettre le formulaire après un court délai
      setTimeout(() => {
        $(this).closest('form').submit();
      }, 100);
    });
  }

  // Fonction pour adapter l'affichage des tableaux en responsive
  function setupResponsiveTables() {
    // Colonnes à cacher en mode mobile (mais dont les informations seront affichées différemment)
    const columnsToHideOnMobile = [
      "Phase",
      "Terrain",
      "Poule",
      "Horaire"
    ];
    
    // Parcourir les en-têtes pour ajouter les classes
    $('.wp-list-table thead th').each(function() {
      // Extraire le texte sans les icônes de tri
      let headerText = $(this).clone()
        .children()
        .remove()
        .end()
        .text()
        .trim();
      
      if (columnsToHideOnMobile.includes(headerText)) {
        const index = $(this).index();
        
        // Ajouter la classe à l'en-tête
        $(this).addClass('hide-on-mobile');
        
        // Ajouter la classe aux cellules correspondantes
        $(this).closest('table').find('tbody tr').each(function() {
          $(this).find('td').eq(index).addClass('hide-on-mobile');
        });
      }
    });
  }

  // OPTIMISÉ: Ajout d'un bouton "Retour en haut" pour les longues listes
  function addBackToTopButton() {
    // Supprimer d'abord tout bouton existant pour éviter les doublons
    $('#backToTopBtn').remove();
    
    // On ajoute le bouton dès que > 5 lignes
    if ($('.wp-list-table tbody tr').length > 5) {
      $('body').append(
        '<button id="backToTopBtn" class="back-to-top-btn" title="Retour en haut">' +
          '<i class="fa-solid fa-arrow-up"></i>' +
        '</button>'
      );

      // Afficher/masquer selon le scroll
      $(window).off('scroll.backToTop').on('scroll.backToTop', function() {
        if ($(this).scrollTop() > 300) {
          $('#backToTopBtn').addClass('show');
        } else {
          $('#backToTopBtn').removeClass('show');
        }
      });

      // Trigger initial pour définir l'état correct au chargement
      $(window).trigger('scroll');

      // Scroll to top en douceur
      $('#backToTopBtn').off('click').on('click', function(e) {
        e.preventDefault();
        $('html, body').animate({ scrollTop: 0 }, 300);
      });
    }
  }

  // Amélioration des contrôles de saisie de scores
  function enhanceScoreInputs() {
    // Ajouter des indications visuelles pour les champs de score et fairplay
    $('.score-input').each(function() {
      const $input = $(this);
      if (!$input.parent().find('.score-label').length) {
        $input.before('<div class="score-label">Score</div>');
      }
      
      // Ajouter une classe visuelle basée sur la valeur
      updateScoreInputVisual($input);
      
      // Mettre à jour l'apparence lors de la modification
      $input.on('input change', function() {
        updateScoreInputVisual($(this));
      });
    });
    
      $('.score-input')
    .on('focus', function() {
      if ($(this).val() === '0') $(this).val('');
    })
    .on('blur', function() {
      if ($(this).val().trim() === '') $(this).val('0');
    });

    // Gérer les indications pour fairplay
    $('.fairplay-input').each(function() {
      const $input = $(this);
      if (!$input.parent().find('.fairplay-label').length) {
        $input.before('<div class="fairplay-label">Fair-play</div>');
      }
      
      // Ajouter une classe visuelle basée sur la valeur
      updateFairplayInputVisual($input);

      // Ajouter un comportement pour réinitialiser la valeur
      $input.on('focus', function() {
        if ($(this).val() === '0') $(this).val('');
      })
      .on('blur', function() {
        if ($(this).val().trim() === '') $(this).val('0');
      });

      // Mettre à jour l'apparence lors de la modification
      $input.on('input change', function() {
        updateFairplayInputVisual($(this));
      });
    });
    
    // Ajouter des styles pour ces labels
    if (!$('#enhanced-inputs-styles').length) {
      $('head').append(`
        <style id="enhanced-inputs-styles">
          .score-label, .fairplay-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: var(--gray);
            margin-bottom: 3px;
            font-weight: 500;
            text-align: center;
          }
          
          .score-input {
            position: relative;
            transition: all 0.3s;
          }
          
          .fairplay-label {
            color: var(--success-dark);
          }
          
          .score-highlight {
            background-color: rgba(34, 113, 177, 0.1);
            border-color: var(--primary);
          }
          
          .fairplay-low { background-color: #fff1f0; border-color: #ffccc7; }
          .fairplay-medium { background-color: #fffbe6; border-color: #ffe58f; }
          .fairplay-high { background-color: #f6ffed; border-color: #b7eb8f; }
          
          /* Bouton de sauvegarde plus visible */
          button[name="save_resultat"] {
            position: relative;
            overflow: hidden;
          }
          
          button[name="save_resultat"]:after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(-100%);
            transition: transform 0.3s;
          }
          
          button[name="save_resultat"]:hover:after {
            transform: translateX(0);
          }
          
          /* Grouper visuellement les champs de score et fairplay */
          .team-input-group {
            border-left: 3px solid transparent;
            padding-left: var(--spacing-xs);
            transition: all 0.3s;
          }
          
          tr:hover .team-input-group {
            border-left-color: var(--primary-light);
          }
        </style>
      `);
    }
    
    // Envelopper les inputs dans des groupes pour l'équipe 1 et l'équipe 2
    $('.submit-score-termine').each(function() {
      const $form = $(this);
      
      // Trouver les colonnes correspondantes
      const $scoreEq1 = $form.find('input[name="score_eq1"]').closest('td');
      const $fairplayEq1 = $form.find('.fairplay-input[data-equipe-id="' + $form.find('input[name="match_id"]').val() + '"]').closest('td');
      
      const $scoreEq2 = $form.find('input[name="score_eq2"]').closest('td');
      const $fairplayEq2 = $form.find('.fairplay-input[data-equipe-id="' + $form.find('input[name="match_id"]').val() + '"]').closest('td');
      
      // Ajouter des classes pour regrouper visuellement
      $scoreEq1.add($fairplayEq1).addClass('team-input-group team1-inputs');
      $scoreEq2.add($fairplayEq2).addClass('team-input-group team2-inputs');
    });
  }
  
  // Fonction pour mettre à jour l'apparence visuelle des inputs de score
  function updateScoreInputVisual($input) {
    const value = parseInt($input.val());
    if (value > 0) {
      $input.addClass('score-highlight');
    } else {
      $input.removeClass('score-highlight');
    }
  }
  
  // Fonction pour mettre à jour l'apparence visuelle des inputs de fairplay
  function updateFairplayInputVisual($input) {
    const value = parseInt($input.val());
    
    $input.removeClass('fairplay-low fairplay-medium fairplay-high');
    
    if (value < 4) {
      $input.addClass('fairplay-low');
    } else if (value < 7) {
      $input.addClass('fairplay-medium');
    } else {
      $input.addClass('fairplay-high');
    }
  }

  // OPTIMISÉ: Ajout de styles complémentaires pour le responsive
  function addResponsiveStyles() {
    if ($('#responsive-styles').length) {
      $('#responsive-styles').remove();
    }
    
    const responsiveStyles = `
      <style id="responsive-styles">
        /* Styles pour l'indicateur de chargement */
        .loading-overlay {
          position: fixed;
          top: 0;
          left: 0;
          right: 0;
          background: rgba(255,255,255,0.9);
          padding: 12px;
          text-align: center;
          z-index: 1000;
          font-weight: 500;
          box-shadow: 0 2px 5px rgba(0,0,0,0.1);
          border-bottom: 2px solid var(--primary);
        }
        
        .loading-spinner {
          display: inline-block;
          width: 20px;
          height: 20px;
          border: 3px solid rgba(34, 113, 177, 0.2);
          border-radius: 50%;
          border-top-color: var(--primary);
          animation: spin 1s linear infinite;
          vertical-align: middle;
          margin-right: 8px;
        }
        
        @keyframes spin {
          to { transform: rotate(360deg); }
        }
        
        /* Styles pour le bouton retour en haut */
        .back-to-top-btn {
          position: fixed;
          bottom: 20px;
          right: 20px;
          width: 50px;
          height: 50px;
          border-radius: 50%;
          background-color: var(--primary);
          color: white;
          border: none;
          display: flex;
          align-items: center;
          justify-content: center;
          cursor: pointer;
          opacity: 0;
          visibility: hidden;
          transition: var(--transition);
          box-shadow: var(--shadow);
          z-index: 999;
          font-size: 18px;
        }
        
        .back-to-top-btn:hover {
          background-color: var(--primary-hover);
          transform: translateY(-3px);
          box-shadow: var(--shadow-hover);
        }
        
        .back-to-top-btn.show {
          opacity: 1;
          visibility: visible;
        }
        
        /* Amélioration des styles responsifs */
        @media screen and (max-width: ${breakpointMobile}px) {
          .table-container {
            overflow-x: visible;
            margin-bottom: var(--spacing-lg);
            box-shadow: none;
            border: none;
          }
          
          .wp-list-table {
            box-shadow: none;
            border: none;
          }
          
          .score-input-wrapper {
            width: 100%;
            max-width: 120px;
          }
          
          .show-on-mobile {
            display: block !important;
          }
          
          .wp-list-table td {
            position: relative;
          }
          
          /* Mettre en évidence les scores */
          input.score-input, input.fairplay-input {
            font-size: 1.1rem;
            text-align: center;
          }
          
          /* Badge de fairplay */
          .fairplay-badge {
            font-size: 0.7rem;
            background: var(--success-light);
            color: var(--success);
            padding: 2px 6px;
            border-radius: 10px;
            margin-left: 5px;
          }
        }
      </style>
    `;
    
    $('head').append(responsiveStyles);
  }

  // Adaptation dynamique au redimensionnement
  function handleResize() {
    const wasInMobileView = isMobileView;
    isMobileView = window.innerWidth <= breakpointMobile;
    
    // Si on change de mode (mobile->desktop ou desktop->mobile)
    if (wasInMobileView !== isMobileView) {
      // Réinitialiser l'interface pour le nouveau mode
      initResponsiveBehaviors();
    }
  }

  // OPTIMISÉ: Initialiser tous les comportements responsives dans le bon ordre
  function initResponsiveBehaviors() {
    // 1. Ajouter les styles en premier
    addResponsiveStyles();
    
    // 2. Structurer les tableaux
    wrapTablesInContainers();
    addDataLabelsToTables();
    setupResponsiveTables();
    
    // 3. Optimiser l'affichage des informations importantes
    optimizeResponsiveDisplay();
    
    // 4. Améliorer les contrôles de saisie
    if(isMobileView){
    enhanceScoreInputs();
    }
    
    // 5. Ajouter les fonctionnalités interactives
    enhanceFilterSelects();
    addBackToTopButton();
  }

  // Appeler la fonction d'initialisation au chargement de la page
  initResponsiveBehaviors();
  window.initResponsiveBehaviors = initResponsiveBehaviors; // Exposer la fonction pour un appel manuel

  // Écouter les événements de redimensionnement
  $(window).off('resize.responsive').on('resize.responsive', function() {
    handleResize();
  });
  
  // Gestion des onglets
  $('.nav-tab').on('click', function() {
    const tabId = $(this).data('tab');
    
    // Changer l'onglet actif
    $('.nav-tab').removeClass('nav-tab-active');
    $(this).addClass('nav-tab-active');
    
    // Afficher le contenu d'onglet correspondant
    $('.tab').removeClass('active');
    $('#' + tabId).addClass('active');
    
    // Réinitialiser les comportements pour le nouvel onglet affiché
    setTimeout(function() {
      optimizeResponsiveDisplay();
      if (isMobileView) {
        enhanceScoreInputs();
      }

    }, 100);
  });
});

(function(global, $) {
  'use strict';

  // Variables partagées
  const breakpointMobile = 992;
  let isMobileView = window.innerWidth <= breakpointMobile;

  // 2) Déclare toutes tes fonctions...
  function addResponsiveStyles() { /* … */ }
  function wrapTablesInContainers() { /* … */ }
  function addDataLabelsToTables() { /* … */ }
  function setupResponsiveTables() { /* … */ }
  function optimizeResponsiveDisplay() { /* … */ }
  function enhanceScoreInputs() { /* … */ }
  function enhanceFilterSelects() { /* … */ }
  function addBackToTopButton() { /* … */ }
  function handleResize() {
    const wasMobile = isMobileView;
    isMobileView = window.innerWidth <= breakpointMobile;
    if (wasMobile !== isMobileView) {
      initResponsiveBehaviors();
    }
  }

  // 3) Fonction centrale d’initialisation
  function initResponsiveBehaviors() {
    addResponsiveStyles();
    wrapTablesInContainers();
    addDataLabelsToTables();
    setupResponsiveTables();
    optimizeResponsiveDisplay();
    if (isMobileView) enhanceScoreInputs();
    enhanceFilterSelects();
    addBackToTopButton();
  }

  // 4) Expose-la **AVANT** tout appel externe
  global.initResponsiveBehaviors = initResponsiveBehaviors;

  // 5) Tu peux maintenant lancer ton ready et tes listeners
  $(document).ready(function() {
    initResponsiveBehaviors();
    $(window).on('resize.responsive', handleResize);

    // Gestion des onglets
    $('.nav-tab').on('click', function() {
      const tabId = $(this).data('tab');
      $('.nav-tab').removeClass('nav-tab-active');
      $(this).addClass('nav-tab-active');
      $('.tab').removeClass('active');
      $('#' + tabId).addClass('active');

      // Réinitialise juste la partie responsive
      setTimeout(optimizeResponsiveDisplay, 100);
      if (isMobileView) enhanceScoreInputs();
    });
  });

})(window, jQuery);

document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('notifyAfterReload') === 'true') {
    // Effacer le flag pour ne pas répéter la notif à chaque reload
    localStorage.removeItem('notifyAfterReload');

    // Affichage du toast
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Les résultats et le classement ont été mis à jour avec succès.',
        showCloseButton: true,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didClose: () => {
        // Rien de plus à faire : la page est déjà rechargée
        }
    });
    }
});

document.addEventListener('DOMContentLoaded', function () {
    // Sélection de l'onglet actif depuis localStorage ou par défaut
    const activeTabId = localStorage.getItem('activeTabId') || 'actuel';
    
    // Navigation entre les onglets
    const tabLinks = document.querySelectorAll('.nav-tab');
    const tabs = document.querySelectorAll('.tab-content .tab');
    
    // Si les onglets existent, initialiser le système d'onglets
    if (tabLinks.length > 0 && tabs.length > 0) {
        // Fonction pour activer un onglet
        function activateTab(tabId) {
            // Désactiver tous les onglets
            tabLinks.forEach(link => link.classList.remove('nav-tab-active'));
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Activer l'onglet sélectionné
            document.querySelector(`.nav-tab[data-tab="${tabId}"]`)?.classList.add('nav-tab-active');
            document.getElementById(tabId)?.classList.add('active');
            
            // Enregistrer la sélection dans localStorage
            localStorage.setItem('activeTabId', tabId);
        }
        
        // Initialiser avec l'onglet actif
        activateTab(activeTabId);
        
        // Ajouter les événements de clic sur les onglets
        tabLinks.forEach(link => {
            link.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                activateTab(tabId);
            });
        });
    }

    /**
     * Save fairplay points via AJAX
     * @returns {Promise} Promise for chaining calls
     */
    function saveMatchFairplay(matchId, equipeId, tournoiId, fairplayValue) {
        return jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_save_match_fairplay',
                match_id: matchId,
                equipe_id: equipeId,
                tournoi_id: tournoiId,
                fairplay_value: fairplayValue,
            }
        });
    }

    /**
     * Show success message and reload page
     */
    function showSuccessAndReload() {
      // On place un flag pour indiquer qu'on doit notifier après reload
      localStorage.setItem('notifyAfterReload', 'true');
      // On recharge la page
      window.location.reload();
    }


    
    /**
     * Error handler for AJAX calls
     */
    function handleError(err) {
        console.error('Erreur lors de l\'opération:', err);
        Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Un problème est survenu. Veuillez réessayer.'
        });
    }

    /**
     * Update match results and rankings
     */
    function updateResultatsEtClassements(form, is_playoff, tournoiId, pouleId) {
        return new Promise((resolve, reject) => {
            // 1) Save match result
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ajax_save_match_result',
                    match_id: form.elements['match_id'].value,
                    score_eq1: form.elements['score_eq1'].value,
                    score_eq2: form.elements['score_eq2'].value,
                }
            })
            .then(() => {
                // 2) Update rankings
                return jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ajax_update_classement',
                        tournoi_id: tournoiId,
                        poule_id: pouleId,
                    }
                });
            })
            .then(() => {
                // 3) Update fictitious matches
                return jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ajax_update_match_fictif',
                        tournoi_id: tournoiId
                    }
                });
            })
            .then(() => {
                // 4) For playoffs, check if all matches are played
                if (is_playoff && pouleId) {
                    return jQuery.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'check_all_matches_played',
                            poule_id: pouleId,
                            tournoi_id: tournoiId
                        }
                    }).then(response => {
                        if (response.success && response.data.all_matches_played) {
                            updatePouleIsValid(form);
                        }
                    });
                }
                return Promise.resolve();
            })
            .then(resolve)
            .catch(reject);
        });
    }

    /**
     * Similar to updateResultatsEtClassements but for finished matches
     */
    function updateResultatsEtClassementsTermine(form, is_playoff, tournoiId, pouleId) {
        // Reuse the same implementation since the flow is identical
        return updateResultatsEtClassements(form, is_playoff, tournoiId, pouleId);
    }

    /**
     * Mark a pool as valid
     */
    function updatePouleIsValid(form) {
        const pouleId = form.elements['poule_id'] ? form.elements['poule_id'].value : null;
        if (!pouleId) return Promise.reject('No poule ID found');

        return jQuery.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'update_isValid',
                poule_id: pouleId,
                security: '<?php echo wp_create_nonce("update_isValid_nonce"); ?>'
            }
        }).catch(() => {
            alert('Erreur de connexion pour la validation de la poule.');
        });
    }

    // Handle form submissions for current matches
    document.querySelectorAll('.submit-score').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Formulaire soumis');

            const score_eq1 = form.elements['score_eq1'].value;
            const score_eq2 = form.elements['score_eq2'].value;
            const tournoi_id = form.elements['tournoi_id'].value;
            const matchId = form.elements['match_id'].value;
            const pouleId = form.elements['poule_id'] ? form.elements['poule_id'].value : null;
            const is_playoff = form.elements['is_playoff'] ? 
                (form.elements['is_playoff'].value === "1" || 
                form.elements['is_playoff'].value.toLowerCase() === "true") : false;

            // Block draw results for playoff matches
            if (is_playoff && score_eq1 === score_eq2) {
                Swal.fire({
                    title: 'Match de playoff avec égalité',
                    text: 'Attention ! Dans un match de playoff, un vainqueur est obligatoire. Veuillez saisir des scores différents.',
                    icon: 'error',
                    confirmButtonText: 'Modifier les scores'
                });
                return;
            }

            // Save fairplay data
            console.log('Enregistrement des fairplay...');
            const fairplayInputs = form.querySelectorAll('.fairplay-input');
            console.log('Nombre d\'inputs fairplay trouvés:', fairplayInputs.length);

            // If no fairplay inputs found in form, search by match ID
            let fairplayToProcess = fairplayInputs;
            if (fairplayInputs.length === 0) {
                console.log('Tentative de récupération des inputs fairplay par match ID');
                fairplayToProcess = document.querySelectorAll(`.fairplay-input[data-match-id="${matchId}"]`);
                console.log('Inputs fairplay trouvés par match ID:', fairplayToProcess.length);
            }

            // Create array for AJAX calls
            const ajaxCalls = [];

            // Process each fairplay input
            fairplayToProcess.forEach(input => {
                console.log('Traitement input fairplay:', input);
                
                // Determine value
                let val = '0';
                if (input.value !== undefined && input.value !== null && input.value.trim() !== '') {
                    val = input.value.trim();
                }
                console.log('Valeur fairplay à utiliser:', val);
                
                // Check that data attributes are present
                if (!input.dataset.matchId || !input.dataset.equipeId || !input.dataset.tournoiId) {
                    console.error('Attributs data manquants:', input.dataset);
                    return; // Skip this input
                }
                
                console.log('Enregistrement fairplay:', {
                    matchId: input.dataset.matchId,
                    equipeId: input.dataset.equipeId,
                    tournoiId: input.dataset.tournoiId,
                    valeur: val
                });
                
                // Add AJAX call
                ajaxCalls.push(saveMatchFairplay(
                    input.dataset.matchId,
                    input.dataset.equipeId,
                    input.dataset.tournoiId,
                    val
                ));
            });

            // If no fairplay inputs, continue with updating results
            if (ajaxCalls.length === 0) {
                console.log('Aucun fairplay à enregistrer, mise à jour directe des résultats');
                updateResultatsEtClassements(form, is_playoff, tournoi_id, pouleId)
                    .then(() => showSuccessAndReload())
                    .catch(err => handleError(err));
                return;
            }

            // When all fairplay scores are saved, update results & rankings
            Promise.all(ajaxCalls)
                .then(() => {
                    console.log('Tous les fairplay enregistrés avec succès');
                    return updateResultatsEtClassements(form, is_playoff, tournoi_id, pouleId);
                })
                .then(() => showSuccessAndReload())
                .catch(err => handleError(err));
        });
    });

    // Handle form submissions for finished matches
    document.querySelectorAll('.submit-score-termine').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            console.log('Formulaire "score terminé" soumis');

            const score_eq1 = form.elements['score_eq1'].value;
            const score_eq2 = form.elements['score_eq2'].value;
            const tournoi_id = form.elements['tournoi_id'].value;
            const matchId = form.elements['match_id'].value;
            const pouleId = form.elements['poule_id'] ? form.elements['poule_id'].value : null;
            const is_playoff = form.elements['is_playoff'] ?
                (form.elements['is_playoff'].value === "1" || 
                form.elements['is_playoff'].value.toLowerCase() === "true") : false;

            // 1) Block draw results for playoff matches
            if (is_playoff && score_eq1 === score_eq2) {
                Swal.fire({
                    title: 'Égalité interdite en playoff',
                    text: "Dans un match de playoff, un vainqueur est obligatoire. Veuillez modifier les scores.",
                    icon: 'error',
                    confirmButtonText: 'Modifier les scores'
                });
                return;
            }

            // 2) Final confirmation
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "ATTENTION : Vous allez soumettre de nouveaux scores.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, je suis sûr !',
                cancelButtonText: 'Annuler'
            }).then(result => {
                if (!result.isConfirmed) return;

                console.log('Confirmation reçue, traitement des fairplay...');

                // 3) Get fairplay inputs
                let fairplayInputs = form.querySelectorAll('.fairplay-input');
                console.log('Nombre d\'inputs fairplay trouvés dans le formulaire :', fairplayInputs.length);

                // If no fairplay inputs found, search via match ID
                if (fairplayInputs.length === 0) {
                    fairplayInputs = document.querySelectorAll(`.fairplay-input[data-match-id="${matchId}"]`);
                    console.log('Inputs fairplay trouvés par match ID :', fairplayInputs.length);
                }

                const ajaxCalls = [];

                fairplayInputs.forEach(input => {
                    let val = '0';
                    if (input.value !== undefined && input.value !== null && input.value.trim() !== '') {
                        val = input.value.trim();
                    }
                    console.log('Valeur fairplay :', val);

                    if (!input.dataset.matchId || !input.dataset.equipeId || !input.dataset.tournoiId) {
                        console.error('Attributs data manquants pour un input fairplay :', input.dataset);
                        return;
                    }

                    ajaxCalls.push(saveMatchFairplay(
                        input.dataset.matchId,
                        input.dataset.equipeId,
                        input.dataset.tournoiId,
                        val
                    ));
                });

                // 4) Chain actions
                const nextStep = ajaxCalls.length === 0
                    ? Promise.resolve()
                    : Promise.all(ajaxCalls);

                nextStep
                    .then(() => updateResultatsEtClassementsTermine(form, is_playoff, tournoi_id, pouleId))
                    .then(() => showSuccessAndReload())
                    .catch(err => handleError(err));
            });
        });
    });
});

// Pagination and sorting variables
let allMatchesActuels = [];
let allMatchesTermines = [];
let currentPageActuel = 1;
let currentPageTermine = 1;
const matchsPerPage = 10;

// Sorting state
const sortState = {};  // column -> true (asc) / false (desc)
const sortOrder = [];  // list of columns in order of application

// Get fairplay setting from PHP
const tournoi_isFairplay = document.currentScript.dataset.isFairplay === '1';

// Initialize sorting, pagination and filters after DOM content is loaded
document.addEventListener('DOMContentLoaded', function () {
    // Get match rows
    const actuelContainer = document.querySelector("#actuel tbody");
    const finiContainer = document.querySelector("#fini tbody");

    if (!actuelContainer || !finiContainer) {
        console.warn("Match containers not found");
        return;
    }

    allMatchesActuels = Array.from(actuelContainer.querySelectorAll("tr"));
    allMatchesTermines = Array.from(finiContainer.querySelectorAll("tr"));

    // Restore pagination state
    const storedPageActuel = localStorage.getItem('currentPageActuel');
    const storedPageTermine = localStorage.getItem('currentPageTermine');
    currentPageActuel = storedPageActuel ? parseInt(storedPageActuel) : 1;
    currentPageTermine = storedPageTermine ? parseInt(storedPageTermine) : 1;

    // Détection dynamique des types de colonnes
    const hasFairplay = document.querySelector('.fairplay-column') !== null;

    if (!hasFairplay){
        sortState[5] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(6);
        trier(6);  // Appliquer un tri initial

        sortState[7] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(8);
        trier(8);  // Appliquer un tri initial
    }else{
        sortState[7] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(8);
        trier(8);  // Appliquer un tri initial

        sortState[9] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(10);
        trier(10);  // Appliquer un tri initial 
    }

    updateArrows();
    showPageActuel(currentPageActuel);
    showPageTermine(currentPageTermine);

    // Save pagination state when submitting forms
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            localStorage.setItem('currentPageActuel', currentPageActuel);
            localStorage.setItem('currentPageTermine', currentPageTermine);
        });
    });
    
    // Initialize Select2 for team filters
    if (typeof $ !== 'undefined' && typeof $.fn.select2 !== 'undefined') {
        $('#equipes_id').select2({
            placeholder: document.getElementById('equipes_id').dataset.placeholder || "Toutes les équipes",
            minimumInputLength: 0,
            allowClear: true
        });
    }
});


/**
 * Fonction améliorée pour trier à partir d'un en-tête
 */
function trierFromHeader(th) {
    if (!th) return;
    
    // Obtenir l'index réel de la colonne
    const columnIndex = th.cellIndex;
    
    trier(columnIndex);
}

function compareTimeRows(a, b, columnIndex) {
    const getTimeOfDay = (text) => {
        const m = text.match(/\d{2}\/\d{2}\/\d{4} (\d{2}):(\d{2})/);
        if (!m) return 0;
        const [, , , hour, minute] = m;
        return parseInt(hour, 10)*60 + parseInt(minute, 10);
    };
    const tA = getTimeOfDay(a.cells[columnIndex].textContent);
    const tB = getTimeOfDay(b.cells[columnIndex].textContent);
    const dir = sortState[columnIndex] ? 1 : -1;
    return (tA - tB) * dir;
}

function trier(columnIndex) {
    // Reset other sorts
    Object.keys(sortState).forEach(k => {
        if (parseInt(k,10) !== columnIndex) delete sortState[k];
    });
    // Toggle direction
    sortState[columnIndex] = !sortState[columnIndex];

    // Détection de la colonne date+heure (ici on reprend votre logique)
    const hasFairplay = document.querySelector('.fairplay-column') !== null;
    const isDateColumn = columnIndex === (hasFairplay ? 10 : 8);

    try {
        if (isDateColumn) {
            // 1) tri secondaire sur la date complète
            allMatchesActuels.sort((a, b) => compareRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareRows(a, b, columnIndex));
            // 2) tri principal sur l'heure seule
            allMatchesActuels.sort((a, b) => compareTimeRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareTimeRows(a, b, columnIndex));
        } else {
            // tri standard
            allMatchesActuels.sort((a, b) => compareRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareRows(a, b, columnIndex));
        }
    } catch (e) {
        console.error('Erreur dans trier():', e);
    }

    // mise à jour de l’affichage
    showPageActuel(currentPageActuel);
    showPageTermine(currentPageTermine);
    updateArrows();
}
/**
 * Show a specific page of current matches
 */
function showPageActuel(pageNumber) {
    if (!pageNumber || pageNumber < 1) pageNumber = 1;
    
    currentPageActuel = pageNumber;
    localStorage.setItem('currentPageActuel', currentPageActuel);
    
    const start = (pageNumber - 1) * matchsPerPage;
    const end = start + matchsPerPage;
    const totalPages = Math.ceil(allMatchesActuels.length / matchsPerPage);

    const visibleRows = allMatchesActuels.slice(start, end);
    const actuelContainer = document.querySelector("#actuel tbody");
    
    if (!actuelContainer) return;
    
    actuelContainer.innerHTML = "";
    visibleRows.forEach(row => actuelContainer.appendChild(row));

    updatePagination(totalPages, pageNumber, 'actuel');
    window.initResponsiveBehaviors(); // Reinitialize responsive behaviors
}

/**
 * Show a specific page of finished matches
 */
function showPageTermine(pageNumber) {
    if (!pageNumber || pageNumber < 1) pageNumber = 1;
    
    currentPageTermine = pageNumber;
    localStorage.setItem('currentPageTermine', currentPageTermine);
    
    const start = (pageNumber - 1) * matchsPerPage;
    const end = start + matchsPerPage;
    const totalPages = Math.ceil(allMatchesTermines.length / matchsPerPage);

    const visibleRows = allMatchesTermines.slice(start, end);
    const finiContainer = document.querySelector("#fini tbody");
    
    if (!finiContainer) return;
    
    finiContainer.innerHTML = "";
    visibleRows.forEach(row => finiContainer.appendChild(row));
    updatePagination(totalPages, pageNumber, 'fini');
    
    window.initResponsiveBehaviors(); // Reinitialize responsive behaviors
}

/**
 * Update pagination controls
 */
function updatePagination(totalPages, pageNumber, tab) {
    const paginationContainer = document.getElementById(`pagination-${tab}`);
    if (!paginationContainer) return;
    
    const maxVisibleButtons = 3;
    paginationContainer.innerHTML = '';

    if (totalPages <= 1) return;

    // Previous button
    const prevArrow = document.createElement('button');
    prevArrow.textContent = '«';
    prevArrow.disabled = pageNumber <= 1;
    prevArrow.onclick = () => {
        if (tab === 'actuel') showPageActuel(pageNumber - 1);
        else showPageTermine(pageNumber - 1);
    };
    paginationContainer.appendChild(prevArrow);

    // Page buttons
    const startPage = Math.max(1, pageNumber - Math.floor(maxVisibleButtons / 2));
    const endPage = Math.min(totalPages, startPage + maxVisibleButtons - 1);

    for (let i = startPage; i <= endPage; i++) {
        const button = document.createElement('button');
        button.textContent = i;
        button.classList.add('pagination-button');
        if (i === pageNumber) button.classList.add('current');
        button.onclick = () => {
            if (tab === 'actuel') showPageActuel(i);
            else showPageTermine(i);
        };
        paginationContainer.appendChild(button);
    }

    // Next button
    const nextArrow = document.createElement('button');
    nextArrow.textContent = '»';
    nextArrow.disabled = pageNumber >= totalPages;
    nextArrow.onclick = () => {
        if (tab === 'actuel') showPageActuel(pageNumber + 1);
        else showPageTermine(pageNumber + 1);
    };
    paginationContainer.appendChild(nextArrow);
}
/**
 * Compare two table rows for sorting - Version corrigée avec détection dynamique des colonnes
 */
function compareRows(a, b, columnIndex) {
    const cellA = a.cells[columnIndex], cellB = b.cells[columnIndex];
    const textA = cellA.textContent.trim();
    const textB = cellB.textContent.trim();

    // 1) Gérer en priorité les "N/A" : toujours les envoyer en fin de tri
    if (textA === "N/A" && textB !== "N/A") return 1;
    if (textB === "N/A" && textA !== "N/A") return -1;

    // 2) Détection dynamique du type de colonne
    const hasFairplay = document.querySelector('.fairplay-column') !== null;
    const isDateColumn = (columnIndex === (hasFairplay ? 10 : 8)) 
                       || /\d{2}\/\d{2}\/\d{4}/.test(textA);
    const isTerrainColumn = cellA.textContent.includes('Terrain') ||
                             columnIndex === (hasFairplay ? 8 : 6);

    let valA, valB;

    if (isDateColumn) {
        const parseDateFr = (t) => {
            const m = t.match(/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2})$/);
            if (!m) return null;
            const [, dd, mm, yyyy, hh, min] = m;
            return new Date(`${yyyy}-${mm}-${dd}T${hh}:${min}`);
        };
        const dA = parseDateFr(textA), dB = parseDateFr(textB);
        if (!dA && !dB) return 0;
        if (!dA) return sortState[columnIndex] ? 1 : -1;
        if (!dB) return sortState[columnIndex] ? -1 : 1;
        valA = dA.getTime(); valB = dB.getTime();
    }
    else if (isTerrainColumn) {
        const nA = textA.match(/\d+/), nB = textB.match(/\d+/);
        if (nA && nB) {
            valA = +nA[0]; valB = +nB[0];
        } else {
            valA = textA.toLowerCase();
            valB = textB.toLowerCase();
        }
    }
    else {
        valA = textA.toLowerCase();
        valB = textB.toLowerCase();
    }

    const dir = sortState[columnIndex] ? 1 : -1;
    if (valA < valB) return -1 * dir;
    if (valA > valB) return 1 * dir;
    return 0;
}



/**
 * Update sort arrow indicators
 */
function updateArrows() {
    const arrows = document.querySelectorAll("th i.tri");
    if (!arrows.length) return;

    arrows.forEach(arrow => {
        const th = arrow.closest("th");
        if (!th) return;
        
        const colIndex = th.cellIndex;
        
        if (sortState.hasOwnProperty(colIndex)) {
            th.classList.add("active-sort");
            arrow.style.color = "green";
            arrow.style.opacity = "1";
            arrow.style.transform = sortState[colIndex] ? "rotate(90deg)" : "rotate(-90deg)";
        } else {
            th.classList.remove("active-sort");
            arrow.style.color = "#000";
            arrow.style.transform = "rotate(0deg)";
            arrow.style.opacity = "0.3";
        }
    });
}

</script>
