<?php
global $wpdb;
$logo_id = 1;
$logo_header = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}logos WHERE ID = %d", $logo_id));

if ($logo_header) {
    $url_logo_header = home_url($logo_header->fichier);
} else {
    $url_logo_header = plugin_dir_url(__FILE__) . ''; // Image par défaut
}

$logos_sponsor = $wpdb->get_results("
SELECT * 
FROM {$wpdb->prefix}logos 
WHERE type = 'sponsor'
ORDER BY ordre_affichage ASC
");
?>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<header>
    <!-- Section gauche : Logo et nom abrégé ou emblème -->
    <div class="header-left">
        <img src="<?= esc_url($url_logo_header) ?>" alt="Logo Tournoi Water Polo">
        <div class="titre-tournoi">MULHOUSE WATER-POLO</div>
    </div>

    <!-- Section centrale : Informations sur le tournoi -->
    <div class="header-center">
        <!-- Nom du tournoi -->
        <div class="tournoi-nom" id="tournoi-nom">CHARGE</div>
        <!-- Statut affiché par JS -->
        <div class="tournoi-status" id="tournoi-status">CHARGE</div>
        <!-- Période du tournoi -->
        <div class="periode-tournoi" id="periode-tournoi">CHARGE</div>
        <!-- Zone pour le compte à rebours, si nécessaire -->
        <div id="tournoi-countdown"></div>
    </div>

    <!-- Section droite : Horloge actuelle et Date -->
    <div class="header-right">
        <div class="horloge-server" id="horloge-server">--:--:--</div>
        <div class="date-actuelle" id="date-actuelle">CHARGE</div>
    </div>
</header>

<main>
    <!-- Le contenu des matchs à venir sera injecté ici via JavaScript -->
    <div id="matchs-container" class="matchs-container">
        <!-- Message de chargement initial -->
        <div id="loading-container" class="loading-container">
            <div class="loader"></div>
            <p>Chargement des données du tournoi...</p>
        </div>
    </div>
</main>

<footer>
<section class="sponsors-section">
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
</footer>

<script>

document.addEventListener('DOMContentLoaded', function() {
    // Clone du carousel de logos pour l'animation
    var copy = document.querySelector(".logos-slide").cloneNode(true);
    document.querySelector('.logos').appendChild(copy);
});

var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php','relative')); ?>;

document.addEventListener('DOMContentLoaded', () => {
    let heureServeur = null;              // Heure actuelle récupérée du serveur
    let tournamentCountdownSeconds = null; // Temps restant (en secondes) avant le début du tournoi
    let selectedTournament = null;         // Tournoi sélectionné par l'utilisateur
    var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php','relative')); ?>;

    // Fonction pour créer le bouton du sélecteur de tournoi en haut à droite
    const createTournamentSelectorButton = () => {
        // Vérifier si le bouton existe déjà
        let selectorButton = document.getElementById('tournament-selector-button');
        
        if (!selectorButton) {
            // Créer le bouton du sélecteur
            selectorButton = document.createElement('button');
            selectorButton.id = 'tournament-selector-button';
            selectorButton.className = 'tournament-selector-button';
            selectorButton.innerHTML = '<span>Tournoi</span>';
            
            // Ajouter le bouton à l'en-tête (dans la section droite)
            const headerRight = document.querySelector('.header-right');
            if (headerRight) {
                // Insérer le bouton avant l'horloge
                const clockElement = headerRight.querySelector('.horloge-server');
                if (clockElement) {
                    headerRight.insertBefore(selectorButton, clockElement);
                } else {
                    headerRight.prepend(selectorButton);
                }
            }
            
            // Ajouter l'événement au clic sur le bouton
            selectorButton.addEventListener('click', (e) => {
                e.preventDefault();
                deselectCurrentTournament();
            });
        }
        
        return selectorButton;
    };
    
    // Fonction pour désélectionner le tournoi actuel lorsqu'on clique sur "Changer de tournoi"
    const deselectCurrentTournament = () => {
        // Désélectionner le tournoi actuel
        deselectTournament();
        
        // Supprimer le bouton du sélecteur
        const selectorButton = document.getElementById('tournament-selector-button');
        if (selectorButton) {
            selectorButton.remove();
        }
        
        // Fermer le menu déroulant s'il est ouvert
        const dropdownContainer = document.getElementById('tournament-selector-dropdown');
        if (dropdownContainer) {
            dropdownContainer.remove();
        }
        
        // Charger la liste des tournois disponibles
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'check_tournament_status',
            },
            success: function(response) {
                if (response.status === 'multiple-active' && response.tournois && response.tournois.length > 0) {
                    createTournamentSelector(response.tournois);
                }
            },
            error: function(error) {
                console.error('Erreur lors du chargement des tournois:', error);
            }
        });
    };
    
    // Fonction pour basculer l'affichage du sélecteur de tournoi
    const toggleTournamentSelector = () => {
        const selectorContainer = document.getElementById('tournament-selector-dropdown');
        
        if (selectorContainer) {
            // Si le sélecteur existe déjà, on le bascule (afficher/masquer)
            selectorContainer.classList.toggle('show');
        } else {
            // Sinon, on charge les tournois disponibles pour créer le sélecteur
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_tournament_status',
                },
                success: function(response) {
                    if (response.status === 'multiple-active' && response.tournois && response.tournois.length > 0) {
                        createTournamentSelectorDropdown(response.tournois);
                    } else {
                        console.log('Aucun tournoi disponible pour afficher le sélecteur');
                    }
                },
                error: function(error) {
                    console.error('Erreur lors du chargement des tournois:', error);
                }
            });
        }
    };
    
    // Fonction pour créer le menu déroulant du sélecteur de tournoi
    const createTournamentSelectorDropdown = (tournois) => {
        // Vérifier si le menu déroulant existe déjà
        let dropdownContainer = document.getElementById('tournament-selector-dropdown');
        
        if (!dropdownContainer) {
            // Créer le conteneur du menu déroulant
            dropdownContainer = document.createElement('div');
            dropdownContainer.id = 'tournament-selector-dropdown';
            dropdownContainer.className = 'tournament-selector-dropdown';
            
            // Ajouter un titre
            const dropdownTitle = document.createElement('div');
            dropdownTitle.className = 'dropdown-title';
            dropdownTitle.textContent = 'Sélectionner un tournoi';
            dropdownContainer.appendChild(dropdownTitle);
            
            // Créer la liste des tournois
            const tournamentList = document.createElement('ul');
            tournamentList.className = 'tournament-list';
            
            // Ajouter une option pour désélectionner
            const deselectOption = document.createElement('li');
            deselectOption.className = 'tournament-option deselect-option';
            deselectOption.textContent = 'Aucun tournoi';
            deselectOption.addEventListener('click', () => {
                deselectCurrentTournament();
                dropdownContainer.classList.remove('show');
            });
            tournamentList.appendChild(deselectOption);
            
            // Ajouter chaque tournoi comme option
            tournois.forEach(tournoi => {
                const option = document.createElement('li');
                option.className = 'tournament-option';
                option.dataset.id = tournoi.ID;
                option.textContent = tournoi.Nom;
                
                // Vérifier si ce tournoi est déjà sélectionné
                const savedTournamentId = localStorage.getItem('selected_tournament_id');
                if (savedTournamentId && savedTournamentId == tournoi.ID) {
                    option.classList.add('active');
                }
                
                // Ajouter l'événement au clic
                option.addEventListener('click', () => {
                    selectTournament(tournoi.ID);
                    dropdownContainer.classList.remove('show');
                });
                
                tournamentList.appendChild(option);
            });
            
            dropdownContainer.appendChild(tournamentList);
            
            // Ajouter le menu déroulant à la page
            const headerRight = document.querySelector('.header-right');
            if (headerRight) {
                const selectorButton = document.getElementById('tournament-selector-button');
                if (selectorButton) {
                    headerRight.insertBefore(dropdownContainer, selectorButton.nextSibling);
                } else {
                    headerRight.prepend(dropdownContainer);
                }
            }
            
            // Afficher le menu déroulant
            dropdownContainer.classList.add('show');
            
            // Ajouter un gestionnaire d'événements pour fermer le menu lors d'un clic ailleurs
            document.addEventListener('click', (event) => {
                const isClickInsideDropdown = dropdownContainer.contains(event.target);
                const isClickOnButton = event.target.closest('#tournament-selector-button');
                
                if (!isClickInsideDropdown && !isClickOnButton) {
                    dropdownContainer.classList.remove('show');
                }
            });
        } else {
            // Si le menu existe déjà, on l'affiche
            dropdownContainer.classList.add('show');
        }
    };
    
    // Fonction pour désélectionner le tournoi actuel
    const deselectTournament = () => {
        // Supprimer la sélection du stockage local
        localStorage.removeItem('selected_tournament_id');
        selectedTournament = null;
        
        // Réinitialiser les éléments d'interface
        const tournamentNameElement = document.getElementById('tournoi-nom');
        const tournamentStatusElement = document.getElementById('tournoi-status');
        const tournamentCountdownElement = document.getElementById('tournoi-countdown');
        const periodeElement = document.getElementById('periode-tournoi');
        
        if (tournamentNameElement) tournamentNameElement.textContent = "";
        if (tournamentStatusElement) tournamentStatusElement.textContent = "Aucun tournoi sélectionné";
        if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
        if (periodeElement) periodeElement.textContent = "";
        
        // Afficher le sélecteur principal de tournoi
        showMainTournamentSelector();
    };
    
    // Fonction pour afficher le sélecteur principal de tournoi (dans la section principale)
    const showMainTournamentSelector = () => {
        // Vérifier s'il y a des tournois disponibles
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'check_tournament_status',
            },
            success: function(response) {
                if (response.status === 'multiple-active' && response.tournois && response.tournois.length > 0) {
                    createTournamentSelector(response.tournois);
                }
            },
            error: function(error) {
                console.error('Erreur lors du chargement des tournois:', error);
            }
        });
    };

    // Fonction pour créer le sélecteur principal de tournoi dans la section principale
    const createTournamentSelector = (tournois) => {
        const mainSection = document.querySelector('main');
        const loadingContainer = document.getElementById('loading-container');
        
        // Nettoyer le conteneur des slides si présent
        const slidesContainer = document.querySelector('.slides-container');
        if (slidesContainer) {
            slidesContainer.innerHTML = '';
        }
        
        // Supprimer les écrans spéciaux existants
        ['coming-soon-screen', 'end-tournament-screen', 'matchs-container'].forEach(id => {
            const element = document.getElementById(id);
            if (element) element.remove();
        });
        
        // Supprimer le sélecteur existant s'il y en a un
        const existingSelector = document.getElementById('tournament-selector');
        if (existingSelector) {
            existingSelector.remove();
        }

        const selectorContainer = document.createElement('div');
        selectorContainer.id = 'tournament-selector';
        selectorContainer.className = 'tournament-selector';
        selectorContainer.innerHTML = '<h3>Plusieurs tournois sont disponibles :</h3>';

        const cardContainer = document.createElement('div');
        cardContainer.className = 'tournament-card-container';

        tournois.forEach(tournoi => {
            const card = document.createElement('div');
            card.className = 'tournament-card';
            card.dataset.id = tournoi.ID;
            
            // Vérifier si ce tournoi est sélectionné
            const savedTournamentId = localStorage.getItem('selected_tournament_id');
            if (savedTournamentId && savedTournamentId == tournoi.ID) {
                card.classList.add('active');
            }

            card.innerHTML = `
                <h4 class="tournoi-nom">${tournoi.Nom}</h4>
                <p><strong>Date :</strong> ${tournoi.Date_debut} → ${tournoi.Date_fin}</p>
            `;

            // Clic = sélectionner tournoi
            card.addEventListener('click', () => selectTournament(tournoi.ID));
            cardContainer.appendChild(card);
        });

        selectorContainer.appendChild(cardContainer);
        
        // Ajouter le sélecteur au début de la section principale
        if (mainSection) {
            mainSection.prepend(selectorContainer);
            // Retirer le loader s'il existe encore
            if (loadingContainer) {
                loadingContainer.remove();
            }
        }
    };

    // Fonction pour sélectionner un tournoi
    const selectTournament = (tournoi_id) => {
        console.log("Sélection du tournoi:", tournoi_id);
        
        // Stocker l'ID du tournoi sélectionné
        localStorage.setItem('selected_tournament_id', tournoi_id);
        selectedTournament = tournoi_id;
        
        // Mettre à jour les cartes de tournoi si elles existent
        const cards = document.querySelectorAll('.tournament-card');
        cards.forEach(card => {
            card.classList.toggle('active', card.dataset.id == tournoi_id);
        });
        
        // Mettre à jour les options du menu déroulant si elles existent
        const options = document.querySelectorAll('.tournament-option');
        options.forEach(option => {
            option.classList.toggle('active', option.dataset.id == tournoi_id);
        });
        
        // Masquer le sélecteur principal s'il existe
        const mainSelector = document.getElementById('tournament-selector');
        if (mainSelector) {
            mainSelector.style.display = 'none';
        }
        
        // Charger les matchs à venir pour ce tournoi
        loadUpcomingMatchs(tournoi_id);
        
        // Créer le bouton du sélecteur dans le header
        createTournamentSelectorButton();
    };

    // Fonction pour initialiser les messages rotatifs (pour l'écran "tournoi à venir")
    function initRotatingMessages() {
        const messages = [
            "Préparez-vous pour la compétition !",
            "À vos marques, prêts, plongez !",
            "Le tournoi débutera bientôt",
            "Les équipes se préparent pour la victoire"
        ];
        
        let currentIndex = 0;
        const messageElement = document.getElementById('rotating-message');
        
        if (messageElement) {
            setInterval(() => {
                messageElement.style.opacity = 0;
                
                setTimeout(() => {
                    currentIndex = (currentIndex + 1) % messages.length;
                    messageElement.textContent = messages[currentIndex];
                    messageElement.style.opacity = 1;
                }, 500);
            }, 5000);
        }
    }

    // Fonction pour initialiser les messages de fin de tournoi
    function initEndTournamentMessages() {
        const messages = [
            "Merci à toutes les équipes pour ce beau tournoi !",
            "On se retrouve très vite pour de nouvelles aventures !",
            "Bravo à tous les participants 👏",
            "🏆 Esprit sportif et bonne humeur jusqu'au bout !"
        ];
        
        let currentIndex = 0;
        const messageElement = document.getElementById('rotating-message');

        if (messageElement) {
            setInterval(() => {
                messageElement.style.opacity = 0;

                setTimeout(() => {
                    currentIndex = (currentIndex + 1) % messages.length;
                    messageElement.textContent = messages[currentIndex];
                    messageElement.style.opacity = 1;
                }, 500);
            }, 5000);
        }
    }

    // Fonction pour créer l'écran d'accueil "tournoi à venir"
    function createComingSoonScreen() {
        const comingSoonScreen = document.createElement('div');
        comingSoonScreen.id = 'coming-soon-screen';
        comingSoonScreen.className = 'coming-soon-screen';
        
        // Création du contenu de l'écran d'attente
        comingSoonScreen.innerHTML = `
            <div class="coming-soon-content">
                <div class="water-animation">
                    <div class="water-waves-container">
                        <div class="water-wave wave1"></div>
                        <div class="water-wave wave2"></div>
                    </div>
                    <img class="water-polo-logo" src="<?= esc_url($url_logo_header) ?>" alt="Logo Tournoi Water Polo">
                </div>
                <h2 class="coming-soon-title">TOURNOI À VENIR</h2>
                <div class="message-rotate" id="rotating-message">Préparez-vous pour la compétition !</div>
                <div class="info-message">Les matchs du tournoi seront affichés ici dès leur début</div>
            </div>
        `;
        
        return comingSoonScreen;
    }

    // Fonction pour créer l'écran de fin de tournoi
    function createEndOfTournamentScreen(infoTournoi) {
        const endScreen = document.createElement('div');
        endScreen.id = 'end-tournament-screen';
        endScreen.className = 'coming-soon-screen';
        
        // Création du contenu de l'écran de fin
        endScreen.innerHTML = `
            <div class="coming-soon-content">
                <div class="water-animation">
                    <div class="water-waves-container">
                        <div class="water-wave wave1"></div>
                        <div class="water-wave wave2"></div>
                    </div>
                    <img class="water-polo-logo" src="<?= esc_url($url_logo_header) ?>" alt="Logo Tournoi Water Polo">
                </div>
                <h2 class="coming-soon-title">🏁 ${infoTournoi.tournoi.Nom} est terminé !</h2>
                <div id="rotating-message" class="message-rotate">Merci pour votre participation !</div>
                <div class="info-message">Rendez-vous au prochain tournoi 🏆</div>
            </div>
        `;
        
        return endScreen;
    }
    function updateMainContentWithMatchs(data, infoTournoi = null) {
        const main = document.querySelector('main');

        // --- nettoyage ---
        ['matchs-container', 'coming-soon-screen', 'end-tournament-screen', 'loading-container']
        .forEach(id => document.getElementById(id)?.remove());

        // --- écrans "à venir" / "terminé" ---
        if (infoTournoi?.status === 'starting_soon') {
            main.appendChild(createComingSoonScreen());
            initRotatingMessages();
            return;
        }
        if (infoTournoi?.status === 'finished') {
            main.appendChild(createEndOfTournamentScreen(infoTournoi));
            initEndTournamentMessages();
            return;
        }

        const matchs = data?.matchs;
        if (!Array.isArray(matchs) || matchs.length === 0) {
            const noData = document.createElement('div');
            noData.id = 'matchs-container';
            noData.className = 'matchs-container';
            noData.innerHTML = `
                <div class="no-data-container">
                    <h2>Aucun match à venir</h2>
                    <p>Tous les matchs ont été joués ou aucun match n'est programmé pour l'instant.</p>
                    <div class="refresh-info">Les données sont actualisées automatiquement</div>
                </div>`;
            main.appendChild(noData);
            return;
        }

        // --- trier et grouper par terrain (en récupérant bien la clé "terrain" ou "Terrain_Nom") ---
        matchs.sort((a, b) => {
            const da = new Date(a.horaire_depart || a.Horaire_depart),
                db = new Date(b.horaire_depart || b.Horaire_depart);
            return da - db;
        });
        
        const byTerrain = {};
        matchs.forEach(m => {
            const nomT = m.terrain || m.Terrain_Nom || 'Terrain non défini';
            byTerrain[nomT] = byTerrain[nomT] || [];
            byTerrain[nomT].push(m);
        });

        // --- Identifier le prochain match ---
        const now = new Date();
        let nextMatchs = [];
        let minTimeDiff = Infinity;

        matchs.forEach(m => {
            const dateStr = m.horaire_depart || m.Horaire_depart;
            if (dateStr) {
                const matchTime = new Date(dateStr);
                const diff = matchTime - now;
                if (diff > 0 && diff < minTimeDiff) {
                    minTimeDiff = diff;
                    nextMatchs = [m];
                } else if (diff === minTimeDiff) {
                    nextMatchs.push(m);
                }
            }
        });


        // --- conteneur général ---
        const container = document.createElement('div');
        container.id = 'matchs-container';
        container.className = 'matchs-container';
        
        // --- Titre principal avec info sur prochain match---
        const mainTitle = document.createElement('div');
        mainTitle.className = 'matchs-title-container';
        mainTitle.innerHTML = `
            <h1 class="matchs-title">MATCHS À VENIR</h1>
            ${nextMatchs.length > 0 ? `
                <div class="next-match-indicator">
                    <span class="match-time">Prochains matchs à ${new Date(nextMatchs[0].horaire_depart || nextMatchs[0].Horaire_depart).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})} :</span>
                    ${nextMatchs.map((m, i) => {
                        const eq1 = m.Nom_Equipe1 || m.equipe1 || 'Équipe 1';
                        const eq2 = m.Nom_Equipe2 || m.equipe2 || 'Équipe 2';
                        const terrain = m.terrain || m.Terrain_Nom || 'terrain non défini';
                        return `<span class="match-item">${eq1} vs ${eq2} (${terrain})</span>${i < nextMatchs.length - 1 ? ' • ' : ''}`;
                    }).join('')}
                </div>
            ` : '<div class="matchs-subtitle">Programme des prochaines rencontres</div>'}

        `;
        container.appendChild(mainTitle);
        
        // --- Grille de terrains - s'adapte selon le nombre de terrains ---
        // --- Trier les terrains par nom, avec "Autres terrains" à la fin ---
        const terrainEntries = Object.entries(byTerrain).sort((a, b) => {
            if (a[0] === 'Autres terrains') return 1;
            if (b[0] === 'Autres terrains') return -1;
            
            // Extraire les lettres/numéros des terrains si format "Terrain X"
            const numA = a[0].match(/Terrain\s+([A-Za-z0-9]+)/i);
            const numB = b[0].match(/Terrain\s+([A-Za-z0-9]+)/i);
            
            if (numA && numB) {
                // Si ce sont des nombres, conversion pour trier numériquement
                const valA = isNaN(numA[1]) ? numA[1] : parseInt(numA[1]);
                const valB = isNaN(numB[1]) ? numB[1] : parseInt(numB[1]);
                
                if (typeof valA === 'number' && typeof valB === 'number') 
                    return valA - valB;
                
                // Sinon tri alphabétique (pour Terrain A, B, C...)
                return valA.toString().localeCompare(valB.toString());
            }
            
            // Tri alphabétique par défaut
            return a[0].localeCompare(b[0]);
        });
        
        const terrainCount = terrainEntries.length;
        
        // Détermine la disposition (en ligne ou 2 colonnes)
        const isLineLayout = terrainCount <= 4;
        
        const terrainGrid = document.createElement('div');
        terrainGrid.className = `terrain-grid ${isLineLayout ? 'line-layout' : 'grid-layout'}`;
        container.appendChild(terrainGrid);
        
        // --- Pour chaque terrain, créer une carte ---
        terrainEntries.forEach(([terrain, list]) => {
            // Carte de terrain avec design amélioré
            const terrainCard = document.createElement('div');
            terrainCard.className = 'terrain-card';
            
            // Titre du terrain avec style amélioré
            const terrainHeader = document.createElement('div');
            terrainHeader.className = 'terrain-header';
            
            // Déterminer si ce terrain a un match imminent
            const hasImminentMatch = list.some(m => {
                const dateStr = m.horaire_depart || m.Horaire_depart;
                const matchTime = dateStr ? new Date(dateStr) : null;
                return matchTime && (matchTime.getTime() - now.getTime() < 30 * 60 * 1000) && (matchTime > now);
            });
            
            // Ajouter une classe spéciale si le terrain a un match imminent
            if (hasImminentMatch) {
                terrainHeader.classList.add('has-imminent-match');
            }
            
            terrainHeader.innerHTML = `
                <h2 class="terrain-title">${terrain}</h2>
                <div class="terrain-info">
                    <span class="matchs-count">${list.length} match${list.length > 1 ? 's' : ''}</span>
                </div>
            `;
            terrainCard.appendChild(terrainHeader);
            
            // Tableau des matchs
            const matchList = document.createElement('div');
            matchList.className = 'match-list';
            terrainCard.appendChild(matchList);

            // Générer les cartes pour chaque match (max 7)
            list.slice(0, 7).forEach(m => {
                const matchCard = document.createElement('div');
                
                // Déterminer le statut du match
                let matchStatus = 'match-upcoming';
                const dateStr = m.horaire_depart || m.Horaire_depart;
                const matchTime = dateStr ? new Date(dateStr) : null;
                
                if (matchTime && matchTime < now) {
                    matchStatus = 'match-in-progress';
                } else if (matchTime && matchTime.getTime() - now.getTime() < 30 * 60 * 1000) { // < 30 minutes
                    matchStatus = 'match-soon';
                }
                
                matchCard.className = `match-card ${matchStatus}`;
                
                // ── Date et Horaire
                let dateDisplay = '';
                let timeDisplay = '-';
                if (dateStr) {
                    const d = new Date(dateStr);
                    if (!isNaN(d)) {
                        const day = String(d.getDate()).padStart(2,'0');
                        const month = String(d.getMonth() + 1).padStart(2,'0');
                        const hh = String(d.getHours()).padStart(2,'0');
                        const mm = String(d.getMinutes()).padStart(2,'0');
                        
                        dateDisplay = `${day}/${month}`;
                        timeDisplay = `${hh}:${mm}`;
                    }
                }
                
                // ── Poule/Phase
                const poule = m.poule || m.Poule_Nom || '';
                const nomPhase = m.nom_phase || '';
                const isPlayoff = m.is_playoff || nomPhase === 'Playoffs' || nomPhase === 'Finale';
                const phaseDisplay = `<span class="playoff-badge">${nettoyer_poule_nom_js(poule)}</span>`;

                // ── Équipe 1
                let name1 = m.Nom_Equipe1 || m.equipe1 || 'Équipe 1';
                if (name1 === 'Équipe 1' && m.classement_origin1 && m.poule_origin_nom1) name1 = `${m.classement_origin1}° ${m.poule_origin_nom1}`;
                const logo1 = m.Logo1 || m.logo1 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';

                // ── Équipe 2
                let name2 = m.Nom_Equipe2 || m.equipe2 || 'Équipe 2';
                if (name2 === 'Équipe 2' && m.classement_origin2 && m.poule_origin_nom2) name2 = `${m.classement_origin2}° ${m.poule_origin_nom2}`;

                const logo2 = m.Logo2 || m.logo2 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';

                matchCard.innerHTML = `
                    <div class="match-compact-layout">
                        <div class="match-datetime ${matchStatus === 'match-soon' ? 'highlight-soon' : ''}">
                            <div class="match-date">${dateDisplay}</div>
                            <div class="match-time">${timeDisplay}</div>
                            ${matchStatus === 'match-in-progress' ? '<span class="live-badge">EN COURS</span>' : ''}
                            ${matchStatus === 'match-soon' ? '<span class="soon-badge">BIENTÔT</span>' : ''}
                        </div>
                        
                        <div class="match-content">
                            ${phaseDisplay ? `<div class="match-phase">${phaseDisplay}</div>` : ''}
                            <div class="team team1">
                                <div class="logo-container">
                                    <img src="${logo1}" alt="Logo ${name1}" class="team-logo" onerror="this.src='https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'" />
                                </div>
                                <div class="team-name">${name1}</div>
                            </div>
                            
                            <div class="versus-container">
                                <div class="versus-text">VS</div>
                            </div>
                            
                            <div class="team team2">
                                <div class="logo-container">
                                    <img src="${logo2}" alt="Logo ${name2}" class="team-logo" onerror="this.src='https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'" />
                                </div>
                                <div class="team-name">${name2}</div>
                            </div>
                        </div>
                    </div>
                `;
                
                matchList.appendChild(matchCard);
            });
            
            terrainGrid.appendChild(terrainCard);
        });
        
        
        main.appendChild(container);

    }

    // Fonction pour charger les matchs non joués pour un tournoi
    function loadUpcomingMatchs(tournoi_id) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_get_upcoming_matchs',
                tournoi_id: tournoi_id
            },
            success: function(response) {
                console.log("Matchs à venir chargés:", response);
                if (response.success) {
                    // Charger les détails du tournoi pour connaître son statut
                    loadTournamentDetails(tournoi_id, response.data);
                } else {
                    console.error("Erreur lors du chargement des matchs à venir:", response.data);
                    // Afficher un message d'erreur
                    const mainSection = document.querySelector('main');
                    mainSection.innerHTML = `
                        <div class="error-container">
                            <h2>Erreur</h2>
                            <p>Impossible de charger les matchs à venir. Veuillez réessayer ultérieurement.</p>
                        </div>
                    `;
                }
            },
            error: function(error) {
                console.error("Erreur AJAX (matchs à venir):", error);
                // Afficher un message d'erreur
                const mainSection = document.querySelector('main');
                mainSection.innerHTML = `
                    <div class="error-container">
                        <h2>Erreur de connexion</h2>
                        <p>Impossible de se connecter au serveur. Veuillez vérifier votre connexion internet et réessayer.</p>
                    </div>
                `;
            }
        });
    }
    
    // Fonction pour charger les détails d'un tournoi et mettre à jour l'interface
    function loadTournamentDetails(tournoi_id, matchsData = null) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_tournament_details',
                tournoi_id: tournoi_id
            },
            success: function(response) {
                if (response.success) {
                    const tournamentData = response.data;
                    console.log("Détails du tournoi chargés:", tournamentData);
                    
                    // Mettre à jour l'interface avec les détails du tournoi
                    updateTournamentInterface(tournamentData);
                    
                    // Mettre à jour le contenu principal avec les matchs à venir
                    updateMainContentWithMatchs(matchsData, tournamentData);
                } else {
                    console.error("Erreur lors du chargement des détails du tournoi:", response.data);
                }
            },
            error: function(error) {
                console.error("Erreur AJAX (détails du tournoi):", error);
            }
        });
    }
    

    
    // Fonction pour mettre à jour l'interface utilisateur avec les détails du tournoi
    function updateTournamentInterface(data) {
        const tournamentNameElement = document.getElementById('tournoi-nom');
        const tournamentStatusElement = document.getElementById('tournoi-status');
        const tournamentCountdownElement = document.getElementById('tournoi-countdown');
        const periodeElement = document.getElementById('periode-tournoi');
        
        // Réinitialiser le compte à rebours par défaut
        tournamentCountdownSeconds = null;
        
        if (data.tournoi) {
            // Mettre à jour le nom du tournoi
            tournamentNameElement.textContent = data.tournoi.Nom;
            
            // Mettre à jour le statut du tournoi
            if (data.status === 'starting_soon') {
                tournamentStatusElement.textContent = "Tournoi à venir";
                
                // Mettre à jour le compte à rebours
                if (data.remaining_seconds) {
                    tournamentCountdownSeconds = parseInt(data.remaining_seconds, 10);
                    const hours = Math.floor(tournamentCountdownSeconds / 3600);
                    const minutes = Math.floor((tournamentCountdownSeconds % 3600) / 60);
                    const seconds = tournamentCountdownSeconds % 60;
                    tournamentCountdownElement.textContent = `Débute dans ${hours}h ${minutes}m ${seconds}s`;
                }
            } else if (data.status === 'in_progress') {
                tournamentStatusElement.textContent = "En cours";
                tournamentCountdownElement.textContent = "";
            } else if (data.status === 'finished') {
                tournamentStatusElement.textContent = data.message || "Tournoi terminé";
                tournamentCountdownElement.textContent = "";
            } else {
                tournamentStatusElement.textContent = "Statut indéfini";
                tournamentCountdownElement.textContent = "";
            }
            
            // Mettre à jour la période du tournoi
            if (data.tournoi.Date_debut && data.tournoi.Date_fin) {
                const debutDate = new Date(data.tournoi.Date_debut);
                const finDate = new Date(data.tournoi.Date_fin);
                const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
                periodeElement.textContent = `Du ${debutDate.toLocaleDateString('fr-FR', options)} au ${finDate.toLocaleDateString('fr-FR', options)}`;
            } else {
                periodeElement.textContent = "";
            }
        } else {
            // Réinitialiser les éléments si aucun tournoi n'est disponible
            tournamentNameElement.textContent = "";
            tournamentStatusElement.textContent = "Aucun tournoi sélectionné";
            tournamentCountdownElement.textContent = "";
            periodeElement.textContent = "";
        }
    }
    
    // Fonction pour mettre à jour l'horloge et la date du serveur
    function updateServerTimeAndDate() {
        if (!heureServeur) return;
        
        // Options pour l'affichage de l'heure
        const heureOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
        // Met à jour toutes les horloges du serveur
        document.querySelectorAll('#horloge-server, #cs-horloge-server, .server-time').forEach(element => {
            if (element) element.textContent = heureServeur.toLocaleTimeString('fr-FR', heureOptions);
        });
        
        // Options pour l'affichage de la date
        const dateOptions = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
        // Met à jour toutes les dates
        document.querySelectorAll('#date-actuelle, #cs-date-actuelle, .current-date').forEach(element => {
            if (element) element.textContent = heureServeur.toLocaleDateString('fr-FR', dateOptions);
        });
        
        // Incrémente l'heure d'une seconde
        heureServeur = new Date(heureServeur.getTime() + 1000);
    }

    // Fonction pour mettre à jour le compte à rebours du tournoi
    function updateCountdownClock() {
        // Sélectionne tous les éléments de compte à rebours
        const countdownElements = document.querySelectorAll('#tournoi-countdown, #cs-tournoi-countdown, .tournament-countdown');
        
        if (tournamentCountdownSeconds === null) {
            countdownElements.forEach(element => {
                if (element) element.textContent = "";
            });
            return;
        }
        
        if (tournamentCountdownSeconds <= 0) {
            countdownElements.forEach(element => {
                if (element) element.textContent = "Le tournoi va commencer maintenant !";
            });
            tournamentCountdownSeconds = 0;
            return;
        }

        let seconds = tournamentCountdownSeconds;
        const days = Math.floor(seconds / (3600 * 24));
        seconds %= (3600 * 24);
        const hours = Math.floor(seconds / 3600);
        seconds %= 3600;
        const minutes = Math.floor(seconds / 60);
        seconds %= 60;
        
        const countdownText = `${days} jour(s) ${hours} heure(s) ${minutes} minute(s) ${seconds} seconde(s)`;
        
        countdownElements.forEach(element => {
            if (element) element.textContent = countdownText;
        });
        
        tournamentCountdownSeconds--; 
    }

    // Fonction pour synchroniser l'heure avec le serveur
    async function synchroniserHeure() {
        try {
            const response = await fetch(ajaxurl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_server_time',
                }),
            });
            const result = await response.json();
            if (result.success) {
                // Conversion de la date du serveur (remplacer le premier espace par "T" pour compatibilité ISO)
                heureServeur = new Date(result.data.datetime.replace(' ', 'T'));
            } else {
                console.error('Erreur lors de la synchronisation de l\'heure :', result.data);
            }
        } catch (error) {
            console.error('Erreur AJAX (heure) :', error);
        }
    }
    const synchroniserTournoi = () => {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'check_tournament_status' },
            success: response => {
                console.log("Statut du tournoi synchronisé :", response);

                const saved_tournament_id = localStorage.getItem('selected_tournament_id');

                if (response.status === 'multiple-active') {
                    let selector = document.getElementById('tournament-selector');
                    if (!selector) {
                        createTournamentSelector(response.tournois);
                    } else if (!saved_tournament_id) {
                        selector.style.display = 'block';
                    }

                    if (saved_tournament_id) {
                        const ids = response.tournois.map(t => t.ID.toString());
                        if (ids.includes(saved_tournament_id)) {
                            selectTournament(saved_tournament_id);
                        } else {
                            localStorage.removeItem('selected_tournament_id');
                            selector && (selector.style.display = 'block');
                        }
                    }

                } else {
                    // Un seul tournoi ou aucun
                    const selector = document.getElementById('tournament-selector');
                    selector && selector.remove();
                    localStorage.removeItem('selected_tournament_id');
                    selectedTournament = null;

                    // Réinitialiser UI
                    const nameEl = document.getElementById('tournoi-nom');
                    const statusEl = document.getElementById('tournoi-status');
                    const countEl = document.getElementById('tournoi-countdown');
                    const periodEl = document.getElementById('periode-tournoi');
                    tournamentCountdownSeconds = null;

                    switch (response.status) {
                        case 'no-active':
                            nameEl.textContent = "";
                            statusEl.textContent = "Aucun tournoi actif pour le moment";
                            periodEl.textContent = countEl.textContent = "";
                            break;

                        case 'starting_soon':
                            nameEl.textContent = response.tournoi.Nom;
                            statusEl.textContent = "Tournoi à venir";
                            countEl.textContent = response.remaining_seconds
                                ? formatCountdown(response.remaining_seconds)
                                : "";
                            periodEl.textContent = formatPeriode(response.tournoi);
                            loadUpcomingMatchs(response.tournoi.ID);
                            break;

                        case 'in_progress':
                            nameEl.textContent = response.tournoi.Nom;
                            statusEl.textContent = "En cours";
                            periodEl.textContent = formatPeriode(response.tournoi);
                            loadUpcomingMatchs(response.tournoi.ID);
                            break;

                        case 'finished':
                            nameEl.textContent = response.tournoi.Nom;
                            statusEl.textContent = "Tournoi terminé";
                            periodEl.textContent = response.message || formatPeriode(response.tournoi);
                            updateMainContentWithMatchs({ matchs: [] }, response);
                            break;
                    }
                }
            },
            error: err => console.error('Erreur AJAX (tournoi) :', err)
        });
    };

    // Helpers pour alléger le code
    function formatCountdown(sec) {
        const h = Math.floor(sec/3600), m = Math.floor((sec%3600)/60), s = sec%60;
        return `Débute dans ${h}h ${m}m ${s}s`;
    }
    function formatPeriode(t) {
        if (!t.Date_debut || !t.Date_fin) return "";
        const opts = { weekday:'long',day:'numeric',month:'long',year:'numeric' };
        const d1 = new Date(t.Date_debut).toLocaleDateString('fr-FR', opts);
        const d2 = new Date(t.Date_fin).toLocaleDateString('fr-FR', opts);
        return `Du ${d1} au ${d2}`;
    }

    synchroniserTournoi();
    synchroniserHeure();


    setInterval(() => {
        updateServerTimeAndDate();
        updateCountdownClock();
    }, 1000);

    setInterval(() => {
        synchroniserHeure();
        synchroniserTournoi();
    }, 60000); // Vérifie toutes les minutes


});

function nettoyer_poule_nom_js(poule_nom) {
        var match = poule_nom.match(/^(.*?)\s*\(.*?\)$/);
        if (match && match[1].trim() !== '') {
            return match[1].trim();
        }
        return poule_nom;
    }
</script>