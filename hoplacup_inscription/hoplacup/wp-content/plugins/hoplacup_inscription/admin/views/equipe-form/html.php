<div class="wrap hoplacup-equipe-form">
    <div class="page-header">
        <h1><?php echo $equipe ? 'Modifier l\'équipe' : 'Ajouter une équipe'; ?></h1>
        <a href="?page=hoplacup-inscription-settings&view=équipes" class="btn-retour">
            <i class="fa-solid fa-arrow-left"></i> Retour aux équipes
        </a>
    </div>
    
    <div class="hoplacup-card">
        <form id="equipe-form">
            <?php if ($equipe): ?>
                <input type="hidden" name="equipe_id" value="<?php echo esc_attr($equipe->id); ?>" />
            <?php endif; ?>
            
            <div class="form-group">
                <label for="club_id">Club <span class="required">*</span></label>
                <select id="club_id" name="club_id" required>
                    <option value="">-- Sélectionner un club --</option>
                    <?php foreach ($clubs as $club): 
                        $selected = $equipe ? ($equipe->club_id == $club->id) : ($club_id_preselect == $club->id);
                    ?>
                        <option value="<?php echo esc_attr($club->id); ?>" <?php echo $selected ? 'selected' : ''; ?>>
                            <?php echo esc_html($club->nom); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="nom_equipe">Nom d'équipe <span class="required">*</span></label>
                <input 
                    type="text" 
                    id="nom_equipe" 
                    name="nom_equipe" 
                    value="<?php echo $equipe ? esc_attr($equipe->nom_equipe) : ''; ?>"
                    placeholder="Ex: Les Champions"
                    required
                />
            </div>
            <div class="form-group">
                <label for="niveau">Catégorie <span class="required">*</span></label>
                <select id="niveau" name="niveau" required>
                    <option value="">-- Sélectionner une catégorie --</option>
                    <?php foreach ($categories as $value => $label): ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php echo ($equipe && $equipe->niveau == $value) ? 'selected' : ''; ?>>
                            <?php echo esc_html($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="droit_image">Droit à l'image (optionnel)</label>
                
                <?php if ($equipe && $equipe->droit_image_url): ?>
                    <div class="existing-file-actions" style="margin-bottom: 15px; padding: 12px; background: #f0f0f1; border-radius: 4px;">
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <span style="font-weight: 500;">📄 Fichier actuel :</span>
                            <a href="<?php echo esc_url($equipe->droit_image_url); ?>" 
                               target="_blank" 
                               class="button button-small"
                               style="display: inline-flex; align-items: center; gap: 5px;">
                                <span class="dashicons dashicons-visibility" style="font-size: 16px; width: 16px; height: 16px;"></span>
                                Visualiser le PDF
                            </a>
                            <a href="<?php echo esc_url($equipe->droit_image_url); ?>" 
                               download 
                               class="button button-small"
                               style="display: inline-flex; align-items: center; gap: 5px;">
                                <span class="dashicons dashicons-download" style="font-size: 16px; width: 16px; height: 16px;"></span>
                                Télécharger le PDF
                            </a>
                        </div>
                        <small style="display: block; margin-top: 8px; color: #666;">💡 Pour remplacer ce fichier, sélectionnez un nouveau PDF ci-dessous</small>
                    </div>
                <?php endif; ?>
                
                <div style="position: relative; display: inline-block; width: 100%;">
                    <input 
                        type="file" 
                        id="droit_image" 
                        name="droit_image"
                        accept=".pdf"
                    />
                    <button type="button" id="clear-file" class="clear-file-btn" style="display: none;">×</button>
                </div>
                <small class="form-text">Format PDF uniquement, max 5 MB</small>
                <div id="file-info" class="file-info"></div>
            </div>
            <div id="form-message" class="form-message" style="display: none;"></div>
            <div class="form-actions">
                <button type="submit" class="button button-primary" id="submit-btn">
                    <?php echo $equipe ? 'Mettre à jour l\'équipe' : 'Créer l\'équipe'; ?>
                </button>
                <a href="?page=hoplacup-inscription-settings&view=equipe-list" class="button">
                    Annuler
                </a>
            </div>
        </form>
    </div>

</div>