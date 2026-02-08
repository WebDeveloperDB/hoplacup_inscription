<?php
if (!$equipe) {
    echo '<div class="wrap"><h1>Équipe non trouvée</h1></div>';
    return;
}

$type_labels = ['joueur' => 'Joueur', 'coach' => 'Entraîneur', 'accompagnateur' => 'Accompagnateur'];
$type_label = $type_labels[$type_participant] ?? 'Participant';
$action_label = ($mode === 'edit') ? 'Modifier' : 'Ajouter';
?>

<div class="wrap participant-form-page">
    <div class="header-section">
        <a href="?page=hoplacup-inscription-settings&view=equipe-list&equipe_id=<?= $equipe_id ?>" class="btn-back">← Retour</a>
        <h1><?= $action_label ?> un <?= strtolower($type_label) ?></h1>
        <p class="equipe-info"><strong>Équipe:</strong> <?= $equipe->nom_equipe ?> | <strong>Club:</strong> <?= $equipe->nom_club ?></p>
    </div>

    <form id="participant-form" class="participant-form" data-mode="<?= $mode ?>" enctype="multipart/form-data">
        <input type="hidden" name="equipe_id" value="<?= $equipe_id ?>">
        <input type="hidden" name="type_participant" value="<?= $type_participant ?>">
        <?php if ($mode === 'edit'): ?>
            <input type="hidden" name="participant_id" value="<?= $participant_id ?>">
        <?php endif; ?>
        
        <div class="form-container">
            <div class="form-section">
                <h2>informations personnelles</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">nom *</label>
                        <input type="text" id="nom" name="nom" value="<?= $participant ? esc_attr($participant->nom) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prenom">prénom *</label>
                        <input type="text" id="prenom" name="prenom" value="<?= $participant ? esc_attr($participant->prenom) : '' ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_naissance">date de naissance *</label>
                        <input type="date" id="date_naissance" name="date_naissance" value="<?= $participant ? esc_attr($participant->date_naissance) : '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="genre">genre *</label>
                        <select id="genre" name="genre" required>
                            <option value="">-- sélectionner --</option>
                            <option value="M" <?= ($participant && $participant->genre === 'M') ? 'selected' : '' ?>>masculin</option>
                            <option value="F" <?= ($participant && $participant->genre === 'F') ? 'selected' : '' ?>>féminin</option>
                        </select>
                    </div>
                </div>
                <?php if ($type_participant === 'joueur' || $type_participant === 'coach') : ?>
                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="numero_licence">numéro de licence *</label>
                        <input type="text" id="numero_licence" name="numero_licence" value="<?= $participant ? esc_attr($participant->numero_licence) : '' ?>" required>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-section">
                <h2>contact</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="telephone">téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="<?= $participant ? esc_attr($participant->telephone) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">email</label>
                        <input type="email" id="email" name="email" value="<?= $participant ? esc_attr($participant->email) : '' ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2>informations complémentaires</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="taille_tshirt">taille t-shirt *</label>
                        <select id="taille_tshirt" name="taille_tshirt" required>
                            <option value="">-- sélectionner --</option>
                            <option value="6ans" <?= ($participant && $participant->taille_tshirt === '6ans') ? 'selected' : '' ?>>6 ans</option>
                            <option value="8ans" <?= ($participant && $participant->taille_tshirt === '8ans') ? 'selected' : '' ?>>8 ans</option>
                            <option value="10ans" <?= ($participant && $participant->taille_tshirt === '10ans') ? 'selected' : '' ?>>10 ans</option>
                            <option value="12ans" <?= ($participant && $participant->taille_tshirt === '12ans') ? 'selected' : '' ?>>12 ans</option>
                            <option value="14ans" <?= ($participant && $participant->taille_tshirt === '14ans') ? 'selected' : '' ?>>14 ans</option>
                            <option value="S" <?= ($participant && $participant->taille_tshirt === 'S') ? 'selected' : '' ?>>S</option>
                            <option value="M" <?= ($participant && $participant->taille_tshirt === 'M') ? 'selected' : '' ?>>M</option>
                            <option value="L" <?= ($participant && $participant->taille_tshirt === 'L') ? 'selected' : '' ?>>L</option>
                            <option value="XL" <?= ($participant && $participant->taille_tshirt === 'XL') ? 'selected' : '' ?>>XL</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="regime_alimentaire">régime alimentaire *</label>
                        <select id="regime_alimentaire" name="regime_alimentaire" required>
                            <option value="">-- sélectionner --</option>
                            <option value="tout" <?= ($participant && $participant->regime_alimentaire === 'tout') ? 'selected' : '' ?>>tout</option>
                            <option value="vegetarien" <?= ($participant && $participant->regime_alimentaire === 'vegetarien') ? 'selected' : '' ?>>végétarien</option>
                            <option value="sans_viande" <?= ($participant && $participant->regime_alimentaire === 'sans_viande') ? 'selected' : '' ?>>sans viande</option>
                            <option value="sans_porc" <?= ($participant && $participant->regime_alimentaire === 'sans_porc') ? 'selected' : '' ?>>sans porc</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group checkbox-group">
                        <label><input type="checkbox" name="present_repas" value="1" <?= ($participant && $participant->present_repas) ? 'checked' : '' ?>> présent au repas</label>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2>allergies</h2>
                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="allergies">allergies (séparées par des virgules)</label>
                        <textarea id="allergies" name="allergies" rows="3" placeholder="ex: arachides, lactose, gluten"><?= $participant ? esc_textarea($participant_allergies) : '' ?></textarea>
                        <small>laissez vide s'il n'y a pas d'allergies</small>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h2>droit à l'image</h2>
                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="droit_image">autorisation parentale / droit à l'image</label>
                        <div class="file-input-wrapper">
                            <input type="file" id="droit_image" name="droit_image" accept=".pdf,.jpg,.jpeg,.png">
                            <button type="button" id="clear-file" class="btn-clear-file" style="display: none;" title="Supprimer le fichier">✕</button>
                        </div>
                        <small>formats acceptés : PDF, JPEG, PNG (max 5MB)</small>
                        <?php if ($participant && $participant->droit_image_url): ?>
                            <div class="existing-file" style="margin-top: 8px; color: #28a745;">
                                📎 Fichier existant : <a href="<?= esc_url($participant->droit_image_url) ?>" target="_blank">Voir le document</a>
                            </div>
                        <?php endif; ?>
                        <div id="file-info" class="file-info"></div>
                        <div id="upload-progress" class="upload-progress" style="display: none;">
                            <div class="progress-bar"></div>
                            <span class="progress-text">0%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="?page=hoplacup-inscription-settings&view=equipe-list&equipe_id=<?= $equipe_id ?>" class="btn btn-secondary">annuler</a>
                <button type="submit" class="btn btn-primary">
                    <?php if ($mode === 'edit'): ?>
                        modifier le participant
                    <?php else: ?>
                        ajouter le participant
                    <?php endif; ?>
                </button>
            </div>
        </div>
    </form>
</div>
