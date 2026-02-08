<?php
$user_role = HoplaCup_Roles_Manager::get_user_hoplacup_role_type();
$is_gestionnaire = ($user_role === 'gestionnaire');
$is_archived = isset($_GET['archived']) ? intval($_GET['archived']) : 0;

// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur') && !current_user_can('hoplacup_gestionnaire')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}


$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$current_step = isset($_GET['configstep']) ? intval($_GET['configstep']) : 1;

$selected_poule_id = isset($_GET['poules_id']) ? intval($_GET['poules_id']) : null;
$selected_terrain_id = isset($_GET['terrains_id']) ? intval($_GET['terrains_id']) : null;
$selected_phase_id = isset($_GET['phases_id']) ? intval($_GET['phases_id']) : null;
$selected_equipe_id = isset($_GET['equipes_id']) ? intval($_GET['equipes_id']) : 'all';
$phase_init_query = $wpdb->prepare("SELECT ID FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1", $tournoi_id);
$phase_init_ID = $wpdb->get_var($phase_init_query);
$selected_team_name = "Tous les équipes"; // Default value
if (isset($_GET['equipes_id']) && $_GET['equipes_id'] !== "all") {
    foreach ($equipes_filters as $equipe) {
        if ($equipe->ID == $_GET['equipes_id']) {
            $selected_team_name = $equipe->Nom;
            break;
        }
    }
}
?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

<div class="container-wrap">
    <!-- Navigation par étapes -->
    <div class="navbar-etapes">
        <div class="titre">
            <div class="titre-content">
                <h1>
                    <span class="nom-tournoi"><?= esc_html( $tournoi_name ) ?></span>
                    
                    <!-- Bouton INFO à droite -->
                    <div class="info-header">
                        <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id. ($is_archived ? '&archived=1' : ''))) ?>"
                        class="info-button"
                        data-tooltip="Retour à l'accueil">
                            <i class="fa-solid fa-info-circle"></i>
                        </a>
                    </div>
                </h1>
            </div>
        </div>

        <div class="navbar-list">
            <!-- 1) Rangée des titres -->
            <div class="titles-row">
                <!-- Titre CONFIGURATION -->
                <div class="section-title config-section">
                    <i class="fa-solid fa-cogs"></i>
                    Configuration
                    <span class="section-progress">
                        <?php 
                            $config_completed = 0;
                            if ($current_step > 1) $config_completed++;
                            if ($current_step > 2) $config_completed++;
                            if ($current_step > 3) $config_completed++;
                            echo $config_completed . "/3";
                        ?>
                    </span>
                </div>

                <!-- Titre GESTION -->
                <div class="section-title management-section">
                    <i class="fa-solid fa-tasks"></i>
                    Gestion
                    <span class="section-progress">
                        <?php 
                            $management_completed = 0;
                            if ($current_step > 4) $management_completed++;
                            if ($current_step > 5) $management_completed++;
                            echo $management_completed . "/2";
                        ?>
                    </span>
                </div>
            </div>

            <!-- 2) Rangée des boutons – il y a maintenant un wrapper .steps-groups -->
            <div class="all-steps-container">
                <div class="steps-groups">
                    <!-- Groupe "CONFIGURATION" -->
                    <div class="config-steps-group">
                        <!-- Paramétrage -->
                        <div class="step-item <?= ($current_step == 1) ? 'active' : ''; ?> <?= ($current_step > 1) ? 'completed' : ''; ?>">
                            <?php if ($is_gestionnaire || $is_archived): ?>
                                <a href="#" class="restricted-access" data-step="Paramétrage" data-tooltip="Configuration initiale du tournoi">
                                    <i class="fa-solid fa-cog"></i>
                                    <span>Paramétrage</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=1&club_id=0&division_id=0&pays_nom=0&ville_nom=0&pages=1')) ?>"
                                data-tooltip="Configuration initiale du tournoi">
                                    <i class="fa-solid fa-cog"></i>
                                    <span>Paramétrage</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($current_step == 1): ?>
                                <div class="step-badge">ACTUEL</div>
                            <?php endif; ?>
                        </div>

                        <!-- Configuration (structure & règles) -->
                        <div class="step-item <?= ($current_step == 2) ? 'active' : ''; ?> <?= ($current_step > 2) ? 'completed' : ''; ?>">
                            <?php if ($is_gestionnaire || $is_archived): ?>
                                <a href="#" class="restricted-access" data-step="Configuration" data-tooltip="Structure et règles du tournoi">
                                    <i class="fa-solid fa-sliders"></i>
                                    <span>Configuration</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=2&phaseId=' . $phase_init_ID . '')) ?>"
                                data-tooltip="Structure et règles du tournoi">
                                    <i class="fa-solid fa-sliders"></i>
                                    <span>Configuration</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($current_step == 2): ?>
                                <div class="step-badge">ACTUEL</div>
                            <?php endif; ?>
                        </div>

                        <!-- Planification -->
                        <div class="step-item <?= ($current_step == 3) ? 'active' : ''; ?> <?= ($current_step > 3) ? 'completed' : ''; ?> <?= $is_gestionnaire || $is_archived ? 'disabled' : ''; ?>">
                            <?php if ($is_gestionnaire || $is_archived): ?>
                                <a href="#" class="restricted-access" data-step="Planification" data-tooltip="Accès restreint pour votre rôle">
                                    <i class="fa-solid fa-calendar-alt"></i>
                                    <span>Planification</span>
                                </a>
                            <?php else: ?>
                                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=3')) ?>"
                                data-tooltip="Programmation des matchs et calendrier">
                                    <i class="fa-solid fa-calendar-alt"></i>
                                    <span>Planification</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($current_step == 3): ?>
                                <div class="step-badge">ACTUEL</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Groupe "GESTION" -->
                    <div class="management-steps-group">
                        <!-- Gestion -->
                        <div class="step-item <?= ($current_step == 4) ? 'active' : ''; ?> <?= ($current_step > 4) ? 'completed' : ''; ?>">
                            <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=4' . ($is_archived ? '&archived=1' : ''))) ?>"
                            data-tooltip="Organisation et suivi du tournoi">
                                <i class="fa-solid fa-clipboard-list"></i>
                                <span>Gestion</span>
                            </a>
                            <?php if ($current_step == 4): ?>
                                <div class="step-badge">ACTUEL</div>
                            <?php endif; ?>
                        </div>

                        <!-- Classements -->
                        <div class="step-item <?= ($current_step == 5) ? 'active' : ''; ?>">
                            <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=5' . ($is_archived ? '&archived=1' : ''))) ?>"
                            data-tooltip="Résultats finaux et podium">
                                <i class="fa-solid fa-trophy"></i>
                                <span>Classements</span>
                            </a>
                            <?php if ($current_step == 5): ?>
                                <div class="step-badge">ACTUEL</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="wrap">
    <!-- Tabs and Filters Container -->
        <div class="tabs-filters-container">

            <!-- Tabs -->
            <h2 class="nav-tab-wrapper">
                <a href="#actuel" class="nav-tab nav-tab-active">
                    <i class="fa-solid fa-list"></i> Matchs
                </a>
                <a href="#fini" class="nav-tab">
                    <i class="fa-solid fa-check-circle"></i> Matchs terminés
                </a>
                <a href="#poule" class="nav-tab" id="classement-tab">
                    <i class="fa-solid fa-table-list"></i> Classement par Poule
                </a>
            </h2>


            <!-- Filters -->
            <div class="filters">
                <form method="GET" action="">
                    <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>">
                    <input type="hidden" name="view" value="<?php echo esc_attr($_GET['view']); ?>">
                    <input type="hidden" name="subview" value="<?php echo esc_attr($_GET['subview']); ?>">
                    <input type="hidden" name="id" value="<?php echo esc_attr($_GET['id']); ?>">
                    <input type="hidden" name="configstep" value="<?php echo esc_attr($_GET['configstep']); ?>">
                    
                    <!-- Sélection des phases -->
                    <select name="phases_id" id="phases_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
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
                    <select name="poules_id" id="poules_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
                        <option value="all">Toutes les poules</option>
                        <?php foreach ($poules as $poule): ?>
                            <option value="<?php echo esc_attr($poule->id); ?>" <?php echo ($poule_filter && $poule->id == $poule_filter) ? 'selected' : ''; ?>>
                                <?php echo esc_html($poule->Nom); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Sélection des terrains -->
                    <select name="terrains_id" id="terrains_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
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
                            // Si le tournoi est archivé ou qu'une seule équipe est définie, désactivation des champs
                            $disabled = ($is_archived || !$has_equipe1 || !$has_equipe2) ? 'disabled' : '';

                            $score_eq1_disabled = $disabled;
                            $score_eq2_disabled = $disabled;
                            $fairplay_eq1_disabled = $disabled;
                            $fairplay_eq2_disabled = $disabled;
                            $button_disabled = $disabled;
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
                                    <td><input type="number" name="score_eq1" value="<?= esc_attr($match->score_eq1 ?? 0) ?>" class="score-input" <?= $score_eq1_disabled ?> min="0" max="100"></td>
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                name="fairplay_eq1"
                                                class="fairplay-input"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe1) ?>"
                                                data-tournoi-id="<?= esc_attr($match->tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e1 ?? 0) ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);" <?= $fairplay_eq1_disabled ?>
                                                min="0" max="10">
                                        </td>
                                    <?php endif;?>
                                    <td>
                                        <img src="<?= esc_url(!empty($match->logo2) ? $match->logo2 : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'); ?>" alt="Logo équipe 2">
                                        <p><?= esc_html($match->equipe2 ?? $match->poule_origin_nom2 . ' ' . $match->classement_origin2 . ($match->classement_origin2 == 1 ? 'er' : 'eme')) ?></p>
                                    </td>
                                    <td><input type="number" name="score_eq2" value="<?= esc_attr($match->score_eq2 ?? 0) ?>" class="score-input" <?= $score_eq2_disabled ?> min="0" max="100"></td>
                                    <input type="hidden" name="tournoi_id" value="<?= esc_attr($match->tournoi_id) ?>">
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                name="fairplay_eq2"
                                                class="fairplay-input"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe2) ?>"
                                                data-tournoi-id="<?= esc_attr($match->tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e2 ?? 0) ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);" <?= $fairplay_eq2_disabled ?>
                                                min="0" max="10">
                                        </td>
                                    <?php endif;?>

                                    <td>
                                        <input type="hidden" name="action" value="save_match_result">
                                        <input type="hidden" name="match_id" value="<?= esc_attr($match->id) ?>">
                                        <button type="submit" class="action-btn" name="save_resultat"
                                                class="button button-primary" <?= $button_disabled ?>>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </form>
                                <?php
                                    // Initialisation systématique
                                    $formatted_datetime = 'N/A';

                                    if ($match->horaire_depart !== null && $match->horaire_depart !== '') {
                                        $date = new DateTime($match->horaire_depart);
                                        $formatted_datetime = $date->format('d/m/Y H:i');
                                    }
                                ?>
                                </td>
                                <td><?= esc_html($match->nom_phase ?? 'N/A') ?></td>
                                <td><?= esc_html($match->terrain ?? 'N/A') ?></td>
                                <td><?= esc_html($match->poule ?? 'N/A') ?></td>
                                <td><?= esc_html($formatted_datetime) ?></td>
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
                                    <td>
                                        <input type="number" name="score_eq1" value="<?= esc_attr($match->score_eq1 ?? 0) ?>" class="score-input"
                                        <?= ($match->valide == '1' || $is_archived) ? 'disabled' : ''; ?> min="0" max="100">
                                    </td>
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                name="fairplay_eq1"
                                                class="fairplay-input"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe1) ?>"
                                                data-tournoi-id="<?= esc_attr($match->tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e1) ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);"
                                                <?= ($match->valide == '1' || $is_archived) ? 'disabled' : ''; ?>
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
                                    <td>
                                        <input type="number" name="score_eq2" value="<?= esc_attr($match->score_eq2 ?? 0) ?>" class="score-input"
                                        <?= ($match->valide == '1' || $is_archived) ? 'disabled' : ''; ?> min="0" max="100">

                                    </td>
                                    <?php if ($tournoi_isFairplay): ?>
                                        <td>
                                            <input type="number"
                                                name="fairplay_eq2"
                                                class="fairplay-input"
                                                data-match-id="<?= esc_attr($match->id) ?>"
                                                data-equipe-id="<?= esc_attr($match->id_equipe2) ?>"
                                                data-tournoi-id="<?= esc_attr($match->tournoi_id) ?>"
                                                value="<?= esc_attr($match->fairplay_e2) ?>"
                                                style="width: 50px;color: var(--success);background-color: var(--success-light);"
                                                <?= ($match->valide == '1' || $is_archived) ? 'disabled' : ''; ?>
                                                min="0" max="10">
                                        </td>
                                    <?php endif;?>
                                    <td>
                                        <input type="hidden" name="action" value="save_match_result">
                                        <input type="hidden" name="match_id" value="<?= esc_attr($match->id) ?>">
                                        <input type="hidden" name="tournoi_id" value="<?= esc_attr($match->tournoi_id) ?>">
                                        <button type="submit" class="action-btn button-primary" name="save_resultat" 
                                        <?= ($match->valide == '1' || $is_archived) ? 'disabled' : ''; ?>>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                    </td>
                                </form>
                                <?php
                                // Initialisation systématique
                                $formatted_datetime = 'N/A';
                                
                                if ($match->horaire_depart !== null && $match->horaire_depart !== '') {
                                    $date = new DateTime($match->horaire_depart);
                                    $formatted_datetime = $date->format('d/m/Y H:i');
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

            <div id="poule" class="tab">
                <?php if (!empty($grouped_phases)): ?>
                    <?php if (!empty($grouped_phases)): ?>
                        <ul class="phases-timeline">
                            <?php 
                            $total_phases = count($grouped_phases);
                            $current_phase_index = 0; // À définir selon votre logique métier
                            
                            foreach ($grouped_phases as $index => $phase): 
                                $is_completed = false; // À définir selon votre logique métier
                                $is_active = ($current_phase_index === $index);
                                
                                // Définir l'icône selon le type de phase
                                $icon = $phase['type'] == 'playoff' ? '🏅' : '🎮';
                                
                                // Si c'est la phase finale, utiliser une icône de trophée
                                if ($index === $total_phases - 1) {
                                    $icon = '🏆';
                                }
                            ?>
                                <li class="timeline-item <?php echo $is_completed ? 'completed' : ''; ?> <?php echo $is_active ? 'active' : ''; ?>" 
                                    data-phase-id="<?php echo esc_attr($phase['id']); ?>">
                                    <div class="timeline-dot" data-icon="<?php echo $icon; ?>"></div>
                                    <div class="timeline-text">
                                        <div class="timeline-label"><?php echo esc_html($phase['nom']); ?></div>
                                        <?php if ($phase['date_debut']): ?>
                                            <div class="timeline-date">
                                                <span class="timeline-date-icon">📅</span>
                                                <?= date('d/m/Y', strtotime($phase['date_debut'])); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
    

                    <?php endif; ?>
                <?php foreach ($grouped_phases as $phase): ?>

                <div class="phase-container">
                    <div class="phase-header">
            <h2><?php echo esc_html($phase['nom']); ?></h2>
            <div class="phase-info">
                <span class="phase-type <?php echo $phase['type'] == 'playoff' ? 'phase-type-playoff' : 'phase-type-poule'; ?>">
                    <?php echo $phase['type'] == 'playoff' ? 'Playoff' : 'Phase de poule'; ?>
                </span>
                <?php if ($phase['date_debut'] && $phase['date_fin']): ?>
                    <span class="phase-date">
                        <?php echo date('d/m/Y', strtotime($phase['date_debut'])); ?> <?php echo date('H:i', strtotime($phase['date_debut'])); ?>  - <?php echo date('d/m/Y', strtotime($phase['date_fin'])); ?> <?php echo date('H:i', strtotime($phase['date_fin'])); ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="poules-container">
            <?php foreach ($phase['poules'] as $poule_id => $poule): ?>
                <div class="poule">
                    <div class="poule-header <?php echo ($poule['Type'] == 'Classement') ? 'classement' : ''; ?>">
                        <h3><?php echo esc_html($poule['nom']); ?></h3>
                        <div class="poule-header-right">
                            <?php if ($poule['Type'] == 'Classement'): ?>
                                <span class="poule-type poule-type-classement">Match de classement</span>
                            <?php endif; ?>
                            <?php if ($poule['Valide'] == 1): ?>
                                <span class="poule-valide" data-tooltip="Tous les matchs ont été joués et validés">Validé</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="poule-content">
                        <?php if (isset($poule['all_matches_played']) && !$poule['all_matches_played'] && $poule['Valide'] != 1): ?>
                            <div class="poule-incomplete">
                                Tous les matchs n'ont pas encore été joués
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($poule['equipes'])): ?>
                            <div class="equipes-table-container">
                                <table class="equipes-table">
                                    <thead>
                                        <tr>
                                            <th width="10%">Pos.</th>
                                            <th width="40%">Équipe</th>
                                            <th width="10%" data-tooltip="Matchs joués">J</th>
                                            <th width="10%" data-tooltip="Points">Pts</th>
                                            <th width="10%" data-tooltip="Goal Average">GA</th>
                                            <th width="10%" data-tooltip="Buts Pour">BP</th>
                                            <th width="10%" data-tooltip="Buts Contre">BC</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($poule['equipes'] as $position => $equipe): ?>
                                            <tr class="position-<?php echo ($position + 1); ?>">
                                                <?php $rank = $position + 1?>
                                                <td><?php if($poule['Type'] == 'Classement' || $poule['Type'] == 'Match'){echo esc_html($rank == 1 ? 'V' : 'P');}else{echo esc_html($rank); } ?></td>
                                                <td><?php echo esc_html($equipe['equipe_nom']); ?></td>
                                                <td><?php echo esc_html($equipe['Matchs'] ?? 0); ?></td>
                                                <td>
                                                    <span class="stats-badge points-badge">
                                                        <?php echo esc_html($equipe['points'] ?? 0); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $ga = $equipe['goal_average'] ?? 0;
                                                    $ga_class = $ga > 0 ? 'ga-positive' : ($ga < 0 ? 'ga-negative' : 'ga-neutral');
                                                    ?>
                                                    <span class="stats-badge <?php echo $ga_class; ?>">
                                                        <?php echo $ga > 0 ? '+' . esc_html($ga) : esc_html($ga); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo esc_html($equipe['buts_marques'] ?? 0); ?></td>
                                                <td><?php echo esc_html($equipe['buts_encaisses'] ?? 0); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>Aucune équipe dans cette poule.</p>
                        <?php endif; ?>
                    </div>
            
                    <div class="poule-actions">
                        <?php if (!$is_archived && $poule['Type'] != 'Classement'): ?>
                            <?php if (isset($poule['all_matches_played']) && $poule['all_matches_played'] && $poule['Valide'] != 1): ?>
                                <button class="btn all-matches-played-btn" 
                                        id="validate-poule-<?php echo esc_attr($poule_id); ?>"
                                        data-poule-id="<?php echo esc_attr($poule_id); ?>">
                                    Valider la poule
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!$is_archived && $poule['Valide'] == 1): ?>
                            <button class="btn all-matches-played-btn-unvalidated"
                                    id="unvalidate-poule-<?php echo esc_attr($poule_id); ?>"
                                    data-poule-unvalid-id="<?php echo esc_attr($poule_id); ?>">
                                Annuler la validation
                            </button>
                        <?php endif; ?>
                    </div>
                    
                </div>
            <?php endforeach; ?>
        </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="no-data-message">
            <p>Aucune poule trouvée pour ce tournoi.</p>
        </div>
    <?php endif; ?>
</div>
    </div>
</div>

<script>
    const tournoiId = <?= json_encode($tournoi_id) ?>;
    document.addEventListener('DOMContentLoaded', function() {
        // Gestionnaire pour les liens avec accès restreint
        document.querySelectorAll('.restricted-access').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                const stepName = this.getAttribute('data-step');

                <?php
                // Déterminez dynamiquement le message selon le rôle
                $restriction_message = $is_gestionnaire
                    ? "Cette section est réservée aux administrateurs du tournoi."
                    : "Cette section est réservée aux tournois qui ne sont pas archivés.";
                ?>

                Swal.fire({
                    title: 'Accès restreint',
                    html: `
                        <div style="text-align: center; padding: 20px 0;">
                            <i class="fa-solid fa-lock" style="font-size: 48px; color: #ef4444; margin-bottom: 20px;"></i>
                            <p style="margin-bottom: 15px; font-size: 16px; color: #374151;">
                                Vous n'avez pas les permissions nécessaires pour accéder à l'étape <strong>"${stepName}"</strong>.
                            </p>
                            <p style="margin: 0; font-size: 14px; color: #6b7280;">
                                <?= addslashes($restriction_message) ?>
                            </p>
                        </div>
                    `,
                    icon: 'warning',
                    confirmButtonText: 'Compris',
                    confirmButtonColor: '#3b82f6',
                    customClass: {
                        popup: 'swal-restricted-access',
                        title: 'swal-title-restricted',
                        htmlContainer: 'swal-content-restricted'
                    },
                    showClass: {
                        popup: 'animate__animated animate__fadeInDown'
                    },
                    hideClass: {
                        popup: 'animate__animated animate__fadeOutUp'
                    }
                });
            });
        });
    });
</script>