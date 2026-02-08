<div id="modal-joueur" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <button class="btn-retour" onclick="closeModal('joueur')">Retour</button>
            <h2>Inscription Joueur</h2>
            <p>Veuillez remplir les informations du joueur</p>
        </div>

        <form id="inscription-joueur-form">
            <div class="form-section">
                <h3 class="section-title">JOUEURS</h3>
                <div id="joueurs-list"></div>
                <div class="player-row-template" style="display: none;">
                    <div class="player-row">
                        <div class="form-grid player-grid">
                            <div class="form-group">
                                <label>Nom<span class="required">*</span></label>
                                <input type="text" name="joueur_nom[]" placeholder="Nom" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Prénom <span class="required">*</span></label>
                                <input type="text" name="joueur_prenom[]" placeholder="Prénom" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Date de naissance <span class="required">*</span></label>
                                <input type="date" name="joueur_dob[]" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Genre <span class="required">*</span></label>
                                <select name="joueur_genre[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Numéro de licence <span class="required">*</span></label>
                                <input type="text" name="joueur_licence[]" placeholder="123456" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Taille T-shirt <span class="required">*</span></label>
                                <select name="joueur_taille[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="XS">XS</option>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L">L</option>
                                    <option value="XL">XL</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Régime alimentaire <span class="required">*</span></label>
                                <select name="joueur_regime[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="standard">Standard</option>
                                    <option value="vegetarien">Végétarien</option>
                                    <option value="sans_porc">Sans porc</option>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label>Allergies alimentaires et précisions particulières</label>
                                <textarea name="joueur_allergies[]" placeholder="Indiquez ici toutes les allergies de l'enfant..." rows="2"></textarea>
                                <small>Optionnel - Important pour la sécurité alimentaire</small>
                            </div>
                            <div class="form-group">
                                <label>Autorisation de diffusion d'image <span class="required">*</span></label>
                                <select name="joueur_droit_image[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="oui">Oui, j'autorise</option>
                                    <option value="non">Non, je n'autorise pas</option>
                                </select>
                                <small>Consentement pour l'utilisation de photos/vidéos lors de l'événement</small>
                            </div>
                        </div>
                        <button type="button" class="btn-remove-player" onclick="removePlayerRow(this)">X</button>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('joueur')">Annuler</button>
                <button type="submit" class="btn btn-primary">S'inscrire</button>
            </div>
        </form>
    </div>
</div>
