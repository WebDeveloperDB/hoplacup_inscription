
<?php
// Ajouter un nonce pour la sécurité
$search_nonce = wp_create_nonce('search_equipes_nonce');
?>

<div id="loading-indicator" style="display: none;">
    <i class="fas fa-spinner"></i>
    <span>Chargement</span>
</div>

<main class="container">
    <h1><?= LISTEEQUIPE ?> <?= $division_name ?></h1>

    <div class="search-container">
        <input type="text" id="searchInput" placeholder="<?= RECHERCHER_EQUIPE ?>" aria-label="Rechercher une équipe">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 48 48" aria-hidden="true">
            <path d="M46.599 40.236L36.054 29.691C37.89 26.718 39 23.25 39 19.5 39 8.73 30.27 0 19.5 0S0 8.73 0 19.5 8.73 39 19.5 39c3.75 0 7.218-1.11 10.188-2.943l10.548 10.545a4.501 4.501 0 0 0 6.363-6.366zM19.5 33C12.045 33 6 26.955 6 19.5S12.045 6 19.5 6 33 12.045 33 19.5 26.955 33 19.5 33z"></path>
        </svg>
    </div>

    <?php if (empty($equipes)) : ?>
        <div class="no-equipes">
            <i class="fas fa-info-circle"></i>
            <p>Aucune équipe n'a été trouvée dans cette division.</p>
        </div>
    <?php else : ?>
        <ul id="liste-equipes">
            <?php foreach ($equipes as $equipe) : ?>
                <li class="equipe" data-nom="<?= esc_attr($equipe->Nom) ?>" data-club="<?= esc_attr($equipe->Nom_Club) ?>">
                    <a href="/home-division/equipes?id_tournoi=<?= $id_tournoi ?>&id_equipe=<?= $equipe->id ?>">
                        <picture>
                            <img 
                                src="<?= esc_url($equipe->Logo) ?: 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg  '; ?>"
                                alt="Logo de <?= esc_attr($equipe->Nom_Club) ?>"
                                class="club-image"
                                loading="lazy"
                            />
                        </picture>
                        <span><?= esc_html($equipe->Nom_Club) ?></span>
                        <p><?= esc_html($equipe->Nom) ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <div class="section-spacer"></div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const loadingIndicator = document.getElementById('loading-indicator');
  const searchInput       = document.getElementById('searchInput');
  const listeEquipes      = document.getElementById('liste-equipes');
  const equipes           = listeEquipes ? [...listeEquipes.querySelectorAll('.equipe')] : [];
  let abortController;  // Pour annuler la recherche précédente

  // Afficher / masquer le loader
  function showLoading() {
    loadingIndicator.style.display = 'flex';
  }
  function hideLoading() {
    loadingIndicator.style.display = 'none';
  }

  // Attendre le chargement de toutes les images
  async function waitForImages() {
    if (equipes.length === 0) return;
    const imgs = [...document.querySelectorAll('.club-image')];
    showLoading();
    try {
      await Promise.all(imgs.map(img => {
        if (img.complete) return Promise.resolve();
        return new Promise(res => {
          img.addEventListener('load',  res, { once: true });
          img.addEventListener('error', res, { once: true });
        });
      }));
    } finally {
      hideLoading();
    }
  }

  // Normalisation pour retirer accents
  function normalize(str) {
    return str.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  // Recherche côté client (filtrage)
  function filterLocal(term) {
    const normTerm = normalize(term.toLowerCase());
    let anyVisible = false;
    equipes.forEach(el => {
      const club = normalize(el.dataset.club.toLowerCase());
      const nom  = normalize(el.dataset.nom.toLowerCase());
      const match = club.includes(normTerm) || nom.includes(normTerm);
      el.style.display = match ? 'inline-block' : 'none';
      if (match) anyVisible = true;
    });
    return anyVisible;
  }

  // Recherche “complexe” (via AJAX)
  async function fetchSearch(term) {
    // Annule la requête en cours si elle n'est pas terminée
    if (abortController) abortController.abort();
    abortController = new AbortController();

    showLoading();
    try {
      const response = await fetch('/wp-admin/admin-ajax.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action:      'search_equipes',
          nonce:       '<?= $search_nonce ?>',
          query:       term,
          id_tournoi:  '<?= $id_tournoi ?>'
        }),
        signal: abortController.signal
      });

      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const html = await response.text();

      // Remplace la liste existante
      listeEquipes.innerHTML = html;
    } catch (err) {
      if (err.name !== 'AbortError') {
        console.error('Erreur lors de la recherche AJAX :', err);
      }
    } finally {
      hideLoading();
    }
  }

  // Initialisation
  waitForImages();

  if (searchInput && listeEquipes) {
    let debounceId;
    searchInput.addEventListener('input', e => {
      clearTimeout(debounceId);
      const term = e.target.value.trim();

      // Affiche loader si grand nombre d'éléments
      if (equipes.length > 20) showLoading();

      debounceId = setTimeout(async () => {
        // Filtrer localement si peu d’éléments
        if (equipes.length <= 20) {
          filterLocal(term);
          hideLoading();
        } else {
          // Sinon, requête AJAX serveur
          await fetchSearch(term);
        }
      }, 300);
    });
  }

  // Loader sur clic des liens
  document.querySelectorAll('.equipe a').forEach(a => {
    a.addEventListener('click', () => showLoading());
  });
});
</script>