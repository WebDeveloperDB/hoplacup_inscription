<?php
// Template optimisé avec AJAX
$selected_tournoi_id = isset($_GET['tournoi_id']) ? intval($_GET['tournoi_id']) : null;
global $wpdb;

$logos_sponsor = $wpdb->get_results("
SELECT * 
FROM {$wpdb->prefix}logos 
WHERE type = 'sponsor'
ORDER BY ordre_affichage ASC
");
      
?>
<main class="site-main">
    <div class="container">
        <h1 class="page-title" data-aos="fade-down">Hopla Cup</h1>
    </div>

    <!-- Section de sélection des tournois (état initial) -->
    <section id="tournois" class="tournois-section" <?= $selected_tournoi_id ? 'style="display:none;"' : '' ?>>
        <div class="container">
            <div id="loading-tournois" class="loading-spinner" style="display:none;">
                <div class="spinner"></div>
                <p>Chargement des tournois...</p>
            </div>
            <ul id="categories-tournoi" class="tournoi-list">
                <!-- Les tournois seront chargés via AJAX -->
            </ul>
        </div>
    </section>

    <!-- Dashboard du tournoi sélectionné -->
    <section id="tournament-dashboard" class="dashboard-section" <?= !$selected_tournoi_id ? 'style="display:none;"' : '' ?>>
        <div class="container">
            <!-- Header du dashboard avec retour -->
            <div class="dashboard-header" data-aos="fade-down">
            <div class="tournament-info">
                <div class="tournament-header" id="tournament-header">
                    <h2 id="tournament-title">—</h2>
                </div>
                <div class="tournament-meta">
                <span id="tournament-dates" class="date-badge">
                    <i class="calendar-icon">📅</i>
                    <span id="dates-text">—</span>
                </span>
                </div>
            </div>
            <a href="?" class="back-button" data-aos="fade-left" style="display:none;">
                <span class="back-arrow">←</span>
                Retour
            </a>
            </div>


            <!-- Loading pour le dashboard -->
            <div id="loading-dashboard" class="loading-spinner">
                <div class="spinner"></div>
                <p>Chargement du tournoi...</p>
            </div>

            <!-- Contenu du dashboard -->
            <div id="dashboard-content" style="display:none;">
                <!-- Navigation principale du tournoi -->
                <div class="dashboard-nav" data-aos="fade-up">
                    <ul class="nav-grid">
                        <li>
                            <a href="#" id="nav-equipes" class="nav-card">
                                <div class="nav-icon">👥</div>
                                <h3><?= defined('LISTEEQUIPE') ? LISTEEQUIPE : 'Liste des équipes' ?></h3>
                                <p><?= VOIRTOUTES_EQUIPE_PARTICIPANTE ?></p>
                            </a>
                        </li>
                        
                        <li>
                            <a href="#" id="nav-poules" class="nav-card">
                                <div class="nav-icon">🏊</div>
                                <h3><?= defined('POULES') ? POULES : 'Poules' ?></h3>
                                <p><?= GROUPES_ET_PHASES_DE_QUALIFICATION ?></p>
                            </a>
                        </li>
                        
                        <li>
                            <a href="#" id="nav-playoffs" class="nav-card">
                                <div class="nav-icon">🏆</div>
                                <h3>Playoffs</h3>
                                <p><?= PHASES_FINALES_ET_ELIMINATIONS ?></p>
                            </a>
                        </li>
                        
                        <li>
                            <a href="#" id="nav-classement" class="nav-card">
                                <div class="nav-icon">🥇</div>
                                <h3><?= defined('CLASSEMENTFINAL') ? CLASSEMENTFINAL : 'Classement final' ?></h3>
                                <p><?= RESULTATS_ET_PODIUM_FINAL ?></p>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Section Programme par jours -->
                <div id="schedule-section" class="schedule-section" data-aos="fade-up" style="display:none;">
                    <h3 class="schedule-title">Programme par jour</h3>
                    <div id="schedule-container" class="schedule-container">
                        <!-- Les jours seront ajoutés via AJAX -->
                    </div>
                </div>

                <!-- Statistiques rapides -->
                <div class="quick-stats" data-aos="fade-up">
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div id="stat-jours" class="stat-number">-</div>
                            <div class="stat-label"><?= JOURS_DE_COMPETITION ?></div>
                        </div>
                        <div class="stat-card">
                            <div id="stat-equipes" class="stat-number">-</div>
                            <div class="stat-label"><?= EQUIPE_INSCRITES ?></div>
                        </div>
                        <div class="stat-card">
                            <div id="stat-matchs" class="stat-number">-</div>
                            <div class="stat-label"><?= MATCHS_PREVUS ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div id="container"></div>
</main>

<!-- Section Sponsors (toujours visible) -->
<section class="sponsors-section">
    <div class="container">
        <h2 class="sponsors-title" data-aos="fade-up"><?= defined('NOS_PARTENAIRES') ? NOS_PARTENAIRES : 'Nos partenaires' ?></h2>
    </div>
    
    <div class="logos">
        <div class="logos-slide">
            <?php
            foreach ($logos_sponsor as $logo) {
                if (!empty($logo->fichier)) {
                    $src = home_url($logo->fichier);
                    $alt = 'logo ' . esc_attr($logo->nom);
                    echo '<img class="logos-footer" src="' . esc_url($src) . '" alt="' . $alt . '">';
                }
            }
            ?>
        </div>
    </div>

</section>

<script>
var currentTournoiId = <?= $selected_tournoi_id ? $selected_tournoi_id : 'null' ?>;
var tournoiData = null;
var isLoadingTournois = false; // Flag pour éviter les chargements multiples
var tournoiListLoaded = false; // Flag pour savoir si la liste est déjà chargée

// Clés pour le stockage de session (synchronisées avec le header)
const STORAGE_KEYS = {
    SELECTED_TOURNOI: 'selected_tournoi_id',
    TOURNOI_DATA: 'tournoi_data'
};

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation du stockage et des événements
    initializeTournoiSelection();
    
    // Initialisation de l'animation AOS si disponible
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-out',
            once: false,
            mirror: true,
            offset: 120
        });
    }

    // Initialisation du carousel de logos
    initLogoCarousel();

    // Gestion du bouton retour
    const backButton = document.querySelector('.back-button');
    if (backButton) {
        backButton.addEventListener('click', function(e) {
            e.preventDefault();
            retourListeTournois();
        });
    }

    // Écouter les événements du header
    bindHeaderEvents();
});

/**
 * Écoute les événements du header pour synchronisation
 */
function bindHeaderEvents() {
    // Écouter les changements de tournoi depuis le header
    window.addEventListener('tournoiSelected', function(e) {
        if (e.detail && e.detail.tournoiId) {
            const tournoiId = parseInt(e.detail.tournoiId);
            if (tournoiId !== currentTournoiId) {
                selectTournoiInternal(tournoiId, false); // false = ne pas déclencher d'événement
            }
        }
    });

    // Écouter la désélection depuis le header
    window.addEventListener('tournoiDeselected', function() {
        retourListeTournois(false); // false = ne pas déclencher d'événement
    });
}

/**
 * Initialise la sélection du tournoi en priorisant l'URL puis le stockage
 */
function initializeTournoiSelection() {
    const urlTournoiId = getUrlTournoiId();
    const storedTournoiId = getStoredTournoiId();
    const selectedTournoiId = urlTournoiId || storedTournoiId;
    
    if (selectedTournoiId) {
        selectTournoiInternal(selectedTournoiId, true);
    } else {
        // Charger la liste seulement si elle n'est pas déjà chargée
        if (!tournoiListLoaded) {
            chargerListeTournois();
        }
        // Notifier le header de la désélection seulement si nécessaire
        if (getStoredTournoiId()) {
            window.dispatchEvent(new Event('tournoiDeselected'));
        }
    }
}

/**
 * Sélectionne un tournoi et charge son dashboard
 */
function selectTournoiInternal(tournoiId, notifyHeader = true) {
    if (!tournoiId || isNaN(parseInt(tournoiId))) {
        console.error('ID de tournoi invalide:', tournoiId);
        return;
    }

    const parsedId = parseInt(tournoiId);
    currentTournoiId = parsedId;
    storeTournoiId(parsedId);
    updateUrlWithTournoi(parsedId);
    
    // Gestion de l'affichage
    const tournoiSection = document.getElementById('tournois');
    const dashboardSection = document.getElementById('tournament-dashboard');
    
    if (tournoiSection) tournoiSection.style.display = 'none';
    if (dashboardSection) dashboardSection.style.display = 'block';
    
    chargerDashboardTournoi(parsedId);
    
    // Notifier le header seulement si demandé (évite les boucles)
    if (notifyHeader) {
        // Obtenir le nom du tournoi si possible
        const tournoiName = getTournoiName(parsedId);
        window.dispatchEvent(new CustomEvent('tournoiSelected', { 
            detail: { tournoiId: parsedId, tournoiName: tournoiName } 
        }));
        
        // Synchroniser avec le header si la fonction existe
        if (typeof window.syncWithHome === 'function') {
            window.syncWithHome(parsedId);
        }
    }
}

/**
 * Récupère le nom d'un tournoi depuis les données cachées
 */
function getTournoiName(tournoiId) {
    if (tournoiData && tournoiData.tournoi && tournoiData.tournoi.id == tournoiId) {
        return tournoiData.tournoi.Nom || tournoiData.tournoi.nom;
    }
    return null;
}

/**
 * Récupère l'ID du tournoi depuis l'URL
 */
function getUrlTournoiId() {
    try {
        const urlParams = new URLSearchParams(window.location.search);
        // Prioriser id_tournoi pour la cohérence avec le header
        const tournoiId = urlParams.get('id_tournoi') || urlParams.get('tournoi_id');
        return tournoiId ? parseInt(tournoiId) : null;
    } catch (e) {
        console.warn('Erreur lecture URL:', e);
        return null;
    }
}

/**
 * Stocke l'ID du tournoi dans sessionStorage
 */
function storeTournoiId(tournoiId) {
    try {
        if (tournoiId) {
            sessionStorage.setItem(STORAGE_KEYS.SELECTED_TOURNOI, tournoiId.toString());
        } else {
            sessionStorage.removeItem(STORAGE_KEYS.SELECTED_TOURNOI);
        }
    } catch (e) {
        console.warn('Erreur stockage tournoi:', e);
    }
}

/**
 * Récupère l'ID du tournoi depuis sessionStorage
 */
function getStoredTournoiId() {
    try {
        const stored = sessionStorage.getItem(STORAGE_KEYS.SELECTED_TOURNOI);
        return stored ? parseInt(stored) : null;
    } catch (e) {
        console.warn('Erreur récupération stockage:', e);
        return null;
    }
}

/**
 * Met à jour l'URL avec l'ID du tournoi
 */
function updateUrlWithTournoi(tournoiId) {
    try {
        const url = new URL(window.location);
        if (tournoiId) {
            // Utiliser id_tournoi pour la cohérence avec le header
            url.searchParams.set('id_tournoi', tournoiId);
            // Supprimer l'ancien paramètre s'il existe
            url.searchParams.delete('tournoi_id');
        } else {
            url.searchParams.delete('id_tournoi');
            url.searchParams.delete('tournoi_id');
        }
        history.replaceState({}, '', url);
    } catch (e) {
        console.warn('Erreur mise à jour URL:', e);
    }
}

/**
 * Gère le retour à la liste des tournois (FONCTION CORRIGEE)
 */
function retourListeTournois(notifyHeader = true) {
    // Éviter les appels multiples
    if (isLoadingTournois) {
        return;
    }

    const dashboardSection = document.getElementById('tournament-dashboard');
    const tournoiSection = document.getElementById('tournois');
    
    if (dashboardSection) dashboardSection.style.display = 'none';
    if (tournoiSection) tournoiSection.style.display = 'block';
    
    clearTournoiStorage();
    updateUrlWithTournoi(null);
    currentTournoiId = null;
    tournoiData = null;
    
    // Masquer le contenu du dashboard
    const dashboardContent = document.getElementById('dashboard-content');
    if (dashboardContent) dashboardContent.style.display = 'none';
    
    // Notifier le header seulement si demandé
    if (notifyHeader) {
        window.dispatchEvent(new Event('tournoiDeselected'));
    }
    
    // Charger la liste seulement si elle n'est pas déjà chargée
    if (!tournoiListLoaded) {
        chargerListeTournois();
    }
}

/**
 * Initialisation du carousel de logos
 */
function initLogoCarousel() {
    const logoSlide = document.querySelector(".logos-slide");
    const logosContainer = document.querySelector('.logos');
    
    if (logoSlide && logosContainer) {
        try {
            const copy = logoSlide.cloneNode(true);
            logosContainer.appendChild(copy);
        } catch (e) {
            console.warn('Erreur clonage logos:', e);
        }
    }
}

/**
 * Charge la liste des tournois via AJAX (FONCTION CORRIGEE)
 */
function chargerListeTournois() {
    // Éviter les chargements multiples
    if (isLoadingTournois) {
        return;
    }

    const loading = document.getElementById('loading-tournois');
    const container = document.getElementById('categories-tournoi');
    
    if (!container) return;
    
    // Vérifier si la liste est déjà chargée et visible
    if (tournoiListLoaded && container.children.length > 0) {
        return;
    }
    
    isLoadingTournois = true;
    showLoading(loading, container);
    
    if (typeof $ === 'undefined') {
        console.error('jQuery non chargé');
        hideLoading(loading, container);
        isLoadingTournois = false;
        return;
    }
    
    $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: { action: 'get_tournois_list' },
        timeout: 10000,
        success: function(response) {
            try {
                if (response && response.success) {
                    afficherListeTournois(response.data);
                    tournoiListLoaded = true;
                } else {
                    container.innerHTML = `<p class="no-tournaments">${response.data?.message || 'Aucun tournoi disponible'}</p>`;
                }
            } catch (e) {
                console.error('Erreur traitement réponse:', e);
                container.innerHTML = '<p class="no-tournaments">Erreur lors du traitement des données</p>';
            }
            hideLoading(loading, container);
            isLoadingTournois = false;
        },
        error: function(xhr, status, error) {
            console.error('Erreur AJAX:', status, error);
            container.innerHTML = '<p class="no-tournaments">Erreur lors du chargement des tournois</p>';
            hideLoading(loading, container);
            isLoadingTournois = false;
        }
    });
}

/**
 * Affiche la liste des tournois
 */
function afficherListeTournois(tournois) {
    const container = document.getElementById('categories-tournoi');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (tournois && tournois.length > 0) {
        tournois.forEach((tournoi, index) => {
            const li = document.createElement('li');
            li.className = 'tournoi-item';
            li.setAttribute('data-aos', 'fade-up');
            li.style.animation = `fadeIn 0.6s ease-out forwards ${index * 0.15}s`;
            li.style.opacity = '0';
            
            li.innerHTML = `
                <a class="tournoi-link" href="#" data-tournoi-id="${tournoi.id}" data-tournoi-name="${escapeHtml(tournoi.nom)}">
                    <span class="tournoi-name">${escapeHtml(tournoi.nom)}</span>
                </a>
            `;
            
            container.appendChild(li);
        });
        
        // Ajouter les événements de clic
        document.querySelectorAll('.tournoi-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const tournoiId = parseInt(this.getAttribute('data-tournoi-id'));
                const tournoiName = this.getAttribute('data-tournoi-name');
                
                if (!isNaN(tournoiId)) {
                    selectTournoiInternal(tournoiId, true);
                }
            });
        });
    } else {
        container.innerHTML = "<p class=\"no-tournaments\">Aucun tournoi disponible</p>";
    }
}

/**
 * Charge le dashboard d'un tournoi
 */
function chargerDashboardTournoi(tournoiId) {
    const loading = document.getElementById('loading-dashboard');
    const content = document.getElementById('dashboard-content');
    
    showLoading(loading, content);
    
    // Vérifier le cache
    const cachedData = getStoredTournoiData();
    if (cachedData && cachedData.tournoi && cachedData.tournoi.id == tournoiId) {
        afficherDashboardTournoi(cachedData);
        hideLoading(loading, content);
        return;
    }
    
    if (typeof $ === 'undefined') {
        console.error('jQuery non chargé');
        hideLoading(loading, content);
        return;
    }
    
    $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: { 
            action: 'get_tournoi_dashboard',
            tournoi_id: tournoiId 
        },
        timeout: 15000,
        success: function(response) {
            try {
                if (response && response.success) {
                    tournoiData = response.data;
                    storeTournoiData(response.data);
                    afficherDashboardTournoi(response.data);
                } else {
                    console.error('Erreur chargement tournoi:', response.data);
                    content.innerHTML = '<p class="error-message">Erreur lors du chargement du tournoi</p>';
                }
            } catch (e) {
                console.error('Erreur traitement réponse:', e);
                content.innerHTML = '<p class="error-message">Erreur lors du traitement des données</p>';
            }
            hideLoading(loading, content);
        },
        error: function(xhr, status, error) {
            console.error('Erreur AJAX dashboard:', status, error);
            content.innerHTML = '<p class="error-message">Erreur lors du chargement du dashboard</p>';
            hideLoading(loading, content);
        }
    });
}

/**
 * Affiche les données du dashboard
 */
function afficherDashboardTournoi(data) {
    if (!data || !data.tournoi) {
        console.error('Données du tournoi invalides');
        return;
    }

    const tournoi = data.tournoi;
    const now = new Date();

    // Titre
    updateElementText('tournament-title', tournoi.Nom || tournoi.nom || 'Tournoi sans nom');

    const backButton = document.querySelector('.back-button');
    if (backButton){
        backButton.style.display = 'block';
        const tournament_header = document.getElementById('tournament-header');
        tournament_header.appendChild(backButton);
    }

    // Dates et horaires
    if (tournoi.date_debut && tournoi.date_fin) {
        try {
            const dateDebut = new Date(tournoi.date_debut);
            const dateFin = new Date(tournoi.date_fin);
            
            const dateOpts = { day: '2-digit', month: '2-digit', year: 'numeric' };
            const timeOpts = { hour: '2-digit', minute: '2-digit' };

            // Formattage du début
            const debutDate = dateDebut.toLocaleDateString('fr-FR', dateOpts);
            const debutTime = dateDebut.toLocaleTimeString('fr-FR', timeOpts);

            // Formattage de la fin
            const finDate = dateFin.toLocaleDateString('fr-FR', dateOpts);
            const finTime = dateFin.toLocaleTimeString('fr-FR', timeOpts);

            // Chaîne finale
            const periodeTexte = `${debutDate} ${debutTime} – ${finDate} ${finTime}`;

            updateElementText('dates-text', periodeTexte);

            // Horaires
            const timeOptions = { hour: '2-digit', minute: '2-digit' };
            const heureDebut = dateDebut.toLocaleTimeString('fr-FR', timeOptions);
            const heureFin = dateFin.toLocaleTimeString('fr-FR', timeOptions);
            updateElementText('hours-text', `${heureDebut} – ${heureFin}`);
        } catch (e) {
            console.warn('Erreur formatage dates:', e);
            updateElementText('dates-text', 'Dates non disponibles');
            updateElementText('hours-text', 'Horaires non disponibles');
        }
    } else {
        updateElementText('dates-text', 'Dates non disponibles');
        updateElementText('hours-text', 'Horaires non disponibles');
    }


    // Statistiques et navigation
    const stats = data.statistiques || {};
    const jours = data.jours_tournoi || [];
    const navigation = data.navigation || {};
    
    // Mise à jour des liens de navigation avec id_tournoi
    setLinkWithTournoi('nav-equipes', navigation.equipes, currentTournoiId);
    setLinkWithTournoi('nav-poules', navigation.poules, currentTournoiId);
    setLinkWithTournoi('nav-playoffs', navigation.playoffs, currentTournoiId);
    setLinkWithTournoi('nav-classement', navigation.classement, currentTournoiId);
    
    // Mise à jour des statistiques
    updateElementText('stat-jours', stats.nb_jours || '0');
    updateElementText('stat-equipes', stats.nb_equipes || '0');
    updateElementText('stat-matchs', stats.nb_matchs || '0');
    
    // Affichage du programme par jours
    if (jours && jours.length > 0) {
        afficherProgrammeJours(jours);
    }
    
    // Affichage du contenu principal
    const dashboardContent = document.getElementById('dashboard-content');
    if (dashboardContent) {
        dashboardContent.style.display = 'block';
    }
    
    animerDashboard();
}


/**
 * Met à jour un élément texte
 */
function updateElementText(id, text) {
    const element = document.getElementById(id);
    if (element) element.textContent = text || '';
}

/**
 * Définit un lien avec le paramètre tournoi
 */
function setLinkWithTournoi(id, baseUrl, tournoiId) {
    const element = document.getElementById(id);
    if (element && baseUrl && tournoiId) {
        const separator = baseUrl.includes('?') ? '&' : '?';
        element.setAttribute('href', `${baseUrl}${separator}id_tournoi=${tournoiId}`);
    }
}

/**
 * Définit un lien simple
 */
function setLink(id, url) {
    const element = document.getElementById(id);
    if (element && url) element.setAttribute('href', url);
}

/**
 * Affiche le programme par jours
 */
function afficherProgrammeJours(jours) {
    const container = document.getElementById('schedule-container');
    const section = document.getElementById('schedule-section');
    
    if (!container || !section) return;
    
    // Définir la classe CSS selon le nombre de jours
    let cssClass = 'schedule-container';
    if (jours.length > 5) cssClass += ' many-days';
    else if (jours.length > 3) cssClass += ' medium-days';
    else cssClass += ' few-days';
    
    container.className = cssClass;
    container.innerHTML = '';
    
    jours.forEach((jour, index) => {
        const dayCard = document.createElement('div');
        dayCard.className = 'day-card';
        dayCard.setAttribute('data-aos', 'zoom-in');
        dayCard.setAttribute('data-aos-delay', index * 100);
        
        // Ajouter id_tournoi à l'URL si nécessaire
        let dayUrl = jour.url || '#';
        if (currentTournoiId && dayUrl !== '#') {
            const separator = dayUrl.includes('?') ? '&' : '?';
            dayUrl += `${separator}id_tournoi=${currentTournoiId}`;
        }
        
        dayCard.innerHTML = `
            <div class="day-header">
                <div class="calendar-icon">${escapeHtml(jour.jour_num || '')}</div>
                <div class="day-info">
                    <h4>${escapeHtml(jour.nom_jour || '')}</h4>
                    <span class="day-date">${escapeHtml(jour.date || '')}</span>
                </div>
            </div>
            <a href="${escapeHtml(dayUrl)}" class="day-button">
                <?=VOIR_LE_PROGRAMME?>
                <span class="button-arrow">→</span>
            </a>
        `;
        
        dayCard.style.animation = `fadeInScale 0.5s ease-out forwards ${index * 0.1}s`;
        dayCard.style.opacity = '0';
        container.appendChild(dayCard);
    });
    
    section.style.display = 'block';
}

/**
 * Anime le dashboard
 */
function animerDashboard() {
    const navCards = document.querySelectorAll('.nav-card');
    navCards.forEach((card, index) => {
        card.style.animation = `slideInUp 0.6s ease-out forwards ${index * 0.1}s`;
        card.style.opacity = '0';
    });
    
    // Ajouter l'effet ripple aux boutons
    document.querySelectorAll('.day-button').forEach(button => {
        button.removeEventListener('click', rippleHandler);
        button.addEventListener('click', rippleHandler);
    });
}

/**
 * Effet ripple sur les boutons
 */
function rippleHandler(e) {
    const ripple = document.createElement('span');
    ripple.classList.add('ripple-effect');
    
    const rect = this.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    
    ripple.style.width = ripple.style.height = `${size}px`;
    ripple.style.left = `${e.clientX - rect.left - size/2}px`;
    ripple.style.top = `${e.clientY - rect.top - size/2}px`;
    
    this.appendChild(ripple);
    
    setTimeout(() => {
        if (ripple.parentNode) ripple.remove();
    }, 600);
}

/**
 * Affiche le loader
 */
function showLoading(loading, container) {
    if (loading) loading.style.display = 'block';
    if (container) container.style.display = 'none';
}

/**
 * Masque le loader
 */
function hideLoading(loading, container) {
    if (loading) loading.style.display = 'none';
    if (container) container.style.display = 'block';
}

/**
 * Gestion du stockage des données du tournoi (FONCTIONS CORRIGEES)
 */
function storeTournoiData(data) {
    try {
        if (data) {
            sessionStorage.setItem(STORAGE_KEYS.TOURNOI_DATA, JSON.stringify(data));
        }
    } catch (e) {
        console.warn('Erreur stockage données tournoi:', e);
    }
}

function getStoredTournoiData() {
    try {
        const stored = sessionStorage.getItem(STORAGE_KEYS.TOURNOI_DATA);
        return stored ? JSON.parse(stored) : null;
    } catch (e) {
        console.warn('Erreur récupération données:', e);
        return null;
    }
}

function clearTournoiStorage() {
    try {
        sessionStorage.removeItem(STORAGE_KEYS.SELECTED_TOURNOI);
        sessionStorage.removeItem(STORAGE_KEYS.TOURNOI_DATA);
    } catch (e) {
        console.warn('Erreur suppression stockage:', e);
    }
}

/**
 * Fonctions utilitaires
 */
function escapeHtml(text) {
    if (typeof text !== 'string') return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Exposition des fonctions globales pour compatibilité avec le header
window.getTournoiSelectionne = function() {
    return getStoredTournoiId();
};

window.getTournoiData = function() {
    return getStoredTournoiData();
};

window.selectTournoi = function(tournoiId, tournoiName) {
    if (tournoiId && !isNaN(parseInt(tournoiId))) {
        selectTournoiInternal(parseInt(tournoiId), true);
        return true;
    }
    return false;
};

window.clearTournoiSelection = function() {
    retourListeTournois(true);
};

// Fonction pour synchroniser avec le header
window.notifyHeaderTournoiChange = function(tournoiId, tournoiName) {
    window.dispatchEvent(new CustomEvent('homeTournoiChanged', { 
        detail: { tournoiId: tournoiId, tournoiName: tournoiName } 
    }));
};
</script>