<script>
// Variables globales AVANT tout - accessibles partout
window.equipeId = <?php echo $equipe_id; ?>;
window.categorie = 'U<?php echo $equipe->niveau; ?>';
</script>

<?php 
$nb_joueurs = count($joueurs);
$nb_coachs = count($coachs);
$nb_accompagnateurs = count($accompagnateurs);

$joueurs_complet = $nb_joueurs >= 15;
$coachs_complet = $nb_coachs >= 2;
$accompagnateurs_complet = $nb_accompagnateurs >= 2 ;
?>

<main class="site-main">

    <?php $delete_icon =<<<SVG
    <svg class="btn_delele_icon" xmlns="http://www.w3.org/2000/svg" height="25" width="25" viewBox="0 0 640 640">
    <path fill="#ffffff" d="M232.7 69.9C237.1 56.8 249.3 48 263.1 48L377 48C390.8 48 403 56.8 407.4 69.9L416 96L512 96C529.7 96 544 110.3 544 128C544 145.7 529.7 160 512 160L128 160C110.3 160 96 145.7 96 128C96 110.3 110.3 96 128 96L224 96L232.7 69.9zM128 208L512 208L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 208zM216 272C202.7 272 192 282.7 192 296L192 488C192 501.3 202.7 512 216 512C229.3 512 240 501.3 240 488L240 296C240 282.7 229.3 272 216 272zM320 272C306.7 272 296 282.7 296 296L296 488C296 501.3 306.7 512 320 512C333.3 512 344 501.3 344 488L344 296C344 282.7 333.3 272 320 272zM424 272C410.7 272 400 282.7 400 296L400 488C400 501.3 410.7 512 424 512C437.3 512 448 501.3 448 488L448 296C448 282.7 437.3 272 424 272z"/></svg>
    SVG;?>

<?php $edit_icon =<<<SVG
<svg xmlns="http://www.w3.org/2000/svg" height="25" width="25" viewBox="0 0 640 640"><path fill="#ffffff" d="M535.6 85.7C513.7 63.8 478.3 63.8 456.4 85.7L432 110.1L529.9 208L554.3 183.6C576.2 161.7 576.2 126.3 554.3 104.4L535.6 85.7zM236.4 305.7C230.3 311.8 225.6 319.3 222.9 327.6L193.3 416.4C190.4 425 192.7 434.5 199.1 441C205.5 447.5 215 449.7 223.7 446.8L312.5 417.2C320.7 414.5 328.2 409.8 334.4 403.7L496 241.9L398.1 144L236.4 305.7zM160 128C107 128 64 171 64 224L64 480C64 533 107 576 160 576L416 576C469 576 512 533 512 480L512 384C512 366.3 497.7 352 480 352C462.3 352 448 366.3 448 384L448 480C448 497.7 433.7 512 416 512L160 512C142.3 512 128 497.7 128 480L128 224C128 206.3 142.3 192 160 192L256 192C273.7 192 288 177.7 288 160C288 142.3 273.7 128 256 128L160 128z"/></svg>  
SVG;?>


    <div class="page-header">
        <a href="/inscription/equipes" class="btn-retour">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" width="16" height="16">
                <path fill="currentColor" d="M9.4 233.4c-12.5 12.5-12.5 32.8 0 45.3l160 160c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L109.2 288 416 288c17.7 0 32-14.3 32-32s-14.3-32-32-32l-306.7 0L214.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-160 160z"/>
            </svg>
            
            Retour aux équipes
        </a>
        <h1 class="page-title">Détails de l'équipe <?php echo esc_html($equipe->nom_equipe); ?></h1>
    </div>

    <div class="equipe-details-container">
        <div class="equipe-info-card">
            <h2>Informations de l'équipe</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Catégorie:</span>
                    <span class="info-value">U<?php echo esc_html($equipe->niveau); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Club:</span>
                    <span class="info-value"><?php echo esc_html($equipe->club_nom ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total participants:</span>
                    <span class="info-value"><?php echo count($participants); ?></span>
                </div>
            </div>
        </div>

        <div class="documents-section equipe-info-card">
            <h2>Document Droit à l'Image</h2>
            <p style="color: #555; font-size: 0.95rem; margin-bottom: 1.2rem; line-height: 1.6;">
                Conformément au <strong>RGPD</strong> (Règlement Général sur la Protection des Données), 
                nous avons besoin de l'autorisation écrite de chaque participant pour capturer et diffuser 
                des photos/vidéos lors de l'événement HoplaCup.
            </p>
            <p style="color: #444; font-size: 0.95rem; margin-bottom: 1.2rem; line-height: 1.6;">
                <strong>Veuillez téléverser un PDF unique</strong> contenant les formulaires signés de tous les membres 
                de l'équipe (joueurs, coachs et accompagnateurs).
            </p>
            <p style="color: #555; font-size: 0.9rem; margin-bottom: 1rem; line-height: 1.5; font-style: italic;">
                Pensez à rassembler l'ensemble des formulaires signés en un seul fichier PDF avant de valider l'inscription de l'équipe.
            </p>
            <p style="color: #666; font-size: 0.85rem; margin-bottom: 1.5rem;">
                Ce document est <strong>obligatoire</strong> pour valider l'inscription de l'équipe.
            </p>
            
            <div class="document-card" style="border: 2px solid <?php echo $droit_image_url ? '#28a745' : '#dc3545'; ?>; border-radius: 8px; padding: 1.5rem;">
                <div class="document-header" style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                    <?php if ($droit_image_url) : ?>
                        <span style="color: #28a745; font-size: 1.5rem;"></span>
                    <?php else : ?>
                        <span style="color: #dc3545; font-size: 1.5rem;"></span>
                    <?php endif; ?>
                    <h3 style="margin: 0;">Droit à l'image - Équipe</h3>
                </div>
                <p style="color: #666; font-size: 0.9rem; margin-bottom: 1rem;">
                    PDF contenant les autorisations droit à l'image signées de tous les participants
                </p>
                
                <?php if ($droit_image_url) : ?>
                    <div class="document-actions" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="<?php echo esc_url($droit_image_url); ?>" target="_blank" class="btn btn-secondary" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                             Voir le PDF
                        </a>
                        <button type="button" class="btn btn-danger" onclick="deletePdf()" style="font-size: 0.9rem; padding: 0.5rem 1rem; background: #dc3545; color: white;">
                             Supprimer
                        </button>
                    </div>
                <?php else : ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <input type="file" id="input-pdf" name="pdf" accept="application/pdf" 
                               style="padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 0.9rem;">
                        <button type="button" class="btn btn-primary" id="btn-upload" onclick="uploadPdf()" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                             Téléverser le PDF
                        </button>
                        <span id="feedback-pdf" style="font-size: 0.9rem;"></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <!-- Fin Section Documents -->

        <?php ?>
        <div class="participants-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2>Joueurs <span><?php echo $nb_joueurs; ?> / 15</span></h2>
                <?php if ($joueurs_complet) : ?>
                    <button class="btn btn-primary" disabled style="opacity: 0.5; cursor: not-allowed;" title="Maximum 15 joueurs atteint">
                        <i class="fa-solid fa-ban"></i> Limite atteinte (15/15)
                    </button>
                <?php else : ?>
                    <button onclick="openModalJoueur()" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i> Ajouter un joueur
                    </button>
                <?php endif; ?>
            </div>
            <?php if (!empty($joueurs)) : ?>
            <div class="participants-table">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Date de naissance</th>
                            <th>Genre</th>
                            <th>N° Licence</th>
                            <th>Taille T-shirt</th>
                            <th>Régime</th>
                            <th>Allergies</th>
                            <th>Droit image</th>
                            <th>supprimer</th>
                            <th>Modifier</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($joueurs as $joueur) : ?>
                        <tr class="row_participant" data-id="<?=intval(($joueur->id));?>">
                            <td><?php echo esc_html($joueur->nom); ?></td>
                            <td><?php echo esc_html($joueur->prenom); ?></td>
                            <td><?php echo esc_html(date('d/m/Y', strtotime($joueur->date_naissance))); ?></td>
                            <td><?php echo $joueur->genre === 'M' ? 'Masculin' : 'Féminin'; ?></td>
                            <td><?php echo esc_html($joueur->numero_licence ?: 'N/A'); ?></td>
                            <td><?php echo esc_html($joueur->taille_tshirt); ?></td>
                            <td><?php echo esc_html($joueur->regime_alimentaire); ?></td>
                            <td><?php echo esc_html($joueur->allergies ?: '-'); ?></td>
                            <td style="font-size: 1.5rem;"><?php echo $joueur->droit_image_url === 'oui' ? '✅' : '❌'; ?></td>
                            <td><button class ="btn-delete" data-id="<?=intval(($joueur->id));?>"><?=$delete_icon?></button></td>

                            <td>
                                <button class="btn-modifier" data-participant-id="<?php echo $joueur->id; ?>" data-type="joueur" title="Modifier">
                                    <?php echo $edit_icon; ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else : ?>
            <p class="empty-section-message" style="color: #666; font-style: italic; padding: 1rem;">Aucun joueur inscrit pour le moment.</p>
            <?php endif; ?>
        </div>

            <?php // Section Coachs - toujours affichée ?>
            <div class="participants-section">
                <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2 class="section-title">Coachs <?php echo $nb_coachs; ?> / 2</h2>
                    <?php if ($coachs_complet) : ?>
                        <button class="btn btn-primary" disabled style="opacity: 0.5; cursor: not-allowed;" title="Maximum 2 coachs atteint">
                            <i class="fa-solid fa-ban"></i> Limite atteinte (2/2)
                        </button>
                    <?php else : ?>
                        <button onclick="openModalCoach()" class="btn btn-primary">
                            <i class="fa-solid fa-plus"></i> Ajouter un Coach
                        </button>
                    <?php endif; ?>
                </div>
                <?php if (!empty($coachs)) : ?>
                <div class="participants-table">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Taille T-shirt</th>
                            <th>Régime</th>
                            <th>Droit image</th>
                            <th>supprimer</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coachs as $coach) : ?>
                        <tr class="row_participant" data-id="<?=intval(($coach->id));?>">
                            <td><?php echo esc_html($coach->nom); ?></td>
                            <td><?php echo esc_html($coach->prenom); ?></td>
                            <td><?php echo esc_html($coach->telephone ?: '-'); ?></td>
                            <td><?php echo esc_html($coach->email ?: '-'); ?></td>
                            <td><?php echo esc_html($coach->taille_tshirt); ?></td>
                            <td><?php echo esc_html($coach->regime_alimentaire); ?></td>
                            <td style="font-size: 1.5rem;"><?php echo $coach->droit_image_url === 'oui' ? '✅' : '❌'; ?></td>
                            <td><button class ="btn-delete"data-id="<?=intval(($coach->id));?>"><?=$delete_icon?></button></td>

                            <td>
                                <button class="btn-modifier" data-participant-id="<?php echo $coach->id; ?>" data-type="coach" title="Modifier">
                                    <?php echo $edit_icon; ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else : ?>
            <p class="empty-section-message" style="color: #666; font-style: italic; padding: 1rem;">Aucun coach inscrit pour le moment.</p>
            <?php endif; ?>
        </div>

        <?php // Section Accompagnateurs - toujours affichée ?>
        <div class="participants-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2 class="section-title">Accompagnateurs <?php echo $nb_accompagnateurs; ?> / 2</h2>
                <?php if ($accompagnateurs_complet) : ?>
                    <button class="btn btn-primary" disabled style="opacity: 0.5; cursor: not-allowed;" title="Maximum 2 accompagnateurs atteint">
                        <i class="fa-solid fa-ban"></i> Limite atteinte (2/2)
                    </button>
                <?php else : ?>
                    <button onclick="openModalAccompagnateur()" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i> Ajouter un accompagnateur
                    </button>
                <?php endif; ?>
            </div>
            <?php if (!empty($accompagnateurs)) : ?>
            <div class="participants-table">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Téléphone</th>
                            <th>Email</th>
                            <th>Taille T-shirt</th>
                            <th>Régime</th>
                            <th>Droit image</th>
                            <th>supprimer</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accompagnateurs as $accompagnateur) : ?>
                        <tr class="row_participant" data-id="<?=intval(($accompagnateur->id));?>">

                            <td><?php echo esc_html($accompagnateur->nom); ?></td>
                            <td><?php echo esc_html($accompagnateur->prenom); ?></td>
                            <td><?php echo esc_html($accompagnateur->telephone ?: '-'); ?></td>
                            <td><?php echo esc_html($accompagnateur->email ?: '-'); ?></td>
                            <td><?php echo esc_html($accompagnateur->taille_tshirt); ?></td>
                            <td><?php echo esc_html($accompagnateur->regime_alimentaire); ?></td>
                            <td style="font-size: 1.5rem;"><?php echo $accompagnateur->droit_image_url === 'oui' ? '✅' : '❌'; ?></td>
                            <td><button class ="btn-delete"data-id="<?=intval(($accompagnateur->id));?>"><?=$delete_icon?></button></td>
                            
                            <td>
                                <button class="btn-modifier" data-participant-id="<?php echo $accompagnateur->id; ?>" data-type="accompagnateur" title="Modifier">
                                    <?php echo $edit_icon; ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else : ?>
            <p class="empty-section-message" style="color: #666; font-style: italic; padding: 1rem;">Aucun accompagnateur inscrit pour le moment.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- modal de modification -->
    <div id="modal-modifier-participant" class="modal-overlay" style="display: none;">
        <div class="modal-container">
            <div class="modal-header">
                <h2 id="modal-title">Modifier le participant</h2>
                <button class="modal-close" onclick="fermerModalModification()">
                    <i class="fa-solid fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <form id="form-modifier-participant">
                    <input type="hidden" id="participant-id" name="participant_id">
                    <input type="hidden" id="participant-type" name="type_participant">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit-nom">Nom <span class="required">*</span></label>
                            <input type="text" id="edit-nom" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label for="edit-prenom">Prénom <span class="required">*</span></label>
                            <input type="text" id="edit-prenom" name="prenom" required>
                        </div>
                    </div>

                    <!-- champs spécifiques aux joueurs -->
                    <div id="joueur-fields" class="conditional-fields" style="display: none;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="edit-date-naissance">Date de naissance <span class="required">*</span></label>
                                <input type="date" id="edit-date-naissance" name="date_naissance">
                            </div>
                            <div class="form-group">
                                <label for="edit-genre">Genre <span class="required">*</span></label>
                                <select id="edit-genre" name="genre">
                                    <option value="">Sélectionner</option>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit-numero-licence">N° Licence</label>
                            <input type="text" id="edit-numero-licence" name="numero_licence">
                        </div>
                        <div class="form-group full-width">
                            <label for="edit-allergies">Allergies alimentaires et précisions particulières</label>
                            <textarea id="edit-allergies" name="allergies" placeholder="Indiquez ici toutes les allergies de l'enfant..." rows="2"></textarea>
                            <small>Optionnel - Important pour la sécurité alimentaire</small>
                        </div>
                        <div class="form-group">
                            <label for="edit-droit-image">Autorisation de diffusion d'image <span class="required">*</span></label>
                            <select id="edit-droit-image" name="droit_image_url" required>
                                <option value="">Sélectionner</option>
                                <option value="oui">Oui, j'autorise</option>
                                <option value="non">Non, je n'autorise pas</option>
                            </select>
                            <small>Consentement pour l'utilisation de photos/vidéos lors de l'événement</small>
                        </div>
                    </div>

                    <!-- champs pour coach et accompagnateur -->
                    <div id="adulte-fields" class="conditional-fields" style="display: none;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="edit-telephone">Téléphone</label>
                                <input type="tel" id="edit-telephone" name="telephone">
                            </div>
                            <div class="form-group">
                                <label for="edit-email">Email</label>
                                <input type="email" id="edit-email" name="email">
                            </div>
                        </div>
                    </div>

                    <!-- champs communs -->
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="edit-taille-tshirt">Taille T-shirt <span class="required">*</span></label>
                            <select id="edit-taille-tshirt" name="taille_tshirt" required>
                                <option value="">Sélectionner</option>
                                <option value="8ans">8 ans</option>
                                <option value="10ans">10 ans</option>
                                <option value="12ans">12 ans</option>
                                <option value="14ans">14 ans</option>
                                <option value="XS">XS</option>
                                <option value="S">S</option>
                                <option value="M">M</option>
                                <option value="L">L</option>
                                <option value="XL">XL</option>
                                <option value="XXL">XXL</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit-regime">Régime alimentaire <span class="required">*</span></label>
                            <select id="edit-regime" name="regime_alimentaire" required>
                                <option value="">Sélectionner</option>
                                <option value="standard">Standard</option>
                                <option value="sans_porc">Sans porc</option>
                                <option value="vegetarien">Végétarien</option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="fermerModalModification()">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-save"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<!-- Modales Joueur, Coach et Accompagnateur -->
<?php include(plugin_dir_path(__FILE__) . '../../joueur/template.php'); ?>
<?php include(plugin_dir_path(__FILE__) . '../../coach/template.php'); ?>
<?php include(plugin_dir_path(__FILE__) . '../../accompagnateur/template.php'); ?>

<script>
function openModalJoueur() {
    document.getElementById('modal-joueur').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    const joueursList = document.getElementById('joueurs-list');
    if (joueursList && joueursList.children.length === 0) {
        addPlayerRow();
    }
}

function openModalCoach() {
    document.getElementById('modal-coach').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    const coachsList = document.getElementById('coachs-list');
    if (coachsList && coachsList.children.length === 0) {
        addCoachRow();
    }
}

function openModalAccompagnateur() {
    document.getElementById('modal-accompagnateur').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    const accompagnateursList = document.getElementById('accompagnateurs-list');
    if (accompagnateursList && accompagnateursList.children.length === 0) {
        addAccompagnateurRow();
    }
}

function closeModal(type) {
    document.getElementById('modal-' + type).style.display = 'none';
    document.body.style.overflow = 'auto';
    window.location.reload();
}
</script>