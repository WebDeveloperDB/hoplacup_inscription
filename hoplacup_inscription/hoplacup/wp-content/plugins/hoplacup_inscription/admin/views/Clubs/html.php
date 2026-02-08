<?php

?>

<section class ="background">

    <div class = "title_clubs_btn_ajout">

        <div class="main_title">Liste des clubs</div>
        <input id="search_input" class="seach_bar" type="text" placeholder="Recherche..">
        <button class="btn_ajout">Ajouter un club</button>

    </div>

    <main class="clubs_deposite">

        <?php foreach ($clubs_result as $clubs):?>

            <div class="club_box">

                <div class = "logo_and_name">

                    <?php if (!empty($clubs->logo_url)) : ?>
                        <img src="<?= esc_url($clubs->logo_url) ?>" alt="<?= esc_attr($clubs->nom) ?>" class="club-logo" loading="lazy" decoding="async" />
                    <?php else : ?>
                        <div class="club-logo-placeholder">
                            <?= esc_html(mb_strtoupper(mb_substr($clubs->nom ?? '', 0, 2))) ?>
                        </div>
                    <?php endif; ?>
                    <h3 class="club_name"><?= esc_html("$clubs->nom");?> (<?=esc_html("$clubs->mode_transport");?>)</h3>
                </div>
                <div class="btn_container">

                    <button class ="btn-delete" data-id="<?=intval(($clubs->id));?>" data-rep-id="<?=($clubs->representant_id);?>"><i class="fa-solid fa-trash-can"></i></button>
                    <button class ="btn-modifier"data-id="<?=intval(($clubs->id));?>" data-rep-id="<?=($clubs->representant_id);?>"><i class="fa-solid fa-pen-to-square"></i></button>

                </div>
            </div>
        <?php endforeach;?>
    </main>

    <?php if ($total_pages > 1) :?>

            <div class="pagination">
                <?php

                // Below btn précédent

                if ($page_actuelle > 1) {

                    $prev_page = $page_actuelle - 1;
                    echo '<a href="?page=hoplacup-inscription-settings&view=Clubs&paged=' . $prev_page . '"class="pagination-btn">&lt;</a>';

                }else{

                    echo '<span class="pagination-btn disabled">&lt;</span>';

                }

                $range = 2;

                for ($i = 1; $i <= $total_pages; $i++) {

                    if ($i == 1 || $i == $total_pages || ($i >= $page_actuelle - $range && $i <= $page_actuelle + $range)){

                        if ($i == $page_actuelle) {

                            echo '<span class="pagination-btn active">' . $i . '</span>';
                        }else{

                            echo '<a href="?page=hoplacup-inscription-settings&view=Clubs&paged=' . $i . '"class="pagination-btn">' . $i . '</a>';
                        }
                    }elseif($i == $page_actuelle - $range - 1 || $i == $page_actuelle + $range + 1){

                        echo '<span class="pagination-dots">...</span>';
                    }
                }
                
                // below : bouton suivant

                if ($page_actuelle < $total_pages) {

                    $next_page = $page_actuelle + 1;
                    echo '<a href="?page=hoplacup-inscription-settings&view=Clubs&paged=' . $next_page . '"class="pagination-btn">&gt;</a>';

                }else{

                    echo '<span class="pagination-btn disabled">&gt;</span>';
                }?>
            </div>

    <?php endif;?>
</section>

<div id="lightbox" class="lightbox hidden">

    <span id="lightbox_click_close">&times;</span>

    <div id="lightbox_contenues">
    </div>
</div>

