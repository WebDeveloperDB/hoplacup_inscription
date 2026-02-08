<?php
// Template pour l'affichage du programme des matchs avec AJAX
global $wpdb;
$baselink = site_url();

$tournoi_id = get_query_var('id_tournoi');
$jours_tournoi = [];

if (!empty($tournoi_id)) {
    $tournoi = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT DATE(Date_debut) as date_debut, DATE(Date_fin) as date_fin 
             FROM {$wpdb->prefix}tournois 
             WHERE id = %d",
            $tournoi_id
        )
    );

    if ($tournoi) {
        $start_date = new DateTime($tournoi->date_debut);
        $end_date = new DateTime($tournoi->date_fin);

        // Créer un intervalle d'un jour
        $interval = new DateInterval('P1D');
        $date_range = new DatePeriod($start_date, $interval, $end_date->modify('+1 day'));

        // Récupérer la langue actuelle
        $lang = hoplacup_get_current_lang();

        // Traductions des jours selon la langue
        $jours_traduits = [
            'fr' => [
                'Monday'    => 'Lundi',
                'Tuesday'   => 'Mardi',
                'Wednesday' => 'Mercredi',
                'Thursday'  => 'Jeudi',
                'Friday'    => 'Vendredi',
                'Saturday'  => 'Samedi',
                'Sunday'    => 'Dimanche'
            ],
            'en' => [
                'Monday'    => 'Monday',
                'Tuesday'   => 'Tuesday',
                'Wednesday' => 'Wednesday',
                'Thursday'  => 'Thursday',
                'Friday'    => 'Friday',
                'Saturday'  => 'Saturday',
                'Sunday'    => 'Sunday'
            ],
            'de' => [
                'Monday'    => 'Montag',
                'Tuesday'   => 'Dienstag',
                'Wednesday' => 'Mittwoch',
                'Thursday'  => 'Donnerstag',
                'Friday'    => 'Freitag',
                'Saturday'  => 'Samstag',
                'Sunday'    => 'Sonntag'
            ]
        ];

        // Par défaut, on tombe sur le français si langue inconnue
        $jours_localises = $jours_traduits[$lang] ?? $jours_traduits['fr'];

        // Générer la liste des jours du tournoi
        foreach ($date_range as $date) {
            $jour_anglais = $date->format('l'); // Exemple : Monday
            $jour_abreviation = strtolower($date->format('D')); // Ex: 'mon'
            $jour_nom = $jours_localises[$jour_anglais] ?? $jour_anglais;
            $jour_date = $date->format('d-m'); // Ex: '31-05'
            $jour_num = $date->format('d'); // Ex: '31'

            $jours_tournoi[] = [
                'nom_jour' => $jour_nom,
                'abreviation' => $jour_abreviation,
                'date' => $jour_date,
                'jour_num' => $jour_num,
                'url' => $baselink . '/home-division/programme/?jour=' . $jour_abreviation . '&jour_num=' . $jour_date,
            ];
        }
    }
}

// Récupération des paramètres GET
$jour_param = isset($_GET['jour']) ? strtolower($_GET['jour']) : (isset($jours_tournoi[0]) ? $jours_tournoi[0]['abreviation'] : 'mon');
$jour_num_param = isset($_GET['jour_num']) ? $_GET['jour_num'] : (isset($jours_tournoi[0]) ? $jours_tournoi[0]['date'] : '');

?>

<main class="container">
    <!-- En-tête avec titre stylisé -->
    <div class="playoffs-header">
        <h1 class="playoffs-title"><?= PROGRAMME2 ?> <?= htmlspecialchars($division) ?></h1>
    </div>

    <!-- Sélecteur de jours amélioré avec système de navigation par onglets -->
    <div class="days-tabs-wrapper">
        <div class="days-tabs-container">
            <div class="days-tabs-scroll">
                <div class="days-tabs">
                    <?php foreach ($jours_tournoi as $index => $jour_tournoi) : 
                        $jourAbreviation = $jour_tournoi['abreviation']; // Ex: 'fri'
                        $jourDate = $jour_tournoi['date']; // Ex: '31-05'
                        $isActive = ($jour_param === $jourAbreviation && $jour_num_param === $jourDate);
                    ?>
                        <div class="day-tab<?= $isActive ? ' active' : '' ?>" 
                             data-jour="<?= $jourAbreviation ?>" 
                             data-jour-num="<?= $jour_tournoi['jour_num'] ?>" 
                             data-date="<?= $jourDate ?>">
                            <div class="day-name"><?= htmlspecialchars($jour_tournoi['nom_jour']) ?></div>
                            <div class="day-date"><?= $jourDate ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="tab-arrow tab-arrow-left" aria-label="Défiler vers la gauche">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="tab-arrow tab-arrow-right" aria-label="Défiler vers la droite">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <div class="terrains-tabs-wrapper">
        <div class="terrains-tabs-container">
            <div class="terrains-tabs-scroll">
                <div class="terrains-tabs">
                    <div class="terrain-tab active" data-terrain="all">
                        <div class="terrain-name"><?= TOUS_TERRAINS ?></div>
                    </div>
                    <!-- Les autres onglets de terrains seront ajoutés dynamiquement via JavaScript -->
                </div>
            </div>
            <button class="tab-arrow tab-arrow-left terrain-arrow-left" aria-label="Défiler vers la gauche">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="tab-arrow tab-arrow-right terrain-arrow-right" aria-label="Défiler vers la droite">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <!-- Formulaire caché pour maintenir la compatibilité avec le système existant -->
    <form action="" method="get" id="selectionForm" style="display: none;">
        <input type="hidden" name="jour" id="jour" value="<?= htmlspecialchars($jour_param) ?>">
        <input type="hidden" name="jour_num" id="jour_num" value="<?= htmlspecialchars($jour_num_param) ?>">
        <input type="hidden" name="terrain" id="terrain" value="all">
        <input type="hidden" name="id_tournoi" value="<?= htmlspecialchars($tournoi_id) ?>">
    </form>

    <!-- Zone de chargement -->
    <div id="loading-indicator">
        <i class="fas fa-spinner fa-pulse"></i> Chargement
    </div>

    <!-- Conteneur pour les résultats des matchs (sera rempli par AJAX) -->
    <div id="matches-container"></div>
    
    <!-- Modèle pour les matchs vides -->
    <template id="no-matches-template">
        <div class="no-matches">
            <div class="no-matches-icon">
                <i class="fas fa-calendar-times"></i>
            </div>
            <div class="no-matches-text">
                <?= AUCUN_MATCH_DISPONIBLE ?>
            </div>
        </div>
    </template>

    <!-- Modèle pour un groupe de terrain -->
    <template id="terrain-group-template">
        <div class="terrain-group">
            <h3 class="terrain-name"></h3>
            <div class="matches-table-container">
                <table class="matches-table">
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </template>

    <!-- Modèle pour un match -->
    <template id="match-template">
        <!-- En-tête du match avec horaire -->
        <tr class="match-header-row">
            <td colspan="7" class="match-header">
                <div class="match-details">
                    <span class="match-time" style="color:black;font-weight:bold;"></span>
                </div>
            </td>
        </tr>
        
        <!-- Informations des équipes -->
        <tr class="equipe-info">
            <!-- Logo Équipe 1 -->
            <td class="logoEquipe">
                <img class="logo-eq1" alt="Logo équipe 1" />
            </td>

            <!-- Nom Équipe 1 -->
            <td class="nomEquipe">
                <a class="nom-eq1-link" href=""></a>
            </td>

            <!-- Score Équipe 1 -->
            <td class="scoreEquipe score-eq1"></td>

            <!-- Séparateur -->
            <td class="separateur1">-</td>

            <!-- Score Équipe 2 -->
            <td class="scoreEquipe score-eq2"></td>

            <!-- Nom Équipe 2 -->
            <td class="nomEquipe">
                <a class="nom-eq2-link" href=""></a>
            </td>

            <!-- Logo Équipe 2 -->
            <td class="logoEquipe">
                <img class="logo-eq2" alt="Logo équipe 2" />
            </td>
        </tr>
    </template>

    <!-- Espace supplémentaire en bas de page -->
    <div class="section-spacer"></div>
</main>

<!-- Ajout de jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
jQuery(document).ready(function($) {
    // Cache des éléments DOM fréquemment utilisés
    const DOM = {
        // Éléments des terrains
        terrains: {
            tabsScroll: $('.terrains-tabs-scroll'),
            tabsContainer: $('.terrains-tabs'),
            arrowLeft: $('.terrain-arrow-left'),
            arrowRight: $('.terrain-arrow-right')
        },
        // Éléments des jours
        days: {
            tabsScroll: $('.days-tabs-scroll'),
            tabsContainer: $('.days-tabs'),
            tabs: $('.day-tab'),
            arrowLeft: $('.tab-arrow-left'),
            arrowRight: $('.tab-arrow-right')
        },
        // Éléments généraux
        matchesContainer: $('#matches-container'),
        loadingIndicator: $('#loading-indicator'),
        hiddenFields: {
            terrain: $('#terrain'),
            jour: $('#jour'),
            jourNum: $('#jour_num')
        },
        // Templates
        templates: {
            match: document.querySelector('#match-template'),
            terrainGroup: document.querySelector('#terrain-group-template'),
            noMatches: document.querySelector('#no-matches-template')
        }
    };
    
    // Configuration et états
    const CONFIG = {
        tournoi_id: '<?php echo $tournoi_id; ?>',
        adminAjaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
        defaultLogo: 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg',
        tabCount: DOM.days.tabs.length
    };
    
    // État de l'application
    const STATE = {
        availableTerrains: [],
        currentSelectedTerrain: 'all',
        isLoading: false,
        allMatches: [] // Stocker tous les matchs pour les différents groupements
    };

    // ======================================================
    // Utilitaires
    // ======================================================
    const utils = {
        // Debounce pour limiter les appels fréquents
        debounce(func, wait) {
            let timeout;
            return function() {
                const context = this, args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(context, args), wait);
            };
        },
        
        // Trier les terrains alphabétiquement avec règles complexes
        sortTerrains(a, b) {
            const regexLettre = /Terrain\s+([A-Za-z])/i;
            const regexChiffre = /Terrain\s+(\d+)/i;
            
            const matchLetterA = a.match(regexLettre);
            const matchLetterB = b.match(regexLettre);
            const matchNumberA = a.match(regexChiffre);
            const matchNumberB = b.match(regexChiffre);
            
            // Lettres sont triées entre elles
            if (matchLetterA && matchLetterB) {
                return matchLetterA[1].localeCompare(matchLetterB[1]);
            }
            
            // Chiffres sont triés entre eux
            if (matchNumberA && matchNumberB) {
                return parseInt(matchNumberA[1]) - parseInt(matchNumberB[1]);
            }
            
            // Lettres avant chiffres
            if (matchLetterA && matchNumberB) return -1;
            if (matchNumberA && matchLetterB) return 1;
            
            // Fallback: tri alphabétique standard
            return a.localeCompare(b);
        },
        
        // Formater le temps pour les horaires de matchs
        formatMatchTime(timeString) {
            if (!timeString) return 'Horaire non défini';
            
            const date = new Date(timeString);
            return `${date.getHours().toString().padStart(2, '0')}:${date.getMinutes().toString().padStart(2, '0')}`;
        },
        
        // Obtenir le nom d'équipe formaté
        getFormattedTeamName(match, isFirstTeam) {
            const prefix = isFirstTeam ? '1' : '2';
            const nomEquipe = match[`Nom_Equipe${prefix}`];
            const pouleOrigin = match[`poule_origin_nom${prefix}`];
            const classement = match[`classement_origin${prefix}`];
            
            if (nomEquipe) return nomEquipe;
            
            if (pouleOrigin) {
                const suffix = classement == 1 ? 'er' : 'eme';
                return `${pouleOrigin} ${classement}${suffix}`;
            }
            
            return 'Équipe non définie';
        },
        
        // Extraire les paramètres d'URL
        getUrlParams() {
            const url = new URL(window.location.href);
            return {
                jour: url.searchParams.get('jour'),
                jourNum: url.searchParams.get('jour_num'),
                terrain: url.searchParams.get('terrain') || 'all'
            };
        },
        
        // Mettre à jour les paramètres d'URL
        updateUrlParams(params) {
            const url = new URL(window.location.href);
            
            Object.entries(params).forEach(([key, value]) => {
                if (value !== null && value !== undefined) {
                    url.searchParams.set(key, value);
                }
            });
            
            window.history.pushState({}, '', url.toString());
        },

        // Trier les matchs par horaire puis par terrain
        sortMatchesByTimeAndTerrain(matches) {
            return matches.sort((a, b) => {
                // Tri par horaire d'abord
                const timeA = new Date(a.Horaire_depart).getTime();
                const timeB = new Date(b.Horaire_depart).getTime();
                
                if (timeA !== timeB) {
                    return timeA - timeB;
                }
                
                // Si même horaire, tri par terrain
                const terrainA = a.Terrain_Nom || "Terrain non défini";
                const terrainB = b.Terrain_Nom || "Terrain non défini";
                
                return this.sortTerrains(terrainA, terrainB);
            });
        }
    };

    // ======================================================
    // Gestion des terrains
    // ======================================================
    const terrainManager = {
        createTabs(terrains) {
            // Vider les onglets existants sauf "Tous les terrains"
            DOM.terrains.tabsContainer.find('.terrain-tab:not([data-terrain="all"])').remove();
            
            if (!terrains.length) {
                this.configureTabs();
                this.updateArrowVisibility();
                return;
            }
            
            // Créer un fragment pour améliorer les performances
            const fragment = document.createDocumentFragment();
            
            // Ajouter un onglet pour chaque terrain
            terrains.forEach(terrain => {
                const terrainTab = document.createElement('div');
                terrainTab.className = 'terrain-tab';
                terrainTab.setAttribute('data-terrain', terrain);
                
                const terrainName = document.createElement('div');
                terrainName.className = 'terrain-name';
                terrainName.textContent = terrain;
                
                terrainTab.appendChild(terrainName);
                fragment.appendChild(terrainTab);
            });
            
            // Ajouter tous les onglets au conteneur
            DOM.terrains.tabsContainer.append(fragment);
            
            // Réinitialiser à "Tous les terrains" à chaque changement de jour
            STATE.currentSelectedTerrain = 'all';
            
            // Marquer l'onglet actif
            $('.terrain-tab').removeClass('active');
            $(`.terrain-tab[data-terrain="${STATE.currentSelectedTerrain}"]`).addClass('active');
            
            // Mettre à jour le champ caché
            DOM.hiddenFields.terrain.val(STATE.currentSelectedTerrain);
            
            // Configurer les onglets et mettre à jour la visibilité des flèches
            this.configureTabs();
            this.updateArrowVisibility();
            this.attachEvents();
        },
        
        configureTabs() {
            // Différent affichage basé sur le nombre d'onglets et la largeur d'écran
            const hasFewTabs = $('.terrain-tab').length <= 5 && window.innerWidth >= 768;
            DOM.terrains.tabsContainer.toggleClass('few-tabs', hasFewTabs);
        },
        
        attachEvents() {
            // Délégation d'événements pour meilleure performance
            DOM.terrains.tabsContainer.off('click', '.terrain-tab').on('click', '.terrain-tab', function() {
                const $this = $(this);
                const terrainId = $this.data('terrain');
                
                // Mettre à jour l'état actif
                $('.terrain-tab').removeClass('active');
                $this.addClass('active');
                
                // Mettre à jour le champ caché
                DOM.hiddenFields.terrain.val(terrainId);
                
                // Mettre à jour la variable courante
                STATE.currentSelectedTerrain = terrainId;
                
                // Mettre à jour l'URL
                utils.updateUrlParams({ terrain: terrainId });
                
                // Regrouper et afficher les matchs selon le terrain sélectionné
                matchManager.displayMatchesWithGrouping();
            });
        },
        
        scrollToActive() {
            const $activeTab = $('.terrain-tab.active');
            if (!$activeTab.length || DOM.terrains.tabsContainer.hasClass('few-tabs')) return;
            
            const containerWidth = DOM.terrains.tabsScroll.width();
            const tabOffset = $activeTab.position().left;
            const tabWidth = $activeTab.outerWidth();
            
            // Centrer l'onglet actif
            const scrollPos = tabOffset - (containerWidth / 2) + (tabWidth / 2);
            
            DOM.terrains.tabsScroll.animate({ scrollLeft: scrollPos }, 300);
        },
        
        updateArrowVisibility() {
            const $scroll = DOM.terrains.tabsScroll;
            const scrollWidth = $scroll[0].scrollWidth;
            const containerWidth = $scroll.outerWidth();
            
            // Si tous les onglets sont visibles, masquer les deux flèches
            if (scrollWidth <= containerWidth) {
                DOM.terrains.arrowLeft.fadeOut(200);
                DOM.terrains.arrowRight.fadeOut(200);
                return;
            }
            
            // Gérer la visibilité des flèches en fonction de la position de défilement
            const scrollLeft = $scroll.scrollLeft();
            const maxScroll = scrollWidth - containerWidth;
            
            DOM.terrains.arrowLeft.toggle(scrollLeft > 10);
            DOM.terrains.arrowRight.toggle(scrollLeft < maxScroll - 10);
        },
        
        setupArrowNavigation() {
            // Gestion des événements pour les flèches de navigation des terrains
            DOM.terrains.arrowLeft.on('click', () => {
                const currentScroll = DOM.terrains.tabsScroll.scrollLeft();
                const tabWidth = $('.terrain-tab').first().outerWidth(true) || 100;
                
                DOM.terrains.tabsScroll.animate({
                    scrollLeft: Math.max(0, currentScroll - tabWidth * 2)
                }, 300);
            });
            
            DOM.terrains.arrowRight.on('click', () => {
                const currentScroll = DOM.terrains.tabsScroll.scrollLeft();
                const tabWidth = $('.terrain-tab').first().outerWidth(true) || 100;
                const maxScroll = DOM.terrains.tabsScroll[0].scrollWidth - DOM.terrains.tabsScroll.outerWidth();
                
                DOM.terrains.tabsScroll.animate({
                    scrollLeft: Math.min(maxScroll, currentScroll + tabWidth * 2)
                }, 300);
            });
            
            // Gestion du défilement pour les flèches des terrains
            DOM.terrains.tabsScroll.on('scroll', () => this.updateArrowVisibility());
        }
    };

    // ======================================================
    // Gestion des jours
    // ======================================================
    const dayManager = {
        configureTabs() {
            // Différent affichage basé sur le nombre d'onglets et la largeur d'écran
            const hasFewTabs = CONFIG.tabCount <= 3 && window.innerWidth >= 768;
            DOM.days.tabsContainer.toggleClass('few-tabs', hasFewTabs);
        },
        
        scrollToActive() {
            const $activeTab = $('.day-tab.active');
            if (!$activeTab.length || DOM.days.tabsContainer.hasClass('few-tabs')) return;
            
            const containerWidth = DOM.days.tabsScroll.width();
            const tabOffset = $activeTab.position().left;
            const tabWidth = $activeTab.outerWidth();
            
            // Centrer l'onglet actif
            const scrollPos = tabOffset - (containerWidth / 2) + (tabWidth / 2);
            
            DOM.days.tabsScroll.animate({ scrollLeft: scrollPos }, 300);
        },
        
        updateArrowVisibility() {
            const $scroll = DOM.days.tabsScroll;
            const scrollWidth = $scroll[0].scrollWidth;
            const containerWidth = $scroll.outerWidth();
            
            // Si tous les onglets sont visibles, masquer les deux flèches
            if (scrollWidth <= containerWidth) {
                DOM.days.arrowLeft.fadeOut(200);
                DOM.days.arrowRight.fadeOut(200);
                return;
            }
            
            // Gérer la visibilité des flèches en fonction de la position de défilement
            const scrollLeft = $scroll.scrollLeft();
            const maxScroll = scrollWidth - containerWidth;
            
            DOM.days.arrowLeft.toggle(scrollLeft > 10);
            DOM.days.arrowRight.toggle(scrollLeft < maxScroll - 10);
        },
        
        setupArrowNavigation() {
            // Gestion des flèches de navigation
            DOM.days.arrowLeft.on('click', () => {
                const currentScroll = DOM.days.tabsScroll.scrollLeft();
                const tabWidth = DOM.days.tabs.first().outerWidth(true) || 100;
                
                DOM.days.tabsScroll.animate({
                    scrollLeft: Math.max(0, currentScroll - tabWidth * 2)
                }, 300);
            });
            
            DOM.days.arrowRight.on('click', () => {
                const currentScroll = DOM.days.tabsScroll.scrollLeft();
                const tabWidth = DOM.days.tabs.first().outerWidth(true) || 100;
                const maxScroll = DOM.days.tabsScroll[0].scrollWidth - DOM.days.tabsScroll.outerWidth();
                
                DOM.days.tabsScroll.animate({
                    scrollLeft: Math.min(maxScroll, currentScroll + tabWidth * 2)
                }, 300);
            });
            
            // Gestion du défilement pour les flèches
            DOM.days.tabsScroll.on('scroll', () => this.updateArrowVisibility());
        },
        
        attachEvents() {
            // Clic sur les onglets de jours
            DOM.days.tabs.on('click', function() {
                const $this = $(this);
                const jourAbreviation = $this.data('jour');
                const jourDate = $this.data('date');
                const jourNum = $this.data('jour-num');
                
                // Mettre à jour l'état actif
                DOM.days.tabs.removeClass('active');
                $this.addClass('active');
                
                // Mettre à jour les champs cachés
                DOM.hiddenFields.jour.val(jourAbreviation);
                DOM.hiddenFields.jourNum.val(jourDate);
                
                // Mettre à jour l'URL
                utils.updateUrlParams({
                    jour: jourAbreviation,
                    jour_num: jourDate,
                    terrain: 'all',  // Reset à "tous les terrains" lors du changement de jour
                    id_tournoi: CONFIG.tournoi_id
                });
                
                // Réinitialiser la sélection du terrain à "Tous les terrains"
                STATE.currentSelectedTerrain = 'all';
                DOM.hiddenFields.terrain.val('all');
                
                // Charger les matchs
                matchManager.loadMatches(jourNum);
            });
        }
    };

    // ======================================================
    // Gestion des matchs
    // ======================================================
    const matchManager = {
        createMatchElement(match, tournoi_id, showTerrain = false) {
            const matchElement = document.importNode(DOM.templates.match.content, true);

            // 1. Horaire et informations de la poule
            const timeEl = matchElement.querySelector('.match-time');

            // On vide d'abord le contenu existant
            timeEl.textContent = '';

            // Récupération des identifiants et noms de phase/poule
            const phaseId = match.Phase_id;
            const phaseNom = match.Phase_nom;
            const pouleId = match.Poules_ID;
            const pouleNom = nettoyer_poule_nom_js(match.Poule_Nom);

            // Création du lien vers la poule
            const pouleLink = document.createElement('a');
            pouleLink.href = `/home-division/${match.is_playoff == 1 ? 'playoffs' : 'poules'}/?id_tournoi=${tournoi_id}&phase=${phaseId}&poule=${pouleId}`;
            pouleLink.textContent = `${phaseNom} – ${pouleNom}`;
            pouleLink.style.color = 'black';
            pouleLink.style.marginRight = '5px';

            // On affiche d'abord le nom de la phase et de la poule
            timeEl.appendChild(pouleLink);

            // Puis on ajoute l'horaire
            let timeText = ' ' + utils.formatMatchTime(match.Horaire_depart);
            
            // Si on doit afficher le terrain (mode groupement par poule)
            if (showTerrain) {
                const terrainNom = match.Terrain_Nom || "Terrain non défini";
                timeText += ` - ${terrainNom}`;
            }
            
            const timeTextNode = document.createTextNode(timeText);
            timeEl.appendChild(timeTextNode);
            
            // 3. Équipe 1
            const logo1 = match.Logo_Club1 || CONFIG.defaultLogo;
            const logoEl1 = matchElement.querySelector('.logo-eq1');
            logoEl1.src = logo1;
            logoEl1.alt = `Logo ${match.Nom_Equipe1 || ''}`;
            
            const nomEquipe1 = utils.getFormattedTeamName(match, true);
            const linkEl1 = matchElement.querySelector('.nom-eq1-link');
            linkEl1.textContent = nomEquipe1;
            linkEl1.href = `/home-division/equipes?id_tournoi=${tournoi_id}&id_equipe=${match.Id_eq1}`;
            
            matchElement.querySelector('.score-eq1').textContent = match.Score_e1 !== null ? match.Score_e1 : '';
            
            // 4. Équipe 2
            const logo2 = match.Logo_Club2 || CONFIG.defaultLogo;
            const logoEl2 = matchElement.querySelector('.logo-eq2');
            logoEl2.src = logo2;
            logoEl2.alt = `Logo ${match.Nom_Equipe2 || ''}`;
            
            const nomEquipe2 = utils.getFormattedTeamName(match, false);
            const linkEl2 = matchElement.querySelector('.nom-eq2-link');
            linkEl2.textContent = nomEquipe2;
            linkEl2.href = `/home-division/equipes?id_tournoi=${tournoi_id}&id_equipe=${match.Id_eq2}`;
            
            matchElement.querySelector('.score-eq2').textContent = match.Score_e2 !== null ? match.Score_e2 : '';
            
            return matchElement;
        },
        
        loadMatches(jourNum) {
            if (STATE.isLoading) return;
            
            STATE.isLoading = true;
            DOM.loadingIndicator.show();
            DOM.matchesContainer.empty();
            
            $.ajax({
                url: CONFIG.adminAjaxUrl,
                type: 'POST',
                data: {
                    'action': 'get_matchs_ajax',
                    'id_tournoi': CONFIG.tournoi_id,
                    'jour_num': jourNum
                },
                success: (response) => {
                    STATE.isLoading = false;
                    DOM.loadingIndicator.hide();
                    
                    if (response.success && response.data.matchs && response.data.matchs.length > 0) {
                        this.processMatchesResponse(response);
                    } else {
                        this.showNoMatchesMessage();
                    }
                },
                error: () => {
                    STATE.isLoading = false;
                    DOM.loadingIndicator.hide();
                    DOM.matchesContainer.html('<div class="error-message">Une erreur est survenue lors du chargement des matchs.</div>');
                    
                    // Réinitialiser les onglets de terrains
                    terrainManager.createTabs([]);
                }
            });
        },
        
        processMatchesResponse(response) {
            // Stocker tous les matchs pour les regroupements
            STATE.allMatches = response.data.matchs;
            
            // Extraire et trier la liste des terrains
            const terrainsSet = new Set();
            response.data.matchs.forEach(match => {
                const terrainNom = match.Terrain_Nom || "Terrain non défini";
                terrainsSet.add(terrainNom);
            });
            
            // Mettre à jour les terrains disponibles
            STATE.availableTerrains = Array.from(terrainsSet).sort(utils.sortTerrains);
            
            // Créer les onglets de terrains
            terrainManager.createTabs(STATE.availableTerrains);
            
            // Afficher les matchs avec le bon groupement
            this.displayMatchesWithGrouping();
        },
        
        displayMatchesWithGrouping() {
            DOM.matchesContainer.empty();
            
            if (STATE.currentSelectedTerrain === 'all') {
                // Affichage de tous les matchs dans un seul groupe
                this.displayAllMatchesInOneGroup();
            } else {
                // Groupement par terrain (comportement existant)
                this.displayMatchesGroupedByTerrain();
            }
        },
        
        displayAllMatchesInOneGroup() {
            // Créer un seul groupe pour tous les matchs
            const allMatchesGroup = document.importNode(DOM.templates.terrainGroup.content, true);
            
            // Titre du groupe
            allMatchesGroup.querySelector('.terrain-name').textContent = '<?= TOUS_TERRAINS ?>';
            
            const tbody = allMatchesGroup.querySelector('tbody');
            
            // Trier tous les matchs par horaire puis par terrain
            const matchesTriés = utils.sortMatchesByTimeAndTerrain(STATE.allMatches);
            
            // Ajouter chaque match au groupe (avec affichage du terrain)
            matchesTriés.forEach(match => {
                tbody.appendChild(this.createMatchElement(match, CONFIG.tournoi_id, true));
            });
            
            DOM.matchesContainer.append(allMatchesGroup);
        },
        
        displayMatchesGroupedByTerrain() {
            // Comportement existant : groupement par terrain
            const matchsParTerrain = new Map();
            
            STATE.allMatches.forEach(match => {
                const terrainNom = match.Terrain_Nom || "Terrain non défini";
                
                // Filtrer selon le terrain sélectionné
                if (STATE.currentSelectedTerrain !== 'all' && terrainNom !== STATE.currentSelectedTerrain) {
                    return;
                }
                
                if (!matchsParTerrain.has(terrainNom)) {
                    matchsParTerrain.set(terrainNom, []);
                }
                
                matchsParTerrain.get(terrainNom).push(match);
            });
            
            // Trier les noms de terrains
            const terrainsSorted = Array.from(matchsParTerrain.keys()).sort(utils.sortTerrains);
            
            // Utiliser DocumentFragment pour améliorer les performances DOM
            const fragment = document.createDocumentFragment();
            
            // Créer un groupe pour chaque terrain dans l'ordre trié
            terrainsSorted.forEach(terrainNom => {
                const terrainGroup = document.importNode(DOM.templates.terrainGroup.content, true);
                
                terrainGroup.querySelector('.terrain-name').textContent = terrainNom;
                
                const tbody = terrainGroup.querySelector('tbody');
                
                // Ajouter chaque match au groupe (sans affichage du terrain)
                matchsParTerrain.get(terrainNom).forEach(match => {
                    tbody.appendChild(this.createMatchElement(match, CONFIG.tournoi_id, false));
                });
                
                fragment.appendChild(terrainGroup);
            });
            
            DOM.matchesContainer.append(fragment);
        },
        
        showNoMatchesMessage() {
            // Afficher message "pas de match"
            const noMatchesElement = document.importNode(DOM.templates.noMatches.content, true);
            DOM.matchesContainer.append(noMatchesElement);
            
            // Réinitialiser les onglets de terrains
            terrainManager.createTabs([]);
        }
    };

    // ======================================================
    // Gestionnaire d'événements d'historique et de redimensionnement de la fenêtre
    // ======================================================
    const eventManager = {
        setupWindowEvents() {
            // Gestion des changements d'URL (navigation avec boutons précédent/suivant)
            $(window).on('popstate', () => {
                const params = utils.getUrlParams();
                
                if (params.jour && params.jourNum) {
                    // Mettre à jour l'onglet actif pour le jour
                    DOM.days.tabs.removeClass('active');
                    $(`.day-tab[data-jour="${params.jour}"][data-date="${params.jourNum}"]`).addClass('active');
                    
                    // Mettre à jour les champs cachés
                    DOM.hiddenFields.jour.val(params.jour);
                    DOM.hiddenFields.jourNum.val(params.jourNum);
                    
                    // Faire défiler jusqu'à l'onglet jour actif
                    dayManager.scrollToActive();
                    
                    // Mettre à jour l'onglet actif pour le terrain
                    $('.terrain-tab').removeClass('active');
                    $(`.terrain-tab[data-terrain="${params.terrain}"]`).addClass('active');
                    
                    // Mettre à jour le champ caché pour le terrain
                    DOM.hiddenFields.terrain.val(params.terrain);
                    STATE.currentSelectedTerrain = params.terrain;
                    
                    // Faire défiler jusqu'à l'onglet terrain actif
                    terrainManager.scrollToActive();
                    
                    // Charger les matchs
                    const jourNumForAjax = $('.day-tab.active').data('jour-num');
                    matchManager.loadMatches(jourNumForAjax);
                }
            });
            
            // Gestion du redimensionnement avec debounce
            $(window).on('resize', utils.debounce(() => {
                dayManager.configureTabs();
                terrainManager.configureTabs();
                dayManager.updateArrowVisibility();
                terrainManager.updateArrowVisibility();
            }, 200));
        }
    };

    // ======================================================
    // Initialisation
    // ======================================================
    function init() {
        // Configuration initiale des onglets
        dayManager.configureTabs();
        dayManager.updateArrowVisibility();
        
        // Mettre en place les écouteurs d'événements
        dayManager.setupArrowNavigation();
        dayManager.attachEvents();
        terrainManager.setupArrowNavigation();
        eventManager.setupWindowEvents();
        
        // Vérifier les paramètres d'URL pour le terrain
        const params = utils.getUrlParams();
        if (params.terrain) {
            STATE.currentSelectedTerrain = params.terrain;
            DOM.hiddenFields.terrain.val(params.terrain);
        }
        
        // Charger les matchs initiaux
        const jourNumInitial = $('.day-tab.active').data('jour-num');
        if (jourNumInitial) {
            matchManager.loadMatches(jourNumInitial);
        }
        
        // Faire défiler jusqu'aux onglets actifs après un court délai
        setTimeout(() => {
            dayManager.scrollToActive();
            terrainManager.scrollToActive();
        }, 100);
    }
    
    // Démarrer l'application
    init();
});

function nettoyer_poule_nom_js(poule_nom) {
    var match = poule_nom.match(/^(.*?)\s*\(.*?\)$/);
    if (match && match[1].trim() !== '') {
        return match[1].trim();
    }
    return poule_nom;
}
</script>