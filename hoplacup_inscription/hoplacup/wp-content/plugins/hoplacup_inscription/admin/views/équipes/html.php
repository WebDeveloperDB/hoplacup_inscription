<?php

?>
<div class="wrap">
    
     <?php $delete_icon =<<<SVG
    <svg class="btn_delele_icon" xmlns="http://www.w3.org/2000/svg" height="25" width="25" viewBox="0 0 640 640">
    <path fill="#ffffffff" d="M232.7 69.9C237.1 56.8 249.3 48 263.1 48L377 48C390.8 48 403 56.8 407.4 69.9L416 96L512 96C529.7 96 544 110.3 544 128C544 145.7 529.7 160 512 160L128 160C110.3 160 96 145.7 96 128C96 110.3 110.3 96 128 96L224 96L232.7 69.9zM128 208L512 208L512 512C512 547.3 483.3 576 448 576L192 576C156.7 576 128 547.3 128 512L128 208zM216 272C202.7 272 192 282.7 192 296L192 488C192 501.3 202.7 512 216 512C229.3 512 240 501.3 240 488L240 296C240 282.7 229.3 272 216 272zM320 272C306.7 272 296 282.7 296 296L296 488C296 501.3 306.7 512 320 512C333.3 512 344 501.3 344 488L344 296C344 282.7 333.3 272 320 272zM424 272C410.7 272 400 282.7 400 296L400 488C400 501.3 410.7 512 424 512C437.3 512 448 501.3 448 488L448 296C448 282.7 437.3 272 424 272z"/></svg>
    SVG;?>

<?php $edit_icon =<<<SVG
<svg xmlns="http://www.w3.org/2000/svg" height="25" width="25" viewBox="0 0 640 640"><path fill="#ffffffff" d="M535.6 85.7C513.7 63.8 478.3 63.8 456.4 85.7L432 110.1L529.9 208L554.3 183.6C576.2 161.7 576.2 126.3 554.3 104.4L535.6 85.7zM236.4 305.7C230.3 311.8 225.6 319.3 222.9 327.6L193.3 416.4C190.4 425 192.7 434.5 199.1 441C205.5 447.5 215 449.7 223.7 446.8L312.5 417.2C320.7 414.5 328.2 409.8 334.4 403.7L496 241.9L398.1 144L236.4 305.7zM160 128C107 128 64 171 64 224L64 480C64 533 107 576 160 576L416 576C469 576 512 533 512 480L512 384C512 366.3 497.7 352 480 352C462.3 352 448 366.3 448 384L448 480C448 497.7 433.7 512 416 512L160 512C142.3 512 128 497.7 128 480L128 224C128 206.3 142.3 192 160 192L256 192C273.7 192 288 177.7 288 160C288 142.3 273.7 128 256 128L160 128z"/></svg>  
SVG;?>

    <?php if (!empty($clubsResults)) : ?>
        <?php foreach ($clubsResults as $club) : ?>
           
            <div class="club-section">
                
                <div class="club-header">
                    <div class="club-info">
                        <?php if (!empty($club->logo_url)) : ?>
                            <img src="<?= esc_url($club->logo_url) ?>" alt="<?= esc_attr($club->nom) ?>" class="club-logo">
                        <?php else : ?>
                            <div class="club-logo-placeholder">
                                <?= esc_html(strtoupper(substr($club->nom, 0, 2))) ?>
                            </div>
                        <?php endif; ?>
                        <h2 class="club-name"><?= esc_html($club->nom) ?></h2>
                    </div>
                    <a href="?page=hoplacup-inscription-settings&view=equipe-form&club_id=<?= $club->id ?>" class="btn-ajouter">
                        <i class="fa-solid fa-plus"></i> Ajouter une équipe
                    </a>
                </div>

               
                <div class="equipes-grid">
                    <?php
                    $equipesClub = array_filter($equipesResults, function($equipe) use ($club) {
                        return $equipe->club_id == $club->id;
                    });
                    
                    $equipesParNiveau = [];
                    foreach ($equipesClub as $equipe) {
                        $niveau = 'U-' . $equipe->niveau;
                        if (!isset($equipesParNiveau[$niveau])) {
                            $equipesParNiveau[$niveau] = [];
                        }
                        $equipesParNiveau[$niveau][] = $equipe;
                    }
                    
                    
                    if (!empty($equipesParNiveau)) :
                        foreach ($equipesParNiveau as $niveau => $equipes) :
                            global $wpdb;
                            $participants_table = $wpdb->prefix . 'hoplacup_participants';
                            $equipe_ids = array_map(function($eq) { return $eq->id; }, $equipes);
                            $equipe_ids_str = implode(',', $equipe_ids);
                            
                            $participants = $wpdb->get_results("
                                SELECT * FROM $participants_table 
                                WHERE equipe_id IN ($equipe_ids_str)
                                ORDER BY 
                                    CASE type_participant
                                        WHEN 'coach' THEN 1
                                        WHEN 'accompagnateur' THEN 2
                                        WHEN 'joueur' THEN 3
                                        ELSE 4
                                    END,
                                    nom, prenom
                            ");
                    ?>
                            <div class="equipe-card" onclick="window.location.href='?page=hoplacup-inscription-settings&view=equipe-list&equipe_id=<?= $equipes[0]->id ?>'" style="cursor: pointer;">
                                
                                <div class="equipe-card-header">
                                    <h3 class="equipe-niveau"><?= esc_html($niveau) ?></h3>
                                    <div class="equipe-actions">
                                        <button class="btn-modifier-equipe" 
                                                onclick="event.stopPropagation(); window.location.href='?page=hoplacup-inscription-settings&view=equipe-form&equipe_id=<?= $equipes[0]->id ?>';" 
                                                title="Modifier l'équipe">
                                            <?php echo $edit_icon; ?>
                                        </button>
                                        <button class="btn-supprimer-equipe" 
                                                data-equipe-id="<?= $equipes[0]->id ?>"
                                                data-equipe-nom="<?= esc_attr($equipes[0]->nom_equipe) ?>"
                                                title="Supprimer l'équipe">
                                            <?=$delete_icon?>
                                        </button>
                                    </div>
                                </div>
                                <ul class="participants-list">
                                    <?php if (!empty($participants)) : ?>
                                        <?php 
                                        foreach ($participants as $participant) : 
                                            $type = strtoupper($participant->type_participant);
                                            $nom = esc_html($participant->nom);
                                            $prenom = esc_html($participant->prenom);
                                            
                                            if ($type === 'COACH') {
                                                echo '<li><strong>' . $nom . '</strong></li>';
                                            } elseif ($type === 'ACCOMPAGNATEUR') {
                                                echo '<li><strong>' . $nom . '</strong></li>';
                                            } elseif ($type === 'JOUEUR') {
                                                echo '<li>' . $nom . '</li>';
                                            }
                                        endforeach; 
                                        ?>
                                        <li class="more">...</li>
                                    <?php else : ?>
                                        <li class="empty">Aucun participant inscrit</li>
                                    <?php endif; ?>
                                </ul>
                                
                                <?php if (!empty($equipes[0]->droit_image_url)) : ?>
                                    <div class="equipe-droit-image" style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #e0e0e0;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                                            <span style="font-size: 13px; color: #666; font-weight: 500;">📄 Droit à l'image</span>
                                            <div style="display: flex; gap: 8px;">
                                                <a href="<?= esc_url($equipes[0]->droit_image_url) ?>" 
                                                   target="_blank" 
                                                   onclick="event.stopPropagation();"
                                                   class="btn-icon-action"
                                                   title="Visualiser le PDF"
                                                   style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: #2271b1; color: white; border-radius: 4px; text-decoration: none; transition: background 0.2s;">
                                                    <span class="dashicons dashicons-visibility" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                                </a>
                                                <a href="<?= esc_url($equipes[0]->droit_image_url) ?>" 
                                                   download 
                                                   onclick="event.stopPropagation();"
                                                   class="btn-icon-action"
                                                   title="Télécharger le PDF"
                                                   style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: #2271b1; color: white; border-radius: 4px; text-decoration: none; transition: background 0.2s;">
                                                    <span class="dashicons dashicons-download" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                    <?php
                        endforeach;
                    else :
                    ?>
                        <div class="equipe-card empty">
                            <p>Aucune équipe inscrite</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if ($total_pages > 1) : ?>
            <div class="pagination">
                <?php
                // bouton précédent
                if ($page_actuelle > 1) {
                    $prev_page = $page_actuelle - 1;
                    echo '<a href="?page=hoplacup-inscription-settings&view=équipes&paged=' . $prev_page . '" class="pagination-btn">&lt;</a>';
                } else {
                    echo '<span class="pagination-btn disabled">&lt;</span>';
                }
                
               
                $range = 2; 
                for ($i = 1; $i <= $total_pages; $i++) {
                    // afficher la première page, la dernière, la page actuelle et les pages proches
                    if ($i == 1 || $i == $total_pages || ($i >= $page_actuelle - $range && $i <= $page_actuelle + $range)) {
                        if ($i == $page_actuelle) {
                            echo '<span class="pagination-btn active">' . $i . '</span>';
                        } else {
                            echo '<a href="?page=hoplacup-inscription-settings&view=équipes&paged=' . $i . '" class="pagination-btn">' . $i . '</a>';
                        }
                    } elseif ($i == $page_actuelle - $range - 1 || $i == $page_actuelle + $range + 1) {
                        echo '<span class="pagination-dots">...</span>';
                    }
                }
                
                // bouton suivant
                if ($page_actuelle < $total_pages) {
                    $next_page = $page_actuelle + 1;
                    echo '<a href="?page=hoplacup-inscription-settings&view=équipes&paged=' . $next_page . '" class="pagination-btn">&gt;</a>';
                } else {
                    echo '<span class="pagination-btn disabled">&gt;</span>';
                }
                ?>
            </div>
        <?php endif; ?>
        
    <?php else : ?>
        <div class="empty-state">
            <h3> Aucun club trouvé dans la base de données.</h3>
        </div>
    <?php endif; ?>
</div>
