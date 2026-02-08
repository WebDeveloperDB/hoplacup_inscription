<?php
global $wpdb;
$table_logo = $wpdb->prefix . 'logos';

// Récupère les deux logos d’ID 1 et 2, dans l’ordre 1 puis 2
$logos_MWP_HC = $wpdb->get_results("
  SELECT * 
  FROM {$table_logo} 
  WHERE ID IN (1, 2) 
  ORDER BY FIELD(ID, 1, 2)
");
?>
<footer>
  <div class="footer-container">
    <div class="footer-top">
      <div class="footer-info">
        <h3><?= A_PROPOS_TITRE ?></h3>
        <p><?= A_PROPOS_TEXTE ?></p>
      </div>
    </div>

    <div class="logos-institutionnels">
      <?php
      $logos = $wpdb->get_results("
        SELECT * 
        FROM {$wpdb->prefix}logos 
        WHERE type = 'institutionnel' 
          AND ID NOT IN (1, 2, 3)
        ORDER BY ordre_affichage ASC
      ");

      foreach ($logos as $logo) {
          if (empty($logo->fichier)) {
              continue;
          }

          $src = home_url($logo->fichier);
          $alt = 'logo ' . esc_attr($logo->nom);
          $img = '<img class="logos-footer" src="' . esc_url($src) . '" alt="' . $alt . '">';

          // Si un lien est défini, on wrappe dans <a>
          if (!empty($logo->lien)) {
              $href = esc_url($logo->lien);
              echo '<a href="' . $href . '" target="_blank" rel="noopener noreferrer">' . $img . '</a>';
          } else {
              echo $img;
          }
      }
      ?>
    </div>

    <div class="footer-block">
      <?php
      foreach ($logos_MWP_HC as $logo) {
          if (empty($logo->fichier)) {
              continue;
          }

          $src = home_url($logo->fichier);

          // Choix de la classe et de l'alt selon l'ID
          if ($logo->ID == 1) {
              $class = 'footer-image';
              $alt   = 'mulhouse water-polo';
          } elseif ($logo->ID == 2) {
              $class = 'logo-cigogne';
              $alt   = 'hoplacup';
          } else {
              continue;
          }

          $imgTag = '<img src="' . esc_url($src) . '" class="' . $class . '" alt="' . esc_attr($alt) . '">';

          echo '<figure class="center">';
          if (!empty($logo->lien)) {
              echo '<a href="' . esc_url($logo->lien) . '" target="_blank" rel="noopener noreferrer">' . $imgTag . '</a>';
          } else {
              echo $imgTag;
          }
          echo '</figure>';
      }
      ?>
    </div>

    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> Hopla Cup - <?= TOUS_DROITS_RESERVES ?></p>
    </div>
  </div>
</footer>


<style>
*{
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

:root {
  --primary-color: #101F8D;
  --secondary-color: #CD0000;
  --footer-bg: #000814;
  --text-light: #ffffff;
}

footer {
  background-color: var(--footer-bg);
  color: var(--text-light);
  padding: 3rem 0 1rem;
  position: relative;
}

footer::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 10px;
  background: linear-gradient(90deg, var(--primary-color), var(--secondary-color), var(--primary-color));
}

.footer-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 2rem;
}

.footer-top {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 2rem;
  margin-bottom: 3rem;
  padding-bottom: 2rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-info {
  text-align: center;
}

.footer-info h3 {
  color: var(--text-light);
  margin-bottom: 1rem;
  font-size: 1.5rem;
}

.footer-info p {
  line-height: 1.6;
  margin-bottom: 1rem;
}

.logos-institutionnels {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 0.75rem;  /* réduit davantage l'espacement horizontal et vertical */
  margin: 0.5rem 0;  /* réduit encore la marge verticale */
}


.logos-footer {
  width: 100px;
  height: 80px;
  object-fit: contain;
}

.footer-block {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 2rem;
  padding: 1.5rem 0;
  margin-top: 1rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.center {
  text-align: center;
}

img.footer-image {
  width: 100px;
  height: 100px;
}

.logo-cigogne {
  max-width: 200px;
  max-height: 100px;
  width: auto;
  height: auto;
  border-radius: 15%;
}

.footer-bottom {
  text-align: center;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-bottom p {
  font-size: 0.9rem;
  opacity: 0.7;
}

@media (max-width: 768px) {
  .footer-top { grid-template-columns: 1fr; }
  .logos-institutionnels { gap: 0.75rem; }
  .logos-footer { width: 100px; height: 100px; }
  .footer-block { flex-direction: column; gap: 1rem; }
}

@media (max-width: 576px) {
  .logos-institutionnels { gap: 0.5rem; }
  .logos-footer { width: 80px; height: 80px; }
}
</style>
