<?php
// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}

$current_step = isset($_GET['configstep']) ? intval($_GET['configstep']) : 1;
$selected_poule_id = isset($_GET['poules_id']) ? intval($_GET['poules_id']) : 'all';
$selected_equipe_id = isset($_GET['equipes_id']) ? intval($_GET['equipes_id']) : 'all';
$selected_phase_id = isset($_GET['phases_id']) ? intval($_GET['phases_id']) : 'all';
$selected_team_name = "Tous les équipes"; // Default value
if (isset($_GET['equipes_id']) && $_GET['equipes_id'] !== "all") {
    foreach ($equipes as $equipe) {
        if ($equipe->ID == $_GET['equipes_id']) {
            $selected_team_name = $equipe->Nom;
            break;
        }
    }
}


// Requête pour récupérer l'ID de la phase initiale
$phase_init_query = $wpdb->prepare("SELECT ID FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1", $tournoi_id);
$phase_init_ID = $wpdb->get_var($phase_init_query);
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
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
                    <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id)) ?>"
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
                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=1&club_id=0&division_id=0&pays_nom=0&ville_nom=0&pages=1')) ?>"
                data-tooltip="Configuration initiale du tournoi">
                <i class="fa-solid fa-cog"></i>
                <span>Paramétrage</span>
                </a>
                <?php if ($current_step == 1): ?>
                <div class="step-badge">ACTUEL</div>
                <?php endif; ?>
            </div>

            <!-- Configuration (structure & règles) -->
            <div class="step-item <?= ($current_step == 2) ? 'active' : ''; ?> <?= ($current_step > 2) ? 'completed' : ''; ?>">
                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=2&phaseId=' . $phase_init_ID . '')) ?>"
                data-tooltip="Structure et règles du tournoi">
                <i class="fa-solid fa-sliders"></i>
                <span>Configuration</span>
                </a>
                <?php if ($current_step == 2): ?>
                <div class="step-badge">ACTUEL</div>
                <?php endif; ?>
            </div>

            <!-- Planification -->
            <div class="step-item <?= ($current_step == 3) ? 'active' : ''; ?> <?= ($current_step > 3) ? 'completed' : ''; ?>">
                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=3')) ?>"
                data-tooltip="Programmation des matchs et calendrier">
                <i class="fa-solid fa-calendar-alt"></i>
                <span>Planification</span>
                </a>
                <?php if ($current_step == 3): ?>
                <div class="step-badge">ACTUEL</div>
                <?php endif; ?>
            </div>
            </div>

            <!-- Groupe "GESTION" -->
            <div class="management-steps-group">
            <!-- Gestion -->
            <div class="step-item <?= ($current_step == 4) ? 'active' : ''; ?> <?= ($current_step > 4) ? 'completed' : ''; ?>">
                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=4')) ?>"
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
                <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . '&configstep=5')) ?>"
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
        

        <?php
        global $wpdb;
        $tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        ?>
        <div class="filters">
            <form method="GET" action="">
                <input type="hidden" name="page" value="<?php echo esc_attr($_GET['page']); ?>">
                <input type="hidden" name="view" value="<?php echo esc_attr($_GET['view']); ?>">
                <input type="hidden" name="subview" value="<?php echo esc_attr($_GET['subview']); ?>">
                <input type="hidden" name="id" value="<?php echo esc_attr($_GET['id']); ?>">
                <input type="hidden" name="configstep" value="<?php echo esc_attr($_GET['configstep']); ?>">

                <!-- Filtre Phase -->
                <select name="phases_id" id="phases_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
                    <option value="all">Toutes les phases</option>
                    <?php foreach ($phases as $phase): ?>
                        <?php if (!empty($phase->Nom)): ?>
                            <option value="<?php echo esc_attr($phase->ID); ?>" <?php echo $phase->ID == $selected_phase_id ? 'selected' : ''; ?>>
                                <?php echo esc_html($phase->Nom); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>

                <!-- Filtre Poule -->
                <select name="poules_id" id="poules_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
                    <option value="all">Toutes les poules</option>
                    <?php foreach ($poules as $poule): ?>
                        <option value="<?php echo esc_attr($poule->id); ?>" <?php echo $poule->id == $selected_poule_id ? 'selected' : ''; ?>>
                            <?php echo esc_html($poule->Nom); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Filtre Équipe -->
                <select name="equipes_id" id="equipes_id" onchange="localStorage.setItem('currentPage', 1);this.form.submit()">
                    <option value="all"><?php echo $selected_equipe_id === 'all' ? 'Toutes les équipes' : esc_html($selected_team_name); ?></option>
                    <?php foreach ($equipes as $equipe): ?>
                        <?php if (!empty($equipe->Nom)): ?>
                            <option value="<?php echo esc_attr($equipe->ID); ?>" <?php echo $equipe->ID == $selected_equipe_id ? 'selected' : ''; ?>>
                                <?php echo esc_html($equipe->Nom); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        
        <div id="cont-etapes">

            <!-- Liste des matchs -->
            <h2>Liste des matchs</h2>
            <?php if (!empty($matchsToDisplay)): ?>
                <table class="wp-list-table widefat striped" id="matches-table">
                    <thead>
                    <tr>
                        <th data-column="0" onclick="trier(0)">Équipe 1 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th data-column="1" onclick="trier(1)">Équipe 2 <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th>Durée</th>
                        <th data-column="3" onclick="trier(3)">Poule <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th data-column="4" onclick="trier(4)">Horaire <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th data-column="5" onclick="trier(5)">Phase <i class="fa-solid fa-arrow-right tri"></i></th>
                        <th data-column="6" onclick="trier(6)">Terrain <i class="fa-solid fa-arrow-right tri"></i></th>
                    </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matchsToDisplay as $match): ?>
                            <tr class="match-item">
                                <?php
                                // Pour l’équipe 1
                                if ( ! empty( $match->equipe1 ) ) {
                                    $pouleorigin1 = $match->equipe1;
                                } else {
                                    // on commence par le nom de la poule + tiret
                                    $pouleorigin1 = $match->poule_origin_nom1 . ' - ';

                                    if ( in_array( $match->poule_origin_type1, [ 'Match', 'classement', 'Classement' ], true ) ) {
                                        // 1er → V, sinon P
                                        $pouleorigin1 .= ( $match->classement_origin1 == 1 ) ? 'V' : 'P';
                                    } else {
                                        // ordinal classique
                                        $suffixe = ( $match->classement_origin1 == 1 ) ? 'er' : 'ème';
                                        $pouleorigin1 .= $match->classement_origin1 . $suffixe;
                                    }
                                }

                                // Pour l’équipe 2
                                if ( ! empty( $match->equipe2 ) ) {
                                    $pouleorigin2 = $match->equipe2;
                                } else {
                                    $pouleorigin2 = $match->poule_origin_nom2 . ' - ';

                                    if ( in_array( $match->poule_origin_type2, [ 'Match', 'classement', 'Classement' ], true ) ) {
                                        $pouleorigin2 .= ( $match->classement_origin2 == 1 ) ? 'V' : 'P';
                                    } else {
                                        $suffixe = ( $match->classement_origin2 == 1 ) ? 'er' : 'ème';
                                        $pouleorigin2 .= $match->classement_origin2 . $suffixe;
                                    }
                                }
                                ?>
                                <td><?= esc_html( $pouleorigin1 ); ?></td>
                                <td><?= esc_html( $pouleorigin2 ); ?></td>
                                <td><?= esc_html($match->duree . " minutes" ?? 'N/A') ?></td>
                                <td><?= esc_html($match->poule ?? 'N/A') ?></td>
                                <td>
                                    <form method="POST" class="modifier-horaire-form" data-match-id="<?= esc_attr($match->id) ?>" data-tournoi-id="<?= esc_attr($match->Tournoi_id) ?>">
                                        <input type="datetime-local" name="horaire_depart" value="<?= esc_attr($match->horaire_depart) ?>" required>
                                        <!-- Bouton Copier -->
                                        <button type="button" class="button copy-time" title="Copier l'heure">
                                            <i class="bi bi-clipboard"></i> Copier
                                        </button>
                                        <!-- Bouton Coller -->
                                        <button type="button" class="button paste-time" title="Coller l'heure">
                                            <i class="bi bi-clipboard-check"></i> Coller
                                        </button>
                                    </form>
                                </td>
                                <td><?= esc_html($match->nom_phase ?? 'N/A') ?></td>
                                <td>
                                    <form method="post" class="assign-terrain-form" data-match-id="<?= esc_html($match->id) ?>" data-tournoi-id="<?= $tournoi_id ?>">
                                        <select class="select-terrain" name="terrain_id">
                                            <option value="" selected>-- Sélectionner un terrain --</option>
                                            <?php foreach ($terrains as $terrain): ?>
                                                <option value="<?= esc_html($terrain->id) ?>" <?= (isset($match->terrainId) && $match->terrainId == $terrain->id) ? 'selected' : '' ?>>
                                                    <?= esc_html($terrain->nom) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Aucun match disponible.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pagination -->
    <div class="pagination" id="pagination-container"></div>

    </div>
</div>


