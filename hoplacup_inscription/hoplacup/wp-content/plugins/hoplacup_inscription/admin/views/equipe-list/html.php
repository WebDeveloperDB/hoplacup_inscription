<?php
if (!$equipe) {
    echo '<div class="wrap"><h1>Équipe non trouvée</h1><p><a href="?page=hoplacup-inscription-settings&view=équipes">Retour à la liste</a></p></div>';
    return;
}
?>

<div class="wrap equipe-detail">
    <div class="header-section">
        <a href="?page=hoplacup-inscription-settings&view=équipes" class="btn-back">
            ← Retour à la liste
        </a>
        <h1><?= esc_html($equipe->nom_equipe) ?></h1>
        <p class="equipe-info">
            <strong>Club :</strong> <?= esc_html($equipe->nom_club) ?> | 
            <strong>Niveau :</strong> U-<?= esc_html($equipe->niveau) ?> | 
            <strong>Statut :</strong> <?= $equipe->statut_inscription ? 'Inscrit' : 'Non inscrit' ?>
        </p>
    </div>

  
    <div class="roles-section">
        
        <!-- coach -->
        <div class="role-card">
            <div class="role-header">
                <div class="role-icon coach-icon">🎓</div>
                <h2>COACH</h2>
                <button class="btn-add" onclick="window.location.href='?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=coach'">
                    + Ajouter
                </button>
            </div>
            <div class="participants-list">
                <?php if (!empty($coaches)) : ?>
                    <?php foreach ($coaches as $coach) : ?>
                        <div class="participant-item">
                            <span class="participant-name">
                                <?= esc_html($coach->prenom . ' ' . $coach->nom) ?>
                            </span>
                            <div class="participant-actions">
                                <a href="?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=coach&participant_id=<?= $coach->id ?>" class="btn-edit" title="Modifier"><i class="fa-solid fa-pen-to-square" style="color: #40bf4b;"></i></i></a>
                                <button class="btn-delete" data-participant-id="<?= $coach->id ?>" data-participant-name="<?= esc_attr($coach->prenom . ' ' . $coach->nom) ?>" title="Supprimer">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p class="empty-message">Aucun entraîneur ajouté</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- accompagnateurs -->
        <div class="role-card">
            <div class="role-header">
                <div class="role-icon accompagnateur-icon">📷</div>
                <h2>ACCOMPAGNATEUR</h2>
                <button class="btn-add" onclick="window.location.href='?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=accompagnateur'">
                    + Ajouter
                </button>
            </div>
            <div class="participants-list">
                <?php if (!empty($accompagnateurs)) : ?>
                    <?php foreach ($accompagnateurs as $accompagnateur) : ?>
                        <div class="participant-item">
                            <span class="participant-name">
                                <?= esc_html($accompagnateur->prenom . ' ' . $accompagnateur->nom) ?>
                            </span>
                            <div class="participant-actions">
                                <a href="?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=accompagnateur&participant_id=<?= $accompagnateur->id ?>" class="btn-edit" title="Modifier"><i class="fa-solid fa-pen-to-square" style="color: #40bf4b;"></i></a>
                                <button class="btn-delete" data-participant-id="<?= $accompagnateur->id ?>" data-participant-name="<?= esc_attr($accompagnateur->prenom . ' ' . $accompagnateur->nom) ?>" title="Supprimer">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p class="empty-message">Aucun accompagnateur ajouté</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- joueurs -->
        <div class="role-card">
            <div class="role-header">
                <div class="role-icon joueur-icon">⚽</div>
                <h2>JOUEUR</h2>
                <button class="btn-add" onclick="window.location.href='?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=joueur'">
                    + Ajouter
                </button>
            </div>
            <div class="participants-list">
                <?php if (!empty($joueurs)) : ?>
                    <?php foreach ($joueurs as $joueur) : ?>
                        <div class="participant-item">
                            <span class="participant-name">
                                <?= esc_html($joueur->prenom . ' ' . $joueur->nom) ?>
                            </span>
                            <div class="participant-actions">
                                <a href="?page=hoplacup-inscription-settings&view=participant-form&equipe_id=<?= $equipe_id ?>&type=joueur&participant_id=<?= $joueur->id ?>" class="btn-edit" title="Modifier"><i class="fa-solid fa-pen-to-square" style="color: #40bf4b;"></i></a>
                                <button class="btn-delete" data-participant-id="<?= $joueur->id ?>" data-participant-name="<?= esc_attr($joueur->prenom . ' ' . $joueur->nom) ?>" title="Supprimer">🗑️</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p class="empty-message">Aucun joueur ajouté</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
