<?php
$user_role = HoplaCup_Roles_Manager::get_user_hoplacup_role_type();
$is_gestionnaire = ($user_role === 'gestionnaire');
$is_archived = isset($_GET['archived']) ? intval($_GET['archived']) : 0;

// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur') && !current_user_can('hoplacup_gestionnaire')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}

$current_step = isset($_GET['configstep']) ? intval($_GET['configstep']) : 1;

$phase_init_query = $wpdb->prepare("SELECT ID FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1", $tournoi_id);
$phase_init_ID = $wpdb->get_var($phase_init_query);
?>

<div class="container-wrap">
    <!-- Navigation par étapes -->
    <div class="navbar-etapes">
        <div class="titre">
            <div class="titre-content">
                <h1>
                    <span class="nom-tournoi"><?= esc_html( $tournoi_name ) ?></span>
                    
                    <!-- Bouton INFO à droite -->
                    <div class="info-header">
                        <a href="<?= esc_url(admin_url($this->settings_root . '&view=tournois&subview=item&id=' . $tournoi_id . ($is_archived ? '&archived=1' : ''))) ?>"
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


    <!-- Onglets -->
    <div class="wrap">
        <div class="tabs-filters-container">

            <!-- Tabs -->
            <h2 class="nav-tab-wrapper">
            <a href="#poule" class="nav-tab nav-tab-active">
                <i class="fa-solid fa-table-list"></i> Classement par Poule
            </a>
            <a href="#general" class="nav-tab">
                <i class="fa-solid fa-trophy"></i> Classement Général
            </a>
            <?php if ( $tournoi_isFairplay ) : ?>
                <a href="#fairplay" class="nav-tab">
                <i class="fa-solid fa-peace"></i> Classement Fair Play
                </a>
            <?php endif; ?>
            </h2>

        </div>

        <div class="tab-content">
            <div id="poule" class="tab active">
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
                                <?php echo date('d/m/Y H:i', strtotime($phase['date_debut'])); ?> - <?php echo date('d/m/Y H:i', strtotime($phase['date_fin'])); ?>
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

            <div id="general" class="tab">
                <h2 class="classement-title">Classement Final du Tournoi</h2>

                <?php if (!$is_archived): ?>
                <div class="display-mode-switch">
                    <label class="checkbox-label">
                    <input type="checkbox" id="toggleDisplayMode" <?php checked( $mode, 'general' ); ?> />
                    <span class="checkbox-custom"></span>
                    <span class="checkbox-text">Mode Général</span>
                    <!-- Tooltip inclus dans le label -->
                    <span class="tooltip">?
                        <span class="tooltip-text">
                        Cochez pour passer en “Mode Général”, décocher pour “Mode Cup” (3 coupes).
                        </span>
                    </span>
                    </label>
                </div>
                <?php endif; ?>


                <div id="classement-container" class="loading"></div>
            </div>

            <!-- Contenu de l'onglet Fair Play -->
            <?php if ($tournoi_isFairplay): ?>
                <div id="fairplay" class="tab">
                    <h2>Classement Fair Play</h2>

                    <div class="container-select">
                    <label for="classement-filtre">Classement par :</label>
                    <select id="classement-filtre" class="Select">
                        <option value="points_totaux">Points Totaux</option>
                        <option value="points_moyenne">Moyenne / Match</option>
                    </select>
                    </div>

                    <div class="table-container">
                    <table class="classement-fairplay-table">
                        <thead>
                        <tr>
                            <th>Position</th>
                            <th>Équipe</th>
                            <th>Matchs Joués</th>
                            <th>Points</th>
                            <th>Moyenne / Match</th>
                            <th>Points bonus</th>
                            <th>Ajouter</th>
                        </tr>
                        </thead>
                        <tbody id="fairplay-tbody">
                        <!-- chargé dynamiquement -->
                        </tbody>
                    </table>
                    </div>
                </div>
                <?php endif; ?>


        </div>
    </div>
</div>


<script>
    const tournoiId   = <?php echo json_encode($tournoi_id); ?>;

    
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
                        popup: 'swal-restricted-access-timeline',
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

    jQuery(document).ready(function ($) {
        // Fonction pour charger le classement
        function chargerClassement(critere = 'points_totaux') {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ajax_get_fairplay_data',
                    critere: critere,
                    tournoi_id: tournoiId // Assurez-vous que tournoiId est défini
                },
                success: function (response) {
                    if (response.success) {
                        let tableBody = $('#fairplay-tbody');
                        tableBody.empty();
                        response.data.forEach((equipe, index) => {
                            tableBody.append(`
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${equipe.equipe_nom}</td>
                                    <td>${equipe.matchs_joues}</td>
                                    <td id="points-fairplay-${equipe.equipe_id}" class="points-display">${equipe.points_totaux}</td>
                                    <td id="avg-points-${equipe.equipe_id}" class="points-display">${equipe.point_moyenne_par_match}</td>
                                    <td id="points-bonus-${equipe.equipe_id}" class="points-display">${equipe.points_bonus}</td>
                                    <td class="ajouter-points-cell">
                                        <form method="POST" class="ajouter-points-form" <?= $is_archived ? 'style="pointer-events:none; opacity:0.6;"' : '' ?>>
                                            <input type="hidden" name="equipe_id" value="${equipe.equipe_id}">
                                            <input type="hidden" name="fairplay_id" value="${equipe.fairplay_id}">
                                            <input type="number" class="input point_bonus" name="points_ajouter" value="0" style="width: 50px" min="-100" max="100" <?= $is_archived ? 'disabled' : '' ?>>
                                            <button type="submit" class="button-primary" <?= $is_archived ? 'disabled' : '' ?>>
                                                <i class="fas fa-plus"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            `);
                        });
                    } 
                },
                error: function () {
                    alert('Erreur de communication avec le serveur.');
                }
            });
        }

        // Gestion de la soumission du formulaire d'ajout de points
        $(document).on('submit', '.ajouter-points-form', function (e) {
            e.preventDefault();
            const form = $(this);
            const equipe_id = form.find('input[name="equipe_id"]').val();
            const points_ajouter = form.find('input[name="points_ajouter"]').val();
            const fairplay_id = form.find('input[name="fairplay_id"]').val();

            form.find('button[type="submit"]').prop('disabled', true);

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ajax_ajouter_points_fairplay',
                    equipe_id: equipe_id,
                    points_ajouter: points_ajouter,
                    fairplay_id: fairplay_id
                },
                success: function (response) {
                    form.find('button[type="submit"]').prop('disabled', false);
                    if (response.success) {
                        // Recharge le classement sur le critère actif
                        chargerClassement($('#classement-filtre').val() || 'points_totaux');
                    } else {
                        alert('Erreur lors de l\'ajout des points.');
                    }
                },
                error: function () {
                    form.find('button[type="submit"]').prop('disabled', false);
                    alert('Une erreur s\'est produite.');
                }
            });
        });

        // Changement de critère de tri
        $('#classement-filtre').on('change', function () {
            chargerClassement($(this).val());
        });

        // Chargement initial
        chargerClassement($('#classement-filtre').val() || 'points_totaux');
    });

</script>