<div id="modal-coach" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <button class="btn-retour" onclick="closeModal('coach')">Retour</button>
            <h2>Inscription Coach</h2>
            <p>Veuillez remplir les informations du coach</p>
        </div>

        <form id="inscription-coach-form">
            <div class="form-section">
                <h3 class="section-title">COACHS</h3>
                <div id="coachs-list"></div>
                <div class="coach-row-template" style="display: none;">
                    <div class="coach-row">
                        <div class="form-grid coach-grid">
                            <div class="form-group">
                                <label>Nom<span class="required">*</span></label>
                                <input type="text" name="coach_nom[]" placeholder="Nom" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Prénom <span class="required">*</span></label>
                                <input type="text" name="coach_prenom[]" placeholder="Prénom" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Genre <span class="required">*</span></label>
                                <select name="coach_genre[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Numéro de licence <span class="required">*</span></label>
                                <input type="text" name="coach_licence[]" placeholder="123456" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Téléphone <span class="required">*</span></label>
                                <input type="tel" name="coach_telephone[]" placeholder="06 12 34 56 78" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Email <span class="required">*</span></label>
                                <input type="email" name="coach_email[]" placeholder="email@example.com" data-required="true">
                            </div>
                            <div class="form-group">
                                <label>Taille T-shirt <span class="required">*</span></label>
                                <select name="coach_taille[]" data-required="true">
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
                                <select name="coach_regime[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="standard">Standard</option>
                                    <option value="vegetarien">Végétarien</option>
                                    <option value="sans_porc">Sans porc</option>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label>Allergies alimentaires et précisions particulières</label>
                                <textarea name="coach_allergies[]" placeholder="Indiquez ici toutes les allergies..." rows="2"></textarea>
                                <small>Optionnel - Important pour la sécurité alimentaire</small>
                            </div>
                            <div class="form-group">
                                <label>Autorisation de diffusion d'image <span class="required">*</span></label>
                                <select name="coach_droit_image[]" data-required="true">
                                    <option value="">Sélectionner</option>
                                    <option value="oui">Oui, j'autorise</option>
                                    <option value="non">Non, je n'autorise pas</option>
                                </select>
                                <small>Consentement pour l'utilisation de photos/vidéos lors de l'événement</small>
                            </div>
                        </div>
                        <button type="button" class="btn-remove-coach" onclick="removeCoachRow(this)">X</button>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('coach')">Annuler</button>
                <button type="submit" class="btn btn-primary">S'inscrire</button>
            </div>
        </form>
    </div>
</div>
