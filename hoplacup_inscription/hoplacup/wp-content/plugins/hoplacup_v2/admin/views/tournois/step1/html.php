<?php

// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}

$current_step = isset($_GET['configstep']) ? intval($_GET['configstep']) : 1;
$tournoi_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$phase_init_query = $wpdb->prepare("SELECT ID FROM {$wpdb->prefix}phases WHERE Tournoi_id = %d LIMIT 1", $tournoi_id);
$phase_init_ID = $wpdb->get_var($phase_init_query);

$mode = $wpdb->get_var( $wpdb->prepare(
    "SELECT display_mode FROM {$wpdb->prefix}tournois WHERE id = %d",
    $tournoi_id
) ) ?: 'cup';

?>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<div class="container-wrap">
    <div id="loading-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); color: white;">
            <i class="fa-solid fa-spinner fa-spin"></i> Chargement...
        </div>
    </div>

    <!-- Navigation par étapes -->
    <div class="navbar-etapes">
    <div class="titre">
        <div class="titre-content">
        <h1>
            <span class="nom-tournoi"><?= esc_html( $tournoi_name ) ?></span>
            <i class="fa-solid fa-pen edit-tournoi"
            data-tournoi-id="<?= intval( $tournoi_id ) ?>"
            style="cursor:pointer; margin-left:5px;"
            title="Modifier le nom du tournoi"></i>
            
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
        <!-- 1. CONFIGURATION TEMPORELLE -->
        <section class="form-table">
            <div class="date_container">
                <h3><i class="fa-solid fa-calendar"></i> Période du tournoi</h3>
                <form id="date-form">
                    <span class="date">
                        <label for="start-date">Date de début :</label>
                        <input type="datetime-local" id="start-date" name="start_date" class="date_select" required>
                    </span>

                    <span class="date">
                        <label for="end-date">Date de fin :</label>
                        <input type="datetime-local" id="end-date" name="end_date" class="date_select" required>
                    </span>

                    <button type="submit" class="button button-primary save-btn">
                        Sauvegarder <i class="fa-solid fa-floppy-disk"></i>
                    </button>
                </form>
            </div>
        </section>

        <!-- 2. DURÉE DES MATCHS -->
        <section class="form-table">
            <h3><i class="fa-regular fa-clock"></i> Durée d'un match : <span id="duree-match-affiche">20 minutes</span></h3>
            <span style="display: flex; justify-content: center;">
                <button type="button" id="open-duration-modal" class="button time-btn save-btn">
                    Définir la durée des matchs <i class="fa-regular fa-clock"></i>
                </button>
            </span>
        </section>

        <!-- 3. TERRAINS -->
        <section class="form-table">
            <h3><i class="fa-solid fa-map-marker-alt"></i> Terrains du tournoi</h3>
            <form id="terrain-form" class="add-poule-form">
                <select id="terrain_id" required>
                    <option value="" disabled selected>Choisissez un terrain</option>
                </select>
                <button class="add-poule-button button button-primary" type="submit">
                    <i class="fa-solid fa-plus"></i> Ajouter terrain
                </button>
            </form>
            
            <div class="terrain-container" id="terrains-list">
                <p>Chargement des terrains...</p>
            </div>
        </section>

        <!-- 4. SYSTÈME DE POINTS -->
        <section class="form-table">
            <h3><i class="fa-solid fa-trophy"></i> Barème des points</h3>
            <form id="points-form">
                <div class="pointsForm">
                    <span class="form-group">
                        <label for="points_win">Points pour une victoire :</label>
                        <input name="points_win" type="number" id="points_win" class="small-text win" value="3" />
                    </span>
                    <span class="form-group">
                        <label for="points_draw">Points pour un match nul :</label>
                        <input name="points_draw" type="number" id="points_draw" class="small-text draw" value="1" />
                    </span>
                    <span class="form-group">
                        <label for="points_loss">Points pour une défaite :</label>
                        <input name="points_loss" type="number" id="points_loss" class="small-text loss" value="0" />
                    </span>
                    <span style="align-items: center; display: flex; justify-content: center;">
                        <button type="submit" class="button button-primary save-btn">
                            Sauvegarder <i class="fa-solid fa-floppy-disk"></i>
                        </button>
                    </span>
                </div>
            </form>
        </section>

        <!-- 5. MODE DE CLASSEMENT -->
        <section class="form-table">
        <h3><i class="fa-solid fa-chart-line"></i> Mode de génération du classement final</h3>
        <div style="display: flex; justify-content: center;">
            <div class="display-mode-switch-classic">
                <label class="checkbox-classic-label">
                <input type="checkbox" id="toggleDisplayMode" <?php checked( $mode, 'general' ); ?> />
                <span class="checkbox-box"></span>
                <span class="checkbox-text">Mode Général</span>
                <span class="tooltip">?
                    <span class="tooltip-text">
                    Cochez pour passer en "Mode Général", décochez pour "Mode Cup" (3 coupes).
                    </span>
                </span>
                </label>
            </div>
        </div>
        </section>


        <!-- 6. FAIR-PLAY -->
        <section class="form-table">
            <div class="fairplay_container">
                <h3><i class="fa-solid fa-handshake"></i> Option Fair-Play</h3>
                <form id="fairplay-form">
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="isFairplay" value="1">
                            Avec Fair-Play
                        </label>
                        <label>
                            <input type="radio" name="isFairplay" value="0" checked>
                            Sans Fair-Play
                        </label>
                    </div>
                </form>
            </div>
        </section>

        <!-- 7. GESTION DES ÉQUIPES -->
        <!-- Équipes inscrites -->
        <section class="form-table">
            <h2><i class="fa-solid fa-users"></i> Équipes inscrites au tournoi</h2>
            <div class="team-list drop-zone" id="equipes-participantes-container">
                <p>Chargement des équipes inscrites...</p>
            </div>
        </section>

        <!-- Équipes disponibles avec filtres -->
        <section class="form-table">
            <h2><i class="fa-solid fa-list"></i> Équipes disponibles</h2>
            
            <!-- Filtres de recherche -->
            <div class="filter-form">
                <label for="club_filter">Filtrer par club :</label>
                <select id="club_filter">
                    <option value="">Tous les clubs</option>
                </select>

                <label for="division_filter">Filtrer par division :</label>
                <select id="division_filter">
                    <option value="">Toutes les divisions</option>
                </select>

                <label for="pays_filter">Filtrer par pays :</label>
                <select id="pays_filter">
                    <option value="">Tous les pays</option>
                </select>

                <label for="ville_filter">Filtrer par ville :</label>
                <select id="ville_filter">
                    <option value="">Toutes les villes</option>
                </select>
            </div>

            <!-- Liste des équipes -->
            <div class="team-list" id="teams-container">
                <p>Chargement des équipes...</p>
            </div>

            <!-- Pagination -->
            <div class="pagination" id="pagination-container">
                <!-- Pagination générée dynamiquement -->
            </div>
        </section>
    </div>
</div>
