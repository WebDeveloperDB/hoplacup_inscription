<main class="site-main">
    <h1 class="page-title">Mes équipes inscrites</h1>

    <?php
    # Au cas où
    if (empty($_SESSION['hoplacup_user_id'])) : ?>
        <h2>Vous devez être connecté pour voir vos équipes.</h2>
    <?php endif; ?>

    <?php if (empty($equipes)) : ?>
        <h2>Aucune équipes trouvée</h2>
    <?php endif; ?>

    <div class="equipes-list">
        <?php foreach ($equipes as $equipe) : ?>
            <div class="equipe-card">
                <div class="card-header">
                    <span class="card-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 576 512"><!--!Font Awesome Free v7.1.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M64 128a112 112 0 1 1 224 0 112 112 0 1 1 -224 0zM0 464c0-97.2 78.8-176 176-176s176 78.8 176 176l0 6c0 23.2-18.8 42-42 42L42 512c-23.2 0-42-18.8-42-42l0-6zM432 64a96 96 0 1 1 0 192 96 96 0 1 1 0-192zm0 240c79.5 0 144 64.5 144 144l0 22.4c0 23-18.6 41.6-41.6 41.6l-144.8 0c6.6-12.5 10.4-26.8 10.4-42l0-6c0-51.5-17.4-98.9-46.5-136.7 22.6-14.7 49.6-23.3 78.5-23.3z"/></svg></span>
                    <h3 class="card-title"><?php echo esc_html($equipe->nom_equipe) ?></h3>
                    <span id="equipe_status_<?php echo esc_html($equipe->id)?>" class="card-status <?php echo ($equipe->statut_inscription ?? false) ? "status-validee" : "status-incomplete"; ?>">
                        <?php echo ($equipe->statut_inscription ?? false) ? "Validée" : "Pas validée"; ?>
                    </span>
                </div>
                <div class="card-body">
                    <div class="card-info">
                        <div class="info-item">
                            <span class="info-label">Joueurs:</span>
                            <span class="info-value"><?php echo count(array_filter($equipe->participants, fn($p) => ($p['role'] ?? '') === 'joueur')); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Coachs:</span>
                            <span class="info-value"><?php echo count(array_filter($equipe->participants, fn($p) => ($p['role'] ?? '') === 'coach')); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Accompagnateurs:</span>
                            <span class="info-value"><?php echo count(array_filter($equipe->participants, fn($p) => ($p['role'] ?? '') === 'accompagnateur')); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Catégorie:</span>
                            <span class="info-value"><?php echo esc_html("U" . $equipe->niveau) ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Transport:</span>
                            <span class="info-value"><?php echo esc_html(first_uppercase_word($equipe->mode_transport)); ?></span>
                        </div>
                    </div>
                </div>
                <div id="equipe_footer_<?php echo esc_html($equipe->id)?>" class="card-footer">
                    <?php if (!$equipe->statut_inscription) : ?>
                        <button class="btn btn-primary" onclick="voirDetails(<?php echo $equipe->id ?>)">
                            Gérer
                        </button>
                        <button class="btn btn-validation" onclick="validate(<?php echo $equipe->id ?>)">
                            Valider
                        </button>
                    <?php else: ?>
                        <button class="btn btn-secondary" onclick="voirDetails(<?php echo $equipe->id ?>)">
                            Voir détails
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<script>
    const equipes = <?php echo json_encode($equipes); ?>;
    const site_url = "<?php echo site_url(); ?>";
</script>