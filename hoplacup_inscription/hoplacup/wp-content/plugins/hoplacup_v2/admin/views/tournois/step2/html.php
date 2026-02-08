<?php

// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}

$current_step = isset($_GET['configstep']) ? intval($_GET['configstep']) : 1;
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

        <div id="notice-container"></div>

        <!-- Container principal -->
        <div class="container-equipes">
            <div class="container-step2">
                <!-- Liste des phases (en haut, une seule colonne) -->
                <div class="container-liste-phase">
                    <div class="phase-header">
                        <h3>Gestion des phases</h3>
                        <form method="POST" action="">
                            <button type="submit" name="add_phase" class="add-phase-button button-primary">
                                <i class="fa-regular fa-square-plus"></i> Ajouter une phase
                            </button>
                        </form>
                    </div>

                    <!-- Timeline horizontale interactive des phases du tournoi -->
                    <div class="tournament-timeline">
                        <div class="timeline-header">
                            <div class="timeline-dates">
                                <div class="date-start">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span id="Date_debut_tournoi"></span>
                                </div>
                                <div class="date-end">
                                    <i class="fas fa-calendar-alt"></i>
                                    <span id="Date_fin_tournoi"></span>
                                </div>
                            </div>
                        </div>

                        <div class="timeline-container">
                            <div class="timeline-graduations">
                                <!-- Généré dynamiquement par JS -->
                            </div>
                            <div class="timeline-bar">
                                <!-- Généré dynamiquement par JS -->
                            </div>
                        </div>

                        <div class="timeline-legend">
                            <div class="legend-items">
                                <!-- Généré dynamiquement par JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section d'affichage de la phase sélectionnée -->
                <div class="container-phase">
            </div>
            </div>
            

            <!-- Liste des équipes -->
            <div class="liste-des-equipes">
                <h2>Equipes</h2>
                <div class="filter-form">
                    <h3>Filtrer les équipes</h3>
                    <form id="team-filter-form">
                        <!-- Filtre par phase -->
                        <label for="phase">Phase :</label>
                        <select name="phase" id="phase">
                            <option value="0">Toutes les phases</option>
                            <!-- Les options seront injectées dynamiquement par JS -->
                        </select>
                        
                        <!-- Filtre par poule -->
                        <label for="poule">Poule :</label>
                        <select name="poule" id="poule">
                            <option value="0">Toutes les poules</option>
                            <!-- Les options seront injectées dynamiquement par JS -->
                        </select>

                        <!-- Filtre par classement -->
                        <label for="classement">Classement :</label>
                        <select name="classement" id="classement">
                            <option value="0">Tous les classements</option>
                            <!-- Les options seront injectées dynamiquement par JS -->
                        </select>
                    </form>
                </div>

                <!-- Container pour la liste des équipes -->
                <div class="team-list">
                    <!-- Le contenu sera chargé dynamiquement par JS -->
                    <div class="loading"><i class="fas fa-spinner fa-spin"></i> Chargement des équipes...</div>
                </div>

                <!-- Container pour la pagination -->
                <div class="pagination" style="display: flex; justify-content: center;">
                    <!-- La pagination sera générée dynamiquement par JS -->
                </div>
            </div>
            
        </div>
    </div>
    </div>
</div>


        