<?php
global $wpdb;
$logo_id = 1;
$logo_header = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}logos WHERE ID = %d", $logo_id));

if ($logo_header) {
    $url_logo_header = home_url($logo_header->fichier);
} else {
    $url_logo_header = plugin_dir_url(__FILE__) . ''; // Image par défaut
}
$logo_id = 2;
$logo_hc = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}logos WHERE ID = %d", $logo_id));
if ($logo_hc) {
    $url_logo_hc = home_url($logo_hc->fichier);
} else {
    $url_logo_hc = plugin_dir_url(__FILE__) . ''; // Image par défaut
}
?>
<header>
    <!-- Section gauche : Logo et nom abrégé ou emblème -->
    <div class="header-left">
        <img src="<?= esc_url($url_logo_header) ?>"  alt="Mulhouse Water-Polo">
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
    <!-- Le contenu des slides sera injecté ici via JavaScript -->
    <div id="slides-container" class="slides-container">
        <!-- Message de chargement initial -->
        <div id="loading-container" class="loading-container">
            <div class="loader"></div>
            <p>Chargement des données du tournoi...</p>
        </div>
    </div>
</main>

<footer>
    <div class="sponsors">
        <?php
        global $wpdb;

        $logos = $wpdb->get_results("
        SELECT * 
        FROM {$wpdb->prefix}logos 
        WHERE type = 'institutionnel' 
        AND id NOT IN (1, 2, 3)
        ORDER BY ordre_affichage ASC
        ");

        foreach ($logos as $logo) {
            if (!empty($logo->fichier)) {
                $src = home_url($logo->fichier);
                $alt = 'logo ' . esc_attr($logo->nom);
                echo '<img class="sponsor-logo" src="' . esc_url($src) . '" alt="' . $alt . '">';
            }
        }
        ?>
    </div>
</footer>

<!-- Scripts JavaScript à la fin pour ne pas bloquer le chargement de la page -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>

<script>
var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php','relative')); ?>;

// Fonction qui distribue dynamiquement la largeur de chaque container
function adjustTablesLayout(container) {
  const items = Array.from(container.querySelectorAll('.table-diapo'));
  const count = items.length;
  // Forcer une seule ligne avec scroll horizontal si débordement
  container.style.display = 'flex';
  container.style.flexWrap = 'nowrap';
  container.style.overflowX = 'auto';
  container.style.gap = '20px';

  // Distribuer également la largeur selon le nombre d'éléments
  items.forEach(item => {
    item.style.flex = '0 0 ' + (100 / count) + '%';
    item.style.minWidth = '300px'; // ajustable
  });
}

// Activation du tournoi sélectionné
document.querySelectorAll('.tournament-card').forEach(card => {
  card.classList.toggle('active', card.dataset.id == tournoi_id);
});

// Fonction pour initialiser les messages rotatifs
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

function initEndTournamentMessages() {
    const messages = [
        "Merci à toutes les équipes pour ce beau tournoi !",
        "On se retrouve très vite pour de nouvelles aventures !",
        "Bravo à tous les participants 👏",
        "🏆 Esprit sportif et bonne humeur jusqu’au bout !"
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



function updateMainContentWithPhases(phases, infoTournoi = null) {
    // Récupérer la section principale
    const mainSection = document.querySelector('main');
    
    // Nettoyer les contenus précédents
    if (document.getElementById('slides-container')) {
        document.getElementById('slides-container').remove();
    }
    if (document.getElementById('coming-soon-screen')) {
        document.getElementById('coming-soon-screen').remove();
    }
    
    // Créer un conteneur pour les slides
    const slidesContainer = document.createElement('div');
    slidesContainer.id = 'slides-container';
    slidesContainer.className = 'slides-container';
    
    // Si le tournoi est terminé, afficher le message de fin puis charger le classement
    if (infoTournoi && infoTournoi.status === 'finished') {
        // Créer et ajouter la slide de fin de tournoi
        const endSlide = createEndOfTournamentSlide(infoTournoi);
        slidesContainer.appendChild(endSlide);
        mainSection.appendChild(slidesContainer);
        
        // Charger le classement final de manière asynchrone
        loadFinalRanking(infoTournoi.tournoi);
        initEndTournamentMessages();
        return;
    }
    
    // Trier les phases - actives d'abord, puis semi-actives
    const activePhases = phases.filter(phase => phase.status === 'active');
    const semiActivePhases = phases.filter(phase => phase.status === 'semi-active');
    
    // Si aucune phase active ou semi-active, afficher l'écran "coming soon"
    if (activePhases.length === 0 && semiActivePhases.length === 0) {
        const comingSoonScreen = document.createElement('div');
        comingSoonScreen.id = 'coming-soon-screen';
        comingSoonScreen.className = 'coming-soon-screen';
        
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
                <div class="info-message">Les phases du tournoi seront affichées ici dès leur début</div>
            </div>
        `;
        
        mainSection.appendChild(comingSoonScreen);
        initRotatingMessages();
        return;
    }
    
    // Fonction pour traiter les phases et créer les sections correspondantes
    const processPhases = (phasesList, statusClass) => {
        if (!phasesList || phasesList.length === 0) {
            return;
        }
        
        phasesList.forEach(phase => {
            const phaseSection = document.createElement('div');
            phaseSection.className = `phase-section ${statusClass}-phase`;
            phaseSection.dataset.phaseId = phase.ID;
            
            phase.status = statusClass;
            
            if (statusClass === 'active') {
                phaseSection.innerHTML = `<h2>Phase en cours: ${phase.Nom} ${phase.Type ? `(${phase.Type})` : ''}</h2>`;
            } else {
                phaseSection.innerHTML = `
                    <h2>Phase à venir: ${phase.Nom} ${phase.Type ? `(${phase.Type})` : ''}</h2>
                    <p id="countdown-phase-${phase.ID}" class="phase-countdown"></p>
                `;
            }
            
            if (phase.Type === 'playoff') {
                const playoffSlide = createPlayoffSlides(phase, infoTournoi.tournoi.ID);
                phaseSection.appendChild(playoffSlide);
            } 
            else if (phase.poules && phase.poules.length > 0) {
                // Ajouter les slides des poules
                phase.poules.forEach(poule => {
                    const pouleSlide = createPouleSlide(poule, statusClass);
                    phaseSection.appendChild(pouleSlide);
                });
                
                // Ajouter la slide de gestion des cas d'égalité pour les phases non-playoff
                const tieBreakerSlide = createTieBreakerSlide(phase);
                phaseSection.appendChild(tieBreakerSlide);
            } else {
                const noPouleInfo = document.createElement('div');
                noPouleInfo.className = 'no-data-info';
                noPouleInfo.textContent = 'Aucune poule disponible pour cette phase';
                phaseSection.appendChild(noPouleInfo);
            }
            
            slidesContainer.appendChild(phaseSection);
        });
    };
    
    // Traiter d'abord les phases actives, puis les semi-actives
    processPhases(activePhases, 'active');
    processPhases(semiActivePhases, 'semi-active');
    
    mainSection.appendChild(slidesContainer);
}



// Fonction pour créer une slide de gestion des cas d'égalité
function createTieBreakerSlide(phase) {
    const slide = document.createElement('section');
    slide.className = `poule-slide ${phase.status}-poule tie-breaker-slide`;
    slide.dataset.phaseId = phase.ID;
    slide.dataset.slideType = 'tiebreaker';
    
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>
                    <img class="logo-cigogne tournament-logo" src="<?=esc_url($url_logo_hc)?>" alt="hoplacup">
                    Gestion des cas d'égalité
                    <img class="logo-cigogne tournament-logo" src="<?= esc_url($url_logo_hc) ?>" alt="hoplacup">
                </h3>
            </div>
            <div class="tables-container table-count-1">
                <div class="table-diapo tie-breaker-container">
                    <div class="tie-breaker-content">
                        <div class="tie-breaker-intro">
                            <p class="rule-intro">
                                <strong>Article 5.4 :</strong> En cas d'égalité de points, les critères suivants sont appliqués dans l'ordre :
                            </p>
                        </div>
                        
                        <div class="tie-breaker-rules">
                            <!-- Ordre personnalisé : 1, 4, 2, 5, 3, 6 -->
                            <div class="rule-item priority-1">
                                <div class="rule-header">
                                    <span class="rule-number">1)</span>
                                    <span class="rule-title">Confrontation directe</span>
                                </div>
                                <div class="rule-description">
                                    Résultats des matchs entre les équipes à égalité de points
                                </div>
                            </div>

                            <div class="rule-item priority-4">
                                <div class="rule-header">
                                    <span class="rule-number">4)</span>
                                    <span class="rule-title">Différence de buts (général)</span>
                                </div>
                                <div class="rule-description">
                                    Meilleure différence de buts sur l'ensemble des matchs de la poule
                                </div>
                            </div>

                            <div class="rule-item priority-2">
                                <div class="rule-header">
                                    <span class="rule-number">2)</span>
                                    <span class="rule-title">Différence de buts (confrontation)</span>
                                </div>
                                <div class="rule-description">
                                    Meilleure différence de buts lors des matchs entre les équipes ayant le même nombre de points
                                </div>
                            </div>

                            <div class="rule-item priority-5">
                                <div class="rule-header">
                                    <span class="rule-number">5)</span>
                                    <span class="rule-title">Buts marqués (général)</span>
                                </div>
                                <div class="rule-description">
                                    Plus grand nombre de buts marqués sur l'ensemble des matchs de la poule
                                </div>
                            </div>

                            <div class="rule-item priority-3">
                                <div class="rule-header">
                                    <span class="rule-number">3)</span>
                                    <span class="rule-title">Buts marqués (confrontation)</span>
                                </div>
                                <div class="rule-description">
                                    Plus grand nombre de buts marqués lors des matchs entre les équipes à égalité
                                </div>
                            </div>

                            <div class="rule-item priority-6">
                                <div class="rule-header">
                                    <span class="rule-number">6)</span>
                                    <span class="rule-title">Classement initial</span>
                                </div>
                                <div class="rule-description">
                                    Classement initial de la poule tel que défini avant cette phase
                                </div>
                            </div>
                        </div>
                        
                        <div class="tie-breaker-footer">
                            <div class="info-badge">
                                <span class="info-icon">ℹ️</span>
                                <span class="info-text">Critères appliqués séquentiellement jusqu'au départage</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    return slide;
}



// Fonction modifiée pour créer UNE SEULE slide de fin de tournoi
function createEndOfTournamentSlide(infoTournoi) {
    const slide = document.createElement('section');
    // IMPORTANT: Ajouter la classe poule-slide pour que le système de slides la détecte
    slide.className = 'poule-slide slide-fin tournament-end';
    slide.dataset.slideType = 'tournament-end'; // Identifier le type de slide
    
    slide.innerHTML = `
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
    
    return slide;
}

// Fonction pour charger le classement final du tournoi
function loadFinalRanking(tournoi) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'ajax_get_classement_tournoi',
            tournoi_id: tournoi.ID,
            display_mode: tournoi.display_mode
        },
        success: function(response) {
            if (response.success && response.data) {
                // Vérifier si le tournoi est finalisé
                if (!response.data.tournoi_finalise) {
                    createNonFinalizedTournamentSlide();
                    return;
                }

                const hasCupData = (response.data.classement_hopla_table && response.data.classement_hopla_table.length > 0) ||
                                 (response.data.classement_castor_table && response.data.classement_castor_table.length > 0) ||
                                 (response.data.classement_hamster_table && response.data.classement_hamster_table.length > 0);
                
                if (hasCupData) {
                    createCupRankingSlides(response.data);
                } else {
                    loadGeneralRankingPaginated(tournoi.ID);
                }
            } else {
                createEmptyRankingSlide();
            }
        },
        error: function(error) {
            console.error('Erreur lors du chargement du classement final :', error);
            createEmptyRankingSlide();
        }
    });
}

// Fonction pour créer une slide de tournoi non finalisé
function createNonFinalizedTournamentSlide() {
    const slide = document.createElement('section');
    slide.className = 'poule-slide slide-fin non-finalized-tournament';
    slide.dataset.slideType = 'non-finalized';
    
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>Tournoi en cours</h3>
            </div>
            <div class="tables-container table-count-1">
                <div class="table-diapo classement-container">
                    <div class="classement-non-finalise">
                        <div class="message-attente">
                            <h3>Matches de classement non débutés</h3>
                            <p>Patientez, les résultats seront bientôt disponibles...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    console.info(`Slide tournoi non finalisé créée avec classe: ${slide.className}`);
    addSlidesToContainer([slide], true);
}

// Fonction pour créer les slides de classement par cup avec pagination
function createCupRankingSlides(data) {
    const slides = [];
    const poules_en_attente = data.poules_en_attente || [];
    const general = data.classement_final || [];
    const TEAMS_PER_SLIDE = 8;

    console.info("Données reçues:", {
        hopla: data.classement_hopla_table?.length || 0,
        castor: data.classement_castor_table?.length || 0,
        hamster: data.classement_hamster_table?.length || 0
    });

    // Slides pour Hopla Cup avec pagination
    if (data.classement_hopla_table && data.classement_hopla_table.length > 0) {
        const hoplaSlides = createPaginatedCupSlides(
            data.classement_hopla_table,
            'Hopla Cup',
            'hopla',
            '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png',
            poules_en_attente,
            general,
            TEAMS_PER_SLIDE
        );
        slides.push(...hoplaSlides);
    }

    // Slides pour Castor Cup avec pagination
    if (data.classement_castor_table && data.classement_castor_table.length > 0) {
        const castorSlides = createPaginatedCupSlides(
            data.classement_castor_table,
            'Castor Cup',
            'castor',
            '/wp-content/plugins/hoplacup/images/mascotte-castor-nobg.png',
            poules_en_attente,
            general,
            TEAMS_PER_SLIDE
        );
        slides.push(...castorSlides);
    }

    // Slides pour Hamster Cup avec pagination
    if (data.classement_hamster_table && data.classement_hamster_table.length > 0) {
        const hamsterSlides = createPaginatedCupSlides(
            data.classement_hamster_table,
            'Hamster Cup',
            'hamster',
            '/wp-content/plugins/hoplacup/images/mascotte-hamster-nobg.png',
            poules_en_attente,
            general,
            TEAMS_PER_SLIDE
        );
        slides.push(...hamsterSlides);
    }

    console.info("=== FIN CRÉATION SLIDES CUP AVEC PAGINATION ===");

    // Ajouter les slides au conteneur existant
    addSlidesToContainer(slides, true);
    
    // Debug final
    setTimeout(() => {
        const totalSlidesInDOM = document.querySelectorAll('section.poule-slide').length;
        
        // Lister toutes les slides présentes
        document.querySelectorAll('section.poule-slide').forEach((slide, index) => {
            console.info(`Slide ${index + 1} dans le DOM:`, {
                classes: slide.className,
                dataset: slide.dataset,
                parent: slide.parentElement?.className || 'pas de parent'
            });
        });
    }, 500);
}

// Fonction pour créer des slides paginées pour une cup spécifique
function createPaginatedCupSlides(cupTable, title, cssClass, logo, poules_en_attente, generalTable, teamsPerSlide) {
    const slides = [];
    const sortedTeams = cupTable.sort((a, b) => a.position_cup - b.position_cup);
    const totalPages = Math.ceil(sortedTeams.length / teamsPerSlide);

    for (let page = 0; page < totalPages; page++) {
        const startIndex = page * teamsPerSlide;
        const endIndex = Math.min(startIndex + teamsPerSlide, sortedTeams.length);
        const pageTeams = sortedTeams.slice(startIndex, endIndex);
        
        const slideTitle = totalPages > 1 ? `${title} (Page ${page + 1}/${totalPages})` : title;
        
        const slide = createCupSlide(
            pageTeams,
            slideTitle,
            cssClass,
            logo,
            poules_en_attente,
            generalTable,
            page + 1,
            totalPages
        );
        
        slides.push(slide);
    }

    return slides;
}

// Fonction pour créer une slide de cup spécifique avec pagination
function createCupSlide(cupTable, title, cssClass, logo, poules_en_attente, generalTable, pageNum = 1, totalPages = 1) {
    const slide = document.createElement('section');
    // IMPORTANT: Ajouter la classe poule-slide pour que le système de slides la détecte
    slide.className = `poule-slide slide-fin ${cssClass}-ranking`;
    slide.dataset.cupType = cssClass;
    slide.dataset.slideType = 'cup-ranking';
    slide.dataset.page = pageNum;
    slide.dataset.totalPages = totalPages;

    const positionsEnAttente = extrairePositionsAttenteCup(cupTable, generalTable, poules_en_attente);
    
    let banniereAttente = '';
    if (positionsEnAttente.length) {
        const positionsFormattees = formaterPositionsAttente(positionsEnAttente);
        banniereAttente = `
            <div class="pending-matches-banner">
                <div class="pending-icon-small"></div>
                <p>Matches en attente: positions ${positionsFormattees}</p>
            </div>`;
    }

    // Structure harmonisée avec les slides playoffs
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header ${cssClass}">
                <h3 style="display: flex; align-items: center; justify-content:center; margin:0;">
                    <img src="${logo}" alt="Mascotte ${title.toLowerCase()}" class="club-logo2"> ${title}
                </h3>
            </div>
            ${banniereAttente}
            <div class="tables-container table-count-1">
                <div class="table-diapo ${cssClass}-container">
                    <h4>Classement ${totalPages > 1 ? `(${pageNum}/${totalPages})` : 'Final'}</h4>
                    <table class="poule-table ${cssClass}-table">
                        <thead>
                            <tr>
                                <th>Pos</th>
                                <th></th>
                                <th>Équipe</th>
                                <th>Club</th>
                                <th>Division</th>
                                <th>MJ</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${generateCupTableRows(cupTable, generalTable, poules_en_attente, logo)}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    return slide;
}

// Fonction pour générer les lignes du tableau de cup
function generateCupTableRows(cupTable, generalTable, poules_en_attente, defaultLogo) {
    let html = '';
    
    cupTable
        .sort((a, b) => a.position_cup - b.position_cup)
        .forEach(team => {
            const cupPos = team.position_cup;
            const gen = generalTable.find(e => e.id === team.id);
            const posGen = gen ? gen.position : null;

            if (posGen !== null && estPositionEnAttente(posGen, poules_en_attente)) {
                html += buildAttenteRow(cupPos);
            } else {
                const posClass = cupPos === 1 ? "gold" : cupPos === 2 ? "silver" : cupPos === 3 ? "bronze" : "standard";
                const resultatsHtml = formatDerniersResultats(gen?.resultats);
                const logoToUse = team.club_logo || defaultLogo;
                
                html += `
                    <tr class="equipe-row">
                        <td class="position">
                            <div class="position-indicator ${posClass}">${cupPos}</div>
                        </td>
                        <td class="logo">
                            <img src="${logoToUse}" alt="Logo équipe" class="team-logo">
                        </td>
                        <td class="team-name">${team.nom}</td>
                        <td class="club-cell">${team.club_nom}</td>
                        <td class="division-cell">${team.division}</td>
                        <td class="form-cell">${gen ? gen.matchs_joues : 0}</td>
                        <td class="stats-cell">
                            <div class="stats-container">
                                <div class="resultats-inline">${resultatsHtml}</div>
                                <div class="stats-details">
                                    <span class="buts-marques">BM: ${gen?.buts_marques || 0}</span>
                                    <span class="buts-encaisses">BE: ${gen?.buts_encaisses || 0}</span>
                                </div>
                            </div>
                        </td>
                    </tr>`;
            }
        });

    return html || '<tr><td colspan="7" class="no-data">Aucune équipe disponible</td></tr>';
}

// Fonction pour charger le classement général avec pagination
function loadGeneralRankingPaginated(tournoiId) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'ajax_get_classement_tournoi',
            tournoi_id: tournoiId,
            display_mode: 'general'
        },
        success: function(response) {
            if (response.success && response.data) {
                // Vérifier si le tournoi est finalisé
                if (!response.data.tournoi_finalise) {
                    createNonFinalizedTournamentSlide();
                    return;
                }

                if (response.data.classement_final && response.data.classement_final.length > 0) {
                    createPaginatedGeneralRankingSlides(response.data.classement_final, response.data.poules_en_attente || []);
                } else {
                    createEmptyRankingSlide();
                }
            } else {
                createEmptyRankingSlide();
            }
        },
        error: function(error) {
            console.error('Erreur lors du chargement du classement général :', error);
            createEmptyRankingSlide();
        }
    });
}

// Fonction pour créer les slides paginées du classement général
function createPaginatedGeneralRankingSlides(generalTable, poules_en_attente) {
    const TEAMS_PER_SLIDE = 8;
    
    // AJOUT DU TRI PAR POSITION AVANT PAGINATION
    const sortedGeneralTable = generalTable.sort((a, b) => a.position - b.position);
    
    const totalPages = Math.ceil(sortedGeneralTable.length / TEAMS_PER_SLIDE);
    const slides = [];

    for (let page = 0; page < totalPages; page++) {
        const startIndex = page * TEAMS_PER_SLIDE;
        const endIndex = Math.min(startIndex + TEAMS_PER_SLIDE, sortedGeneralTable.length);
        const pageTeams = sortedGeneralTable.slice(startIndex, endIndex);
        
        const slide = createGeneralRankingSlide(pageTeams, page + 1, totalPages, poules_en_attente);
        slides.push(slide);
    }

    addSlidesToContainer(slides, true);
    
    // Debug final
    setTimeout(() => {
        const totalSlidesInDOM = document.querySelectorAll('section.poule-slide').length;
    }, 500);
}
// Fonction pour créer une slide de classement général
function createGeneralRankingSlide(teams, pageNum, totalPages, poules_en_attente) {
    const slide = document.createElement('section');
    // IMPORTANT: Ajouter la classe poule-slide pour que le système de slides la détecte
    slide.className = 'poule-slide slide-fin general-ranking';
    slide.dataset.page = pageNum;
    slide.dataset.totalPages = totalPages;
    slide.dataset.slideType = 'general-ranking';

    const title = totalPages > 1 ? `Classement Général Final (Page ${pageNum}/${totalPages})` : 'Classement Général Final';

    // Extraire les positions en attente pour cette page
    const positionsEnAttente = extrairePositionsAttenteGeneral(teams, poules_en_attente);
    
    let banniereAttente = '';
    if (positionsEnAttente.length) {
        const positionsFormattees = formaterPositionsAttente(positionsEnAttente);
        banniereAttente = `
            <div class="pending-matches-banner">
                <div class="pending-icon-small"></div>
                <p>Matches en attente: positions ${positionsFormattees}</p>
            </div>`;
    }

    // Structure harmonisée avec les slides playoffs
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>${title}</h3>
            </div>
            ${banniereAttente}
            <div class="tables-container table-count-1">
                <div class="table-diapo classement-general-container">
                    <table class="poule-table">
                        <thead>
                            <tr>
                                <th>Pos</th>
                                <th></th>
                                <th>Équipe</th>
                                <th>Club</th>
                                <th>Division</th>
                                <th>MJ</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${generateGeneralTableRows(teams, poules_en_attente)}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;

    return slide;
}

// Fonction pour générer les lignes du tableau général
function generateGeneralTableRows(teams, poules_en_attente) {
    let html = '';
    
    teams.forEach(team => {
        const pos = team.position;
        
        if (estPositionEnAttente(pos, poules_en_attente)) {
            html += buildAttenteRow(pos);
        } else {
            const posClass = pos === 1 ? "gold" : pos === 2 ? "silver" : pos === 3 ? "bronze" : "standard";
            const resultatsHtml = formatDerniersResultats(team.resultats);
            const logo = team.club_logo || '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png';
            
            html += `
                <tr class="equipe-row">
                    <td class="position">
                        <div class="position-indicator ${posClass}">${pos}</div>
                    </td>
                    <td class="logo">
                        <img src="${logo}" alt="Logo équipe" class="team-logo">
                    </td>
                    <td class="team-name">${team.nom}</td>
                    <td class="club-cell">${team.club_nom}</td>
                    <td class="division-cell">${team.division}</td>
                    <td class="form-cell">${team.matchs_joues}</td>
                    <td class="stats-cell">
                        <div class="stats-container">
                            <div class="resultats-inline">${resultatsHtml}</div>
                            <div class="stats-details">
                                <span class="buts-marques">BM: ${team.buts_marques}</span>
                                <span class="buts-encaisses">BE: ${team.buts_encaisses}</span>
                            </div>
                        </div>
                    </td>
                </tr>`;
        }
    });

    return html || '<tr><td colspan="7" class="no-data">Aucune équipe disponible</td></tr>';
}

// Fonction pour créer une slide vide en cas d'erreur
function createEmptyRankingSlide() {
    const slide = document.createElement('section');
    // IMPORTANT: Ajouter la classe poule-slide pour que le système de slides la détecte
    slide.className = 'poule-slide slide-fin empty-ranking';
    slide.dataset.slideType = 'empty-ranking';
    
    // Structure harmonisée avec les slides playoffs
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>Classement Final</h3>
            </div>
            <div class="tables-container table-count-1">
                <div class="table-diapo classement-container">
                    <p class="no-data">Aucune donnée de classement disponible</p>
                </div>
            </div>
        </div>
    `;
    
    addSlidesToContainer([slide], true);
}

// Fonction MODIFIÉE pour ajouter les slides au conteneur principal
function addSlidesToContainer(slides, reinitializeSystem = false) {
    const mainContainer = document.querySelector('.slides-container');
    
    if (!mainContainer) {
        console.error("Conteneur de slides introuvable");
        return;
    }
    
    
    // Ajouter chaque slide au conteneur avec la bonne classe
    slides.forEach((slide, index) => {
        // S'assurer que la slide a la classe correcte pour être détectée par le système
        if (!slide.classList.contains('poule-slide')) {
            slide.classList.add('poule-slide');
        }
        
        // Ajouter un identifiant unique si nécessaire
        if (!slide.dataset.slideId) {
            slide.dataset.slideId = `slide-${Date.now()}-${index}`;
        }
        
        mainContainer.appendChild(slide);
    });
    
    
    // Réinitialiser le système de slides si demandé
    if (reinitializeSystem && typeof window.reinitializeSlideSystem === 'function') {
        setTimeout(() => {
            window.reinitializeSlideSystem();
        }, 300); // Augmenté le délai pour s'assurer que le DOM est stable
    }
}

// Fonctions utilitaires
function estPositionEnAttente(positionGen, poules_en_attente) {
    if (!poules_en_attente || !poules_en_attente.length) return false;
    return poules_en_attente.some(plage => {
        const [debut, fin] = plage.split('-').map(Number);
        return positionGen >= debut && positionGen <= fin;
    });
}

function buildAttenteRow(position) {
    return `
        <tr class="equipe-row equipe-attente">
            <td class="text-center position-cell">
                <div class="position-indicator pending">${position}</div>
            </td>
            <td class="team-cell" colspan="6">
                <div class="container_info attente-match">
                    <div class="pending-icon"></div>
                    <span class="team-name">En attente du match de classement</span>
                </div>
            </td>
        </tr>`;
}

function formatDerniersResultats(resultats) {
    if (!resultats || !resultats.length) return '';
    return resultats.slice(-5).map(r => {
        const cls = r === 'V' ? 'victoire' : r === 'D' ? 'defaite' : 'nul';
        return `<span class="resultat ${cls}">${r}</span>`;
    }).join('');
}

function extrairePositionsAttenteCup(cupTable, generalTable, poules_en_attente) {
    if (!poules_en_attente || !poules_en_attente.length || !cupTable.length) return [];
    
    const positionsEnAttente = [];
    
    cupTable.forEach(team => {
        const cupPos = team.position_cup;
        const gen = generalTable.find(e => e.id === team.id);
        const posGen = gen ? gen.position : null;
        
        if (posGen !== null && estPositionEnAttente(posGen, poules_en_attente)) {
            positionsEnAttente.push(cupPos);
        }
    });
    
    return positionsEnAttente;
}

function extrairePositionsAttenteGeneral(teams, poules_en_attente) {
    if (!poules_en_attente || !poules_en_attente.length || !teams.length) return [];
    
    const positionsEnAttente = [];
    
    teams.forEach(team => {
        const pos = team.position;
        if (estPositionEnAttente(pos, poules_en_attente)) {
            positionsEnAttente.push(pos);
        }
    });
    
    return positionsEnAttente;
}

function formaterPositionsAttente(positions) {
    if (!positions.length) return '';
    
    positions.sort((a, b) => a - b);
    
    const groupes = [];
    let groupeActuel = [positions[0]];
    
    for (let i = 1; i < positions.length; i++) {
        if (positions[i] === positions[i-1] + 1) {
            groupeActuel.push(positions[i]);
        } else {
            groupes.push(groupeActuel);
            groupeActuel = [positions[i]];
        }
    }
    groupes.push(groupeActuel);
    
    return groupes.map(groupe => {
        if (groupe.length === 1) return groupe[0];
        return `${groupe[0]}-${groupe[groupe.length-1]}`;
    }).join(', ');
}

// Fonction pour créer des slides de playoffs avec gestion des états
function createPlayoffSlides(phase, tournoi_id) {
    // Déterminer le statut de la phase (active ou semi-active)
    const phaseStatus = phase.status || 'active'; // Par défaut, on considère active si non spécifié
    
    // Créer une section pour contenir tous les matchs de playoffs
    const playoffSection = document.createElement('section');
    // Ajout de la classe d'état en utilisant exactement le même format que les slides normales
    playoffSection.className = `poule-slide ${phaseStatus}-poule`;
    playoffSection.dataset.phaseId = phase.ID;
    playoffSection.dataset.pouleId = phase.ID; // Pour compatibilité avec le système existant
    
    // Structure de base pour la slide avec header, identique aux slides normales
    playoffSection.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>${nettoyer_poule_nom_js(phase.Nom || 'Playoffs')}</h3>
            </div>
            <div class="tables-container">
                <!-- Les containers de poules seront ajoutés ici -->
            </div>
        </div>
    `;
    
    // Charger les données pour cette phase de playoffs
    loadPlayoffData(phase.ID, tournoi_id, playoffSection, phaseStatus);
    
    return playoffSection;
}

// Fonction pour charger les données des playoffs
function loadPlayoffData(phaseId, tournoi_id, playoffSection, phaseStatus) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'get_matchs',
            tournoi_id: tournoi_id,
            phase_id: phaseId,
            poule_id: 'all',
            is_playoff: true
        },
        success: function(response) {
            if (response.success) {
                updatePlayoffMatchsContainer(phaseId, response.data.matchs, response.data.poule_names, playoffSection, phaseStatus);
            } else {
                console.error("Erreur lors du chargement des matchs playoffs pour la phase:", phaseId);
                const playoffsContainer = playoffSection.querySelector('.tables-container');
                const noDataInfo = document.createElement('div');
                noDataInfo.className = 'no-data-info';
                noDataInfo.textContent = 'Aucun match disponible pour les playoffs';
                playoffsContainer.appendChild(noDataInfo);
            }
        },
        error: function(error) {
            console.error("Erreur AJAX (matchs playoffs):", error);
            const playoffsContainer = playoffSection.querySelector('.tables-container');
            const noDataInfo = document.createElement('div');
            noDataInfo.className = 'no-data-info';
            noDataInfo.textContent = 'Erreur lors du chargement des matchs';
            playoffsContainer.appendChild(noDataInfo);
        }
    });
}

// Fonction pour mettre à jour les containers de matchs playoffs par poule
function updatePlayoffMatchsContainer(phaseId, matchs, pouleNames, playoffSection, phaseStatus) {
    // Si pas de matchs, afficher un message
    if (!matchs || matchs.length === 0) {
        const playoffsContainer = playoffSection.querySelector('.tables-container');
        const noDataInfo = document.createElement('div');
        noDataInfo.className = 'no-data-info';
        noDataInfo.textContent = 'Aucun match disponible pour les playoffs';
        playoffsContainer.appendChild(noDataInfo);
        return;
    }
    
    // Regrouper les matchs par poule
    const matchesByPoule = {};
    matchs.forEach(match => {
        if (!matchesByPoule[match.Poules_ID]) {
            matchesByPoule[match.Poules_ID] = [];
        }
        matchesByPoule[match.Poules_ID].push(match);
    });
    
    // Trier chaque groupe de matchs par horaire
    Object.keys(matchesByPoule).forEach(pouleId => {
        matchesByPoule[pouleId].sort((a, b) => {
            // D'abord par horaire si disponible
            if (a.Horaire_depart && b.Horaire_depart) {
                return new Date(a.Horaire_depart) - new Date(b.Horaire_depart);
            }
            // Ensuite par ID
            return a.ID - b.ID;
        });
    });
    
    // Trouver le premier match de chaque poule (celui avec l'horaire le plus tôt)
    const pouleFirstMatches = {};
    Object.keys(matchesByPoule).forEach(pouleId => {
        const matches = matchesByPoule[pouleId];
        // Le premier match est déjà le premier du tableau trié
        pouleFirstMatches[pouleId] = matches[0];
    });
    
    // Trier les poules en fonction de l'horaire du premier match
    const sortedPouleIds = Object.keys(pouleFirstMatches).sort((pouleA, pouleB) => {
        const matchA = pouleFirstMatches[pouleA];
        const matchB = pouleFirstMatches[pouleB];
        
        // Si les deux matchs ont un horaire, les comparer
        if (matchA.Horaire_depart && matchB.Horaire_depart) {
            return new Date(matchA.Horaire_depart) - new Date(matchB.Horaire_depart);
        }
        
        // Si seulement un match a un horaire, celui-ci vient en premier
        if (matchA.Horaire_depart && !matchB.Horaire_depart) return -1;
        if (!matchA.Horaire_depart && matchB.Horaire_depart) return 1;
        
        // Si aucun match n'a d'horaire, trier par ID de poule
        return pouleA - pouleB;
    });
    
    // Récupérer le nom de la phase
    const phaseName = playoffSection.querySelector('h3').textContent;
    
    // Nombre maximum de poules par slide
    const MAX_POULES_PER_SLIDE = 6; // Ajusté pour maintenir une cohérence visuelle
    
    // Calculer le nombre de slides nécessaires
    const totalSlides = Math.ceil(sortedPouleIds.length / MAX_POULES_PER_SLIDE);
    
    // Ne conserver que la première slide (playoffSection) et créer les autres
    const slidesToAdd = [];
    
    // Mettre à jour le titre pour indiquer la pagination
    if (totalSlides > 1) {
        playoffSection.querySelector('h3').textContent = `${phaseName} (Page 1/${totalSlides})`;
    }
    
    // Traiter chaque slide
    for (let slideIndex = 0; slideIndex < totalSlides; slideIndex++) {
        // Déterminer si nous travaillons sur la première slide ou si nous devons en créer une nouvelle
        let currentSlide = slideIndex === 0 ? playoffSection : createNewPlayoffSlide(phaseId, phaseStatus, phaseName, slideIndex + 1, totalSlides);
        
        if (slideIndex > 0) {
            slidesToAdd.push(currentSlide);
        }
        
        const currentPlayoffsContainer = currentSlide.querySelector('.tables-container');
        
        // Indices des poules pour cette slide
        const startIdx = slideIndex * MAX_POULES_PER_SLIDE;
        const endIdx = Math.min((slideIndex + 1) * MAX_POULES_PER_SLIDE, sortedPouleIds.length);
        const currentPouleIds = sortedPouleIds.slice(startIdx, endIdx);
        
        // Mettre à jour la classe du container en fonction du nombre de poules
        const tableCount = currentPouleIds.length;
        // Utiliser la même logique que les slides normales
        currentPlayoffsContainer.className = `tables-container table-count-2`;
        
        // Ajouter les poules à cette slide dans l'ordre trié
        currentPouleIds.forEach(pouleId => {
            const pouleMatches = matchesByPoule[pouleId];
            const pouleName = pouleNames[pouleId] || `Poule ${pouleId}`;
            
            // Créer un container pour cette poule
            const pouleContainer = createPouleContainerForPlayoff(phaseId, pouleId, pouleName, pouleMatches, phaseStatus);
            currentPlayoffsContainer.appendChild(pouleContainer);
        });
    }
    
    // Ajouter correctement les nouvelles slides avec les classes de navigation
    if (slidesToAdd.length > 0) {
        const slidesContainer = document.querySelector('.slides-container');
        if (slidesContainer) {
            slidesToAdd.forEach(slide => {
                // Ajouter la classe 'offscreen' par défaut pour la navigation
                slide.classList.add('offscreen');
                slidesContainer.appendChild(slide);
            });
            
            // Réinitialiser le système de slides une fois qu'elles sont toutes ajoutées
            if (typeof window.reinitializeSlideSystem === 'function') {
                setTimeout(window.reinitializeSlideSystem, 200);
            }
        } else {
            console.error("Le conteneur .slides-container n'existe pas");
            // Si le conteneur n'existe pas, nous ajoutons les slides après la première
            if (playoffSection.parentNode) {
                slidesToAdd.forEach(slide => {
                    slide.classList.add('offscreen');
                    playoffSection.parentNode.insertBefore(slide, playoffSection.nextSibling);
                });
            }
        }
    }
}
// Créer une nouvelle slide de playoffs
function createNewPlayoffSlide(phaseId, phaseStatus, phaseName, pageNumber, totalPages) {
    const newSlide = document.createElement('section');
    // Utiliser exactement les mêmes classes que les slides normales
    newSlide.className = `poule-slide ${phaseStatus}-poule`;
    newSlide.dataset.phaseId = phaseId;
    newSlide.dataset.pouleId = phaseId; // Pour compatibilité
    newSlide.dataset.page = pageNumber;
    
    // Structure identique aux slides normales
    newSlide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>${phaseName} (Page ${pageNumber}/${totalPages})</h3>
            </div>
            <div class="tables-container">
                <!-- Les containers de cette page seront ajoutés ici -->
            </div>
        </div>
    `;
    
    return newSlide;
}

// Créer un container pour une poule de playoffs
function createPouleContainerForPlayoff(phaseId, pouleId, pouleName, pouleMatches, phaseStatus) {
    // Créer un container pour cette poule, exactement comme pour les slides normales
    const pouleContainer = document.createElement('div');
    pouleContainer.className = 'table-diapo matchs-container';
    pouleContainer.dataset.pouleId = pouleId;
    pouleContainer.dataset.phaseStatus = phaseStatus;
    
    // Utiliser exactement la même structure que les slides normales
    pouleContainer.innerHTML = `
        <h4>${nettoyer_poule_nom_js(pouleName)}</h4>
        <table class="programme">
            <thead>
                <tr>
                    <th class="horaire">Horaire</th>
                    <th>Terrain</th>
                    <th colspan="3">Eq 1</th>
                    <th class="score">Score</th>
                    <th colspan="3">Eq 2</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    `;
    
    const tbody = pouleContainer.querySelector('tbody');
    
    // Trier les matchs par horaire puis par ID
    pouleMatches.sort((a, b) => {
        // D'abord par horaire si disponible
        if (a.Horaire_depart && b.Horaire_depart) {
            return new Date(a.Horaire_depart) - new Date(b.Horaire_depart);
        }
        // Ensuite par ID
        return a.ID - b.ID;
    });
    
    // Ajouter chaque match
    pouleMatches.forEach(match => {
        // Créer une ligne de match avec le même format que les slides normales
        const matchRow = createMatchRowForPlayoff(match);
        tbody.appendChild(matchRow);
    });
    
    return pouleContainer;
}

// Créer une ligne de match pour les playoffs
function createMatchRowForPlayoff(match) {
    const tr = document.createElement('tr');
    
    // Appliquer la classe match-played seulement si un score est disponible
    if (match.Score_e1 !== null && match.Score_e2 !== null) {
        tr.classList.add('match-played');
    }
    
    // Formatter la date avec la même logique que les slides normales
    let dateStr = 'N/A';
    if (match.Horaire_depart) {
        try {
            const d = new Date(match.Horaire_depart);
            if (!isNaN(d.getTime())) {
                dateStr = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')} ${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
            }
        } catch (e) {
            console.warn("Erreur lors du formatage de la date:", e);
        }
    }
    
    // Déterminer les noms d'équipes avec la même logique que les slides normales
    let e1 = match.Nom_Equipe1 || 'Équipe 1';
    let e2 = match.Nom_Equipe2 || 'Équipe 2';
    
    // Utiliser les positions d'origine si disponibles
    if (e1 === 'Équipe 1' && match.classement_origin1 && match.poule_origin_nom1) {
        e1 = `${match.classement_origin1}° ${match.poule_origin_nom1}`;
    }
    if (e2 === 'Équipe 2' && match.classement_origin2 && match.poule_origin_nom2) {
        e2 = `${match.classement_origin2}° ${match.poule_origin_nom2}`;
    }
    
    // Déterminer les scores avec la même logique "N/A" que les slides normales
    const s1 = match.Score_e1 !== null ? match.Score_e1 : '-';
    const s2 = match.Score_e2 !== null ? match.Score_e2 : '-';
    
    // Déterminer les logos (avec fallback)
    const logo1 = match.Logo_Club1 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
    const logo2 = match.Logo_Club2 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
    
    // Déterminer le nom du terrain (N/A si non disponible)
    const terrain = match.Terrain_Nom || ' - ';
    
    // Utiliser exactement le même format HTML que les slides normales
    tr.innerHTML = `
        <td>${dateStr}</td>
        <td>${terrain}</td>
        <td colspan="2" class="team-name"><img src="${logo1}" alt="Logo ${e1}" class="team-logo">${e1}</td>
        <td><span class="score-box">${s1}</span> <span class="vs">VS</span> <span class="score-box">${s2}</span></td>
        <td colspan="2" class="team-name"><img src="${logo2}" alt="Logo ${e2}" class="team-logo">${e2}</td>
    `;
    
    return tr;
}

// Fonction pour créer une slide pour une poule spécifique
function createPouleSlide(poule, status) {
    const slide = document.createElement('section');
    slide.className = `poule-slide ${status}-poule`;
    slide.dataset.pouleId = poule.ID;
    
    // Structure de base pour la slide
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>${nettoyer_poule_nom_js(poule.Nom)}</h3>
            </div>
            <div class="tables-container">
                <div class="table-diapo classement-container">
                    <h4>Classement</h4>
                    <table class="classement">
                        <thead>
                            <tr>
                                <th>Pos</th>
                                <th></th>
                                <th>Équipe</th>
                                <th>MJ</th>
                                <th>Pts</th>
                                <th>GA</th>
                                <th>BM</th>
                                <th>BE</th>
                            </tr>
                        </thead>
                        <tbody id="classement-poule-${poule.ID}">
                            <tr><td colspan="8"><div class="loader"></div></td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="table-diapo matchs-container">
                    <h4>Matchs</h4>
                    <table class="programme">
                        <thead>
                            <tr>
                                <th class="horaire">Horaire</th>
                                <th>Terrain</th>
                                <th colspan="3">Eq 1</th>
                                <th class="score">Score</th>
                                <th colspan="3">Eq 2</th>
                            </tr>
                        </thead>
                        <tbody id="matchs-poule-${poule.ID}">
                            <tr><td colspan="9"><div class="loader"></div></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    `;
    
    // Charger les données pour cette poule
    loadPouleData(poule.ID);
    
    return slide;
}

// Fonction pour charger les données d'une poule (matchs et classement)
function loadPouleData(pouleId) {
    // Charger les matchs
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'get_matchs_by_poule',
            poule_id: pouleId
        },
        success: function(response) {
            if (response.success) {
                updateMatchsTable(pouleId, response.data.matchs);
            } else {
                console.error("Erreur lors du chargement des matchs pour la poule:", pouleId);
                document.getElementById(`matchs-poule-${pouleId}`).innerHTML = 
                    '<tr><td colspan="9">Aucun match disponible</td></tr>';
            }
        },
        error: function(error) {
            console.error("Erreur AJAX (matchs poule):", error);
            document.getElementById(`matchs-poule-${pouleId}`).innerHTML = 
                '<tr><td colspan="9">Erreur lors du chargement des matchs</td></tr>';
        }
    });
    
    // Charger le classement
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'get_classement_by_poule',
            poule_id: pouleId
        },
        success: function(response) {
            if (response.success) {
                updateClassementTable(pouleId, response.data.classement);
            } else {
                console.error("Erreur lors du chargement du classement pour la poule:", pouleId);
                document.getElementById(`classement-poule-${pouleId}`).innerHTML = 
                    '<tr><td colspan="8">Aucune donnée de classement disponible</td></tr>';
            }
        },
        error: function(error) {
            console.error("Erreur AJAX (classement poule):", error);
            document.getElementById(`classement-poule-${pouleId}`).innerHTML = 
                '<tr><td colspan="8">Erreur lors du chargement du classement</td></tr>';
        }
    });
}

// Fonction pour mettre à jour et paginer les matchs d'une poule
function updateMatchsTable(pouleId, matchs) {
    // Sélection de la slide originale pour cette poule
    const originalSlide = document.querySelector(`section.poule-slide[data-poule-id="${pouleId}"]:not([data-page])`);
    if (!originalSlide) {
        console.warn(`Slide originale non trouvée pour la poule ${pouleId}`);
        return;
    }

    // Extraction du statut et du nom de la poule
    const statusClass = Array.from(originalSlide.classList).find(c => c.endsWith('-poule')) || 'active-poule';
    const status = statusClass.replace('-poule', '');
    const pouleName = originalSlide.querySelector('h3')?.textContent || `Poule ${pouleId}`;

    // Paramètres de pagination : 16 matchs par slide maximum, 8 par container
    const MATCHS_PER_SLIDE = 16;
    const MATCHS_PER_CONTAINER = 8;
    
    // Calculer le nombre total de pages nécessaires
    const totalPages = Math.ceil(matchs.length / MATCHS_PER_SLIDE);
    
    // Nettoyer les slides existantes sauf la première
    const existingPages = document.querySelectorAll(`section.poule-slide[data-poule-id="${pouleId}"][data-page]`);
    existingPages.forEach(page => {
        // Ne supprimer que les pages qui ne seront plus utilisées
        const pageNum = parseInt(page.dataset.page, 10);
        if (pageNum > totalPages) {
            page.remove();
        }
    });
    
    // Parcourir chaque page à créer/mettre à jour
    for (let page = 0; page < totalPages; page++) {
        // Extraire les matchs pour cette page
        const pageMatches = matchs.slice(page * MATCHS_PER_SLIDE, (page + 1) * MATCHS_PER_SLIDE);
        
        // Obtenir la slide correspondante (originale ou paginée)
        const slide = page === 0 
            ? originalSlide 
            : createPageSlide(pouleId, pouleName, status, page + 1);
        
        if (!slide) continue;
        
        // Récupérer ou créer le conteneur de tables
        let tablesContainer = slide.querySelector('.tables-container');
        if (!tablesContainer) {
            tablesContainer = document.createElement('div');
            tablesContainer.className = 'tables-container';
            slide.querySelector('.slide-content').appendChild(tablesContainer);
        }
        
        // Supprimer les anciens containers de matchs dans cette slide
        tablesContainer.querySelectorAll('.matchs-container').forEach(node => node.remove());
        
        // Créer les containers de matchs pour cette page (2 maximum, avec 8 matchs chacun)
        for (let i = 0; i < pageMatches.length; i += MATCHS_PER_CONTAINER) {
            const containerMatches = pageMatches.slice(i, i + MATCHS_PER_CONTAINER);
            if (containerMatches.length === 0) continue;
            
            // Création du container
            const matchContainer = createMatchContainer(containerMatches);
            tablesContainer.appendChild(matchContainer);
        }
        
        // Mettre à jour la classe du conteneur en fonction du nombre de tables
        updateTablesContainerClass(tablesContainer);
    }
    
    // Réinitialiser le système de slides après modification
    if (typeof window.reinitializeSlideSystem === 'function') {
        setTimeout(window.reinitializeSlideSystem, 200);
    }
}

// Fonction pour mettre à jour la classe de la tables-container
function updateTablesContainerClass(tablesContainer) {
  const tableCount = tablesContainer.querySelectorAll('.table-diapo').length;

  // Supprimer toutes les classes précédentes
  tablesContainer.classList.remove('table-count-1', 'table-count-2', 'table-count-3');
  if (tableCount === 1) {
    tablesContainer.classList.add('table-count-1');
  } else if (tableCount === 2) {
    tablesContainer.classList.add('table-count-2');
  } else if (tableCount === 3) {
    tablesContainer.classList.add('table-count-3');
  }
}

function createPageSlide(pouleId, pouleName, status, pageNum) {
    // Vérifier si cette slide existe déjà
    const existingSlide = document.querySelector(`section.poule-slide[data-poule-id="${pouleId}"][data-page="${pageNum}"]`);
    if (existingSlide) {
        return existingSlide;
    }
    
    // Créer une nouvelle slide
    const slide = document.createElement('section');
    slide.className = `poule-slide ${status}-poule`;
    slide.dataset.pouleId = pouleId;
    slide.dataset.page = pageNum;
    
    // Structure de base pour la slide paginée
    slide.innerHTML = `
        <div class="slide-content">
            <div class="slide-header">
                <h3>${pouleName} (Page ${pageNum})</h3>
            </div>
            <div class="tables-container">
                <!-- Les containers de matchs seront ajoutés ici -->
            </div>
        </div>
    `;
    
    // Ajouter la slide au conteneur parent, juste après la slide originale ou la slide paginée précédente
    const originalSlide = document.querySelector(`section.poule-slide[data-poule-id="${pouleId}"][data-page="${pageNum-1}"]`) || 
                        document.querySelector(`section.poule-slide[data-poule-id="${pouleId}"]:not([data-page])`);
    
    if (originalSlide && originalSlide.nextSibling) {
        originalSlide.parentNode.insertBefore(slide, originalSlide.nextSibling);
    } else if (originalSlide) {
        originalSlide.parentNode.appendChild(slide);
    } else {
        // Si la slide originale n'existe pas (cas improbable), ajouter à la phase
        const phaseSection = document.querySelector(`.phase-section[data-phase-id="${pouleId.split('-')[0]}"]`);
        if (phaseSection) {
            phaseSection.appendChild(slide);
        } else {
            console.error(`Impossible de trouver un conteneur pour la slide paginée de la poule ${pouleId}`);
            return null;
        }
    }
    
    // Ajouter la slide au système de rotation après création
    if (typeof window.reinitializeSlideSystem === 'function') {
        setTimeout(window.reinitializeSlideSystem, 100);
    }
    
    return slide;
}

function createMatchContainer(matches) {
    const matchContainer = document.createElement('div');
    matchContainer.className = 'table-diapo matchs-container';
    
    const header = document.createElement('h4');
    header.textContent = 'Matchs';
    matchContainer.appendChild(header);
    
    // Construction de la table
    const table = document.createElement('table');
    table.className = 'programme';
    table.innerHTML = `
        <thead>
            <tr>
                <th class="horaire">Horaire</th>
                <th>Terrain</th>
                <th colspan="3">Eq 1</th>
                <th class="score">Score</th>
                <th colspan="3">Eq 2</th>
            </tr>
        </thead>`;
        
    const tbody = document.createElement('tbody');
    
    // Ajouter chaque match comme ligne du tableau
    matches.forEach(match => {
        const tr = createMatchRow(match);
        tbody.appendChild(tr);
    });
    
    table.appendChild(tbody);
    matchContainer.appendChild(table);
    
    return matchContainer;
}

function createMatchRow(match) {
    const tr = document.createElement('tr');
    if (match.Score_e1 !== null) {
        tr.classList.add('match-played');
    }
    
    // Formater la date
    const d = new Date(match.Horaire_depart);
    const date = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')} ${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
    
    // Préparer les noms des équipes
    let e1 = match.Nom_Equipe1 || 'Équipe 1';
    let e2 = match.Nom_Equipe2 || 'Équipe 2';
    
    // Pour les matchs de phase finale où on utilise la position d'une équipe dans une poule précédente
    if (e1 === 'Équipe 1' && match.classement_origin1 && match.poule_origin_nom1) {
        e1 = `${match.classement_origin1}° ${match.poule_origin_nom1}`;
    }
    if (e2 === 'Équipe 2' && match.classement_origin2 && match.poule_origin_nom2) {
        e2 = `${match.classement_origin2}° ${match.poule_origin_nom2}`;
    }
    
    // Scores (- si non disponible)
    const s1 = match.Score_e1 !== null ? match.Score_e1 : '-';
    const s2 = match.Score_e2 !== null ? match.Score_e2 : '-';
    
    // Logos par défaut si non fournis
    const logo1 = match.Logo_Club1 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
    const logo2 = match.Logo_Club2 || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
    
    tr.innerHTML = `
        <td>${date}</td>
        <td>${match.Terrain_Nom || ' - '}</td>
        <td colspan="2" class="team-name"><img src="${logo1}" alt="Logo ${e1}" class="team-logo">${e1}</td>
        <td><span class="score-box">${s1}</span> <span class="vs">VS</span> <span class="score-box">${s2}</span></td>
        <td colspan="2" class="team-name"><img src="${logo2}" alt="Logo ${e2}" class="team-logo">${e2}</td>
    `;
    
    return tr;
}

// Fonction pour mettre à jour le tableau de classement
function updateClassementTable(pouleId, classement) {
    const classementTableBody = document.getElementById(`classement-poule-${pouleId}`);
    if (!classementTableBody) return;
    
    // En cas d'absence de données
    if (!classement || classement.length === 0) {
        classementTableBody.innerHTML = '<tr><td colspan="8" class="no-data">Aucune donnée de classement disponible</td></tr>';
        return;
    }
    
    let tableContent = '';
    // Parcours des équipes et insertion des lignes dans le tableau
    classement.forEach(function(equipe) {
        // Formatage du goal average avec signe positif si nécessaire
        let ga = parseInt(equipe.goal_average);
        ga = ga > 0 ? '+' + ga : ga;

        logo = equipe.Logo_Club ? equipe.Logo_Club :'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
        const gaClass = ga > 0 ? 'ga-positive' : (ga < 0 ? 'ga-negative' : 'ga-neutral');
        tableContent += `
            <tr class="">
                <td>${equipe.Classement ? equipe.Classement : 'N/A'}</td>
                <td><img src="${logo}" alt="Logo ${equipe.Nom_Equipe}" class="team-logo"></td>
                <td class="team-name">${equipe.Nom_Equipe}</td>
                <td>${equipe.matchs_joues}</td>
                <td class="highlight"><span class="stats-badge points-badge">${equipe.points}</span></td>
                <td><span class="stats-badge ${gaClass}">${ga}</span></td>
                <td>${equipe.buts_marques}</td>
                <td>${equipe.buts_encaisses}</td>
            </tr>
        `;
    });
    
    classementTableBody.innerHTML = tableContent;
}

let currentSlideIndex = 0;
let slides = [];
let slideInterval;
const SLIDE_DURATION = 15000; // 15 secondes par slide
let isInitialized = false;
let slidesContainer = null;
let navigationContainer = null;
let isSynchronizing = false;
let initializationTimeout = null;

/**
 * Initialise ou réinitialise le système de slides
 * Peut être appelé plusieurs fois en toute sécurité
 */
function initializeSlideSystem() {
    
    // Annuler toute initialisation en cours
    if (initializationTimeout) {
        clearTimeout(initializationTimeout);
        initializationTimeout = null;
    }
    
    // Ne pas initialiser pendant la synchronisation
    if (isSynchronizing) {
        scheduleDelayedInit();
        return;
    }
    
    // Récupérer le conteneur des slides
    slidesContainer = document.querySelector('.slides-container');
    if (!slidesContainer) {
        scheduleDelayedInit();
        return;
    }
    
    // Récupérer toutes les slides actuelles
    const slidesElements = document.querySelectorAll('section.poule-slide');
    
    // Filtrer les slides uniques
    const uniqueSlides = filterUniqueSlides(slidesElements);
    
    // Si le nombre de slides n'a pas changé et que le système est déjà initialisé, ne rien faire
    if (isInitialized && uniqueSlides.length === slides.length && slides.length > 0) {
        return;
    }
    
    // Mettre à jour la liste des slides
    slides = uniqueSlides;
    
    // Nettoyer l'ancien système avant d'initialiser le nouveau
    cleanupSlideSystem();
    
    // Si aucune slide, arrêter ici
    if (slides.length === 0) {
        scheduleDelayedInit();
        return;
    }
    
    // Configurer l'affichage des slides
    setupSlidesVisibility();
    
    // Créer la navigation
    createNavigationSystem();
    
    // Démarrer le carrousel automatique (une seule fois)
    startSlideTimer();
    
    // Marquer comme initialisé
    isInitialized = true;
}

/**
 * Planifie une initialisation différée
 */
function scheduleDelayedInit() {
    if (initializationTimeout) return;
    
    initializationTimeout = setTimeout(() => {
        initializationTimeout = null;
        initializeSlideSystem();
    }, 1000);
}

/**
 * Filtre les slides pour ne garder que les uniques
 */
function filterUniqueSlides(slidesElements) {
    const uniqueSlides = [];
    const slidesContent = new Set();
    
    slidesElements.forEach(slide => {
        const pouleId = slide.dataset.pouleId || '';
        const slideHeader = slide.querySelector('.slide-header')?.textContent?.trim() || '';
        const uniqueKey = `${pouleId}-${slideHeader}`;
        
        if (!slidesContent.has(uniqueKey)) {
            slidesContent.add(uniqueKey);
            uniqueSlides.push(slide);
        } else {
            console.warn(`⚠️ Doublon de slide détecté pour la poule ${pouleId}`);
        }
    });
    
    return uniqueSlides;
}

/**
 * Nettoie l'ancien système avant réinitialisation
 */
function cleanupSlideSystem() {
    // Arrêter le timer existant
    stopSlideTimer();
    
    // Supprimer l'ancienne navigation
    const existingNav = document.getElementById('slide-navigation');
    if (existingNav) {
        existingNav.remove();
        navigationContainer = null;
    }
}

/**
 * Démarre le timer du carrousel (une seule fois)
 */
function startSlideTimer() {
    // Arrêter l'ancien timer s'il existe
    stopSlideTimer();
    
    // Ne pas démarrer si une seule slide ou moins
    if (slides.length <= 1) {
        return;
    }
    
    // Démarrer le nouveau timer
    slideInterval = setInterval(nextSlide, SLIDE_DURATION);
}

/**
 * Arrête le timer du carrousel
 */
function stopSlideTimer() {
    if (slideInterval) {
        clearInterval(slideInterval);
        slideInterval = null;
    }
}

/**
 * Redémarre le timer (utilisé après interaction manuelle)
 */
function restartSlideTimer() {
    // Ne redémarrer que si le système est initialisé et pas en synchronisation
    if (!isInitialized || isSynchronizing || slides.length <= 1) {
        return;
    }
    
    stopSlideTimer();
    slideInterval = setInterval(nextSlide, SLIDE_DURATION);
}

/**
 * Configure l'affichage initial des slides
 */
function setupSlidesVisibility() {
    // S'assurer que currentSlideIndex est valide
    if (currentSlideIndex >= slides.length) {
        currentSlideIndex = 0;
    }
    
    // Configurer les classes pour chaque slide
    slides.forEach((slide, i) => {
        slide.classList.remove('active', 'previous', 'next', 'offscreen');
        
        if (i === currentSlideIndex) {
            slide.classList.add('active');
        } else if (i === (currentSlideIndex + 1) % slides.length) {
            slide.classList.add('next');
        } else if (i === (currentSlideIndex - 1 + slides.length) % slides.length) {
            slide.classList.add('previous');
        } else {
            slide.classList.add('offscreen');
        }
    });
}

/**
 * Crée le système de navigation complet
 */
function createNavigationSystem() {
    
    // Vérifier si la navigation existe déjà
    navigationContainer = document.getElementById('slide-navigation');
    if (navigationContainer) {
        updateNavigationContent();
        return;
    }
    
    // Créer un nouveau conteneur de navigation
    navigationContainer = document.createElement('div');
    navigationContainer.id = 'slide-navigation';
    navigationContainer.className = 'slide-navigation';
    
    // Créer le contenu HTML
    createNavigationHTML();
    
    // Ajouter au DOM
    if (slidesContainer) {
        slidesContainer.appendChild(navigationContainer);
    } else {
        // Fallback : ajouter au body
        document.body.appendChild(navigationContainer);
        navigationContainer.style.cssText = 'position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 1000;';
    }
    
    // Attacher les événements
    attachNavigationEvents();
}

/**
 * Crée le HTML de navigation
 */
function createNavigationHTML() {
    if (!navigationContainer) return;
    
    navigationContainer.innerHTML = `
        <button id="prev-slide" class="nav-button prev" title="Slide précédente">
            <span>❮</span>
        </button>
        <div id="slide-indicators" class="slide-indicators"></div>
        <button id="next-slide" class="nav-button next" title="Slide suivante">
            <span>❯</span>
        </button>
    `;
    
    // Créer les indicateurs
    updateSlideIndicators();
}

/**
 * Met à jour le contenu de la navigation existante
 */
function updateNavigationContent() {
    if (!navigationContainer) return;
    
    // Mettre à jour seulement les indicateurs
    updateSlideIndicators();
    
    // Réattacher les événements au cas où
    attachNavigationEvents();
}

/**
 * Attache les événements de navigation
 */
function attachNavigationEvents() {
    if (!navigationContainer) {
        console.warn("⚠️ Impossible d'attacher les événements : navigation non trouvée");
        return;
    }
    
    const prevButton = navigationContainer.querySelector('#prev-slide');
    const nextButton = navigationContainer.querySelector('#next-slide');
    
    if (prevButton) {
        // Supprimer les anciens événements
        prevButton.replaceWith(prevButton.cloneNode(true));
        const newPrevButton = navigationContainer.querySelector('#prev-slide');
        newPrevButton.addEventListener('click', prevSlide);
    }
    
    if (nextButton) {
        // Supprimer les anciens événements
        nextButton.replaceWith(nextButton.cloneNode(true));
        const newNextButton = navigationContainer.querySelector('#next-slide');
        newNextButton.addEventListener('click', nextSlide);
    }
}

/**
 * Met à jour les indicateurs de slides
 */
function updateSlideIndicators() {
    if (!navigationContainer) {
        console.warn("⚠️ Navigation non disponible pour mise à jour des indicateurs");
        return;
    }
    
    const indicatorsContainer = navigationContainer.querySelector('#slide-indicators');
    if (!indicatorsContainer) {
        console.warn("⚠️ Conteneur d'indicateurs non trouvé");
        return;
    }
    
    // Vider le conteneur
    indicatorsContainer.innerHTML = '';
    
    // Créer les indicateurs
    slides.forEach((_, index) => {
        const indicator = document.createElement('div');
        indicator.className = 'slide-indicator';
        indicator.dataset.index = index;
        indicator.title = `Aller à la slide ${index + 1}`;
        
        if (index === currentSlideIndex) {
            indicator.classList.add('active');
        }
        
        // Attacher l'événement
        indicator.addEventListener('click', () => goToSlide(index));
        
        indicatorsContainer.appendChild(indicator);
    });
}

/**
 * Passe à la slide suivante
 */
function nextSlide() {
    if (slides.length === 0 || isSynchronizing) return;
    
    const previousIndex = currentSlideIndex;
    
    // Cas spécial : une seule slide
    if (slides.length === 1) {
        handleSingleSlideSync();
        return;
    }
    
    // Comportement normal : passer à la slide suivante
    currentSlideIndex = (currentSlideIndex + 1) % slides.length;
    
    // Vérifier si on vient de finir le cycle complet
    if (previousIndex === slides.length - 1 && currentSlideIndex === 0) {
        handleCycleComplete(previousIndex);
        return;
    }
    
    // Animation normale
    performSlideTransition(previousIndex, currentSlideIndex);
}

/**
 * Gère le cas d'une seule slide avec synchronisation
 */
function handleSingleSlideSync() {
    if (typeof loadPhasesAndMatches === 'function' && !isSynchronizing) {
        stopSlideTimer();
        startSynchronization();
    }
}

/**
 * Gère la fin d'un cycle complet de slides
 */
function handleCycleComplete(previousIndex) {
    // Animation normale d'abord
    performSlideTransition(previousIndex, currentSlideIndex);
    
    if (typeof loadPhasesAndMatches === 'function' && !isSynchronizing) {
        stopSlideTimer();
        
        // Synchronisation après un délai pour laisser l'animation se terminer
        setTimeout(() => {
            startSynchronization();
        }, 500);
    }
}

/**
 * Démarre le processus de synchronisation
 */
async function startSynchronization() {
    if (isSynchronizing) {
        console.warn("⚠️ Synchronisation déjà en cours");
        return;
    }
    
    isSynchronizing = true;
    
    try {
        // Attendre la synchronisation

        await loadPhasesAndMatches(localStorage.getItem('selected_tournament_id'));
        console.info("✅ Synchronisation terminée");
        
        // Attendre un délai supplémentaire pour que le DOM se stabilise
        await new Promise(resolve => setTimeout(resolve, 1500));
        
        // Réinitialiser le système
        resetSystemAfterSync();
        
    } catch (err) {
        console.error("❌ Erreur synchronisation:", err);
        isSynchronizing = false;
        startSlideTimer(); // Redémarrer le timer en cas d'erreur
    }
}

/**
 * Remet le système à zéro après synchronisation
 */
function resetSystemAfterSync() {
    
    // Reset des variables
    isSynchronizing = false;
    isInitialized = false;
    slides = [];
    currentSlideIndex = 0;
    
    // Réinitialiser le système
    setTimeout(() => {
        initializeSlideSystem();
        
        // Redémarrer depuis la première slide
        if (slides.length > 0) {
            goToSlide(0);
        }
    }, 500);
}

/**
 * Effectue la transition entre deux slides
 */
function performSlideTransition(fromIndex, toIndex) {
    if (fromIndex === toIndex || !slides[fromIndex] || !slides[toIndex]) return;
    
    const nextIndex = (toIndex + 1) % slides.length;
    const prevIndex = (toIndex - 1 + slides.length) % slides.length;
    
    // Ancienne slide → previous
    slides[fromIndex].classList.remove('active');
    slides[fromIndex].classList.add('previous');
    
    // Nouvelle slide → active
    slides[toIndex].classList.remove('next', 'offscreen');
    slides[toIndex].classList.add('active');
    
    // Mettre à jour toutes les autres slides
    slides.forEach((slide, idx) => {
        if (idx !== fromIndex && idx !== toIndex) {
            slide.classList.remove('previous', 'next', 'active');
            if (idx === nextIndex) {
                slide.classList.add('next');
            } else if (idx === prevIndex) {
                slide.classList.add('previous');
            } else {
                slide.classList.add('offscreen');
            }
        }
    });
    
    // Mettre à jour les indicateurs
    updateSlideIndicators();
}

/**
 * Passe à la slide précédente
 */
function prevSlide() {
    if (slides.length <= 1 || isSynchronizing) return;
    
    const previousIndex = currentSlideIndex;
    currentSlideIndex = (currentSlideIndex - 1 + slides.length) % slides.length;
    
    performSlideTransition(previousIndex, currentSlideIndex);
    restartSlideTimer();
}

/**
 * Va directement à une slide spécifique
 */
function goToSlide(index) {
    if (index < 0 || index >= slides.length || index === currentSlideIndex || isSynchronizing) {
        return;
    }
    
    const previousIndex = currentSlideIndex;
    currentSlideIndex = index;
    
    performSlideTransition(previousIndex, currentSlideIndex);
    restartSlideTimer();
}

/**
 * Observer les changements dans le DOM (version optimisée)
 */
let observerTimeout = null;
function setupSlidesObserver() {
    if (!window.MutationObserver) return;
    
    const targetNode = document.body;
    const observer = new MutationObserver((mutations) => {
        // Éviter les multiples déclenchements
        if (observerTimeout || isSynchronizing) return;
        
        let shouldReinit = false;
        
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList') {
                [...mutation.addedNodes, ...mutation.removedNodes].forEach((node) => {
                    if (node.nodeType === 1) {
                        if (node.classList?.contains('poule-slide') || 
                            node.querySelector?.('.poule-slide') ||
                            node.classList?.contains('slides-container')) {
                            shouldReinit = true;
                        }
                    }
                });
            }
        });
        
        if (shouldReinit) {
            console.info("🔄 Changements DOM détectés - réinitialisation programmée");
            observerTimeout = setTimeout(() => {
                observerTimeout = null;
                initializeSlideSystem();
            }, 1000);
        }
    });
    
    observer.observe(targetNode, { 
        childList: true, 
        subtree: true 
    });
    
    console.info("👁️ Observateur DOM configuré");
}

/**
 * Polling de vérification périodique (version optimisée)
 */
function setupSlidesPoller() {
    setInterval(() => {
        // Ne pas vérifier pendant la synchronisation
        if (isSynchronizing) return;
        
        const currentSlidesElements = document.querySelectorAll('section.poule-slide');
        const uniqueSlides = filterUniqueSlides(currentSlidesElements);
        
        if (uniqueSlides.length !== slides.length) {
            console.info(`🔄 Changement détecté par polling: ${slides.length} -> ${uniqueSlides.length} slides`);
            initializeSlideSystem();
        }
    }, 10000); // Réduit la fréquence à 10 secondes
}

/**
 * Initialisation au chargement de la page
 */
function initializeOnLoad() {
    console.info("🚀 Initialisation du système de slides");
    
    // Attendre que le DOM soit stable
    setTimeout(() => {
        initializeSlideSystem();
        setupSlidesObserver();
        setupSlidesPoller();
    }, 500);
}

// Event listeners
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeOnLoad);
} else {
    initializeOnLoad();
}

window.addEventListener('load', () => {
    console.info("📄 Page entièrement chargée - vérification système");
    setTimeout(initializeSlideSystem, 1000);
});

// Fonction publique pour réinitialisation manuelle
window.reinitializeSlideSystem = function() {
    if (isSynchronizing) {
        console.info("⏸️ Réinitialisation manuelle reportée - synchronisation en cours");
        return;
    }
    console.info("🔄 Réinitialisation manuelle demandée");
    initializeSlideSystem();
};

    var ajaxurl = <?php echo wp_json_encode(admin_url('admin-ajax.php', 'relative')); ?>;
    let heureServeur = null;              // Heure actuelle récupérée du serveur
    let tournamentCountdownSeconds = null; // Temps restant (en secondes) avant le début du tournoi
    let selectedTournament = null;         // Tournoi sélectionné par l'utilisateur

    // Fonction pour créer le bouton du sélecteur de tournoi en haut à droite
    const createTournamentSelectorButton = () => {
        if (document.getElementById('tournament-selector-button')) return;
        const btn = document.createElement('button');
        btn.id = 'tournament-selector-button';
        btn.className = 'tournament-selector-button';
        btn.innerHTML = '<span>Tournoi</span>';
        // on bind désormais le toggle, pas la désélection
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            deselectCurrentTournament();
        });
        const headerRight = document.querySelector('.header-right');
        const clock = headerRight.querySelector('.horloge-server');
        headerRight.insertBefore(btn, clock || headerRight.firstChild);
    };
    
    // Fonction pour désélectionner le tournoi actuel lorsqu'on clique sur "Changer de tournoi"
    const deselectCurrentTournament = () => {
        localStorage.removeItem('selected_tournament_id');
        selectedTournament = null;
        // réinitialiser l’UI (titres, compteurs, etc.)
        document.querySelector('#tournoi-nom').textContent = '';
        document.querySelector('#tournoi-status').textContent = 'Aucun tournoi sélectionné';
        document.querySelector('#tournoi-countdown').textContent = '';
        document.querySelector('#periode-tournoi').textContent = '';
        // fermer & supprimer les menus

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
        const slidesContainer = document.querySelector('.slides-container');
        slidesContainer.innerHTML = ''; // Vider le conteneur des slides
        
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
        
        // Ne pas créer le bouton du sélecteur dans le header quand on affiche la sélection principale
    };
 
    // Fonction pour sélectionner un tournoi
    const selectTournament = (tournoi_id) => {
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
        
        // Charger les détails du tournoi sélectionné
        loadTournamentDetails(tournoi_id);
    };
    
    // Fonction pour charger les détails d'un tournoi spécifique
    const loadTournamentDetails = (tournoi_id) => {
        // Afficher un indicateur de chargement temporaire
        const tournamentStatusElement = document.getElementById('tournoi-status');
        if (tournamentStatusElement) {
            tournamentStatusElement.textContent = "Chargement des données...";
        }
        
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_tournament_details',
                tournoi_id: tournoi_id
            },
            success: function(response) {
                if (response.success) {
                    const data = response.data;
                
                    // Mettre à jour l'interface utilisateur avec les détails du tournoi
                    updateTournamentInterface(data);
                    
                    // Charger les phases et matchs en fonction du statut du tournoi
                    if (data.status === 'in_progress' || data.status === 'starting_soon' || data.status === 'finished') {
                        loadPhasesAndMatches(tournoi_id);
                    }
                } else {
                    console.error("Erreur lors du chargement des détails du tournoi :", response.data);
                    // Réinitialiser les éléments d'interface en cas d'erreur
                    const tournamentNameElement = document.getElementById('tournoi-nom');
                    const tournamentStatusElement = document.getElementById('tournoi-status');
                    
                    if (tournamentNameElement) tournamentNameElement.textContent = "Erreur";
                    if (tournamentStatusElement) tournamentStatusElement.textContent = "Impossible de charger les détails du tournoi";
                }
            },
            error: function(error) {
                console.error("Erreur AJAX (détails du tournoi) :", error);
                // Réinitialiser les éléments d'interface en cas d'erreur
                const tournamentNameElement = document.getElementById('tournoi-nom');
                const tournamentStatusElement = document.getElementById('tournoi-status');
                
                if (tournamentNameElement) tournamentNameElement.textContent = "Erreur";
                if (tournamentStatusElement) tournamentStatusElement.textContent = "Erreur lors de la communication avec le serveur";
            }
        });
    };
    
    // Fonction pour mettre à jour l'interface utilisateur avec les détails du tournoi
    const updateTournamentInterface = (data) => {
        const tournamentNameElement = document.getElementById('tournoi-nom');
        const tournamentStatusElement = document.getElementById('tournoi-status');
        const tournamentCountdownElement = document.getElementById('tournoi-countdown');
        const periodeElement = document.getElementById('periode-tournoi');
        
        // Réinitialiser le compte à rebours par défaut
        tournamentCountdownSeconds = null;
        
        if (data.tournoi) {
            // Mettre à jour le nom du tournoi
            if (tournamentNameElement) tournamentNameElement.textContent = data.tournoi.Nom;
            
            // Mettre à jour le statut du tournoi
            if (tournamentStatusElement) {
                if (data.status === 'starting_soon') {
                    tournamentStatusElement.textContent = "Tournoi à venir";
                    
                    // Mettre à jour le compte à rebours
                    if (data.remaining_seconds && tournamentCountdownElement) {
                        tournamentCountdownSeconds = parseInt(data.remaining_seconds, 10);
                        const hours = Math.floor(tournamentCountdownSeconds / 3600);
                        const minutes = Math.floor((tournamentCountdownSeconds % 3600) / 60);
                        const seconds = tournamentCountdownSeconds % 60;
                        tournamentCountdownElement.textContent = `Débute dans ${hours}h ${minutes}m ${seconds}s`;
                    }
                } else if (data.status === 'in_progress') {
                    tournamentStatusElement.textContent = "En cours";
                    if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                } else if (data.status === 'finished') {
                    tournamentStatusElement.textContent = data.message || "Tournoi terminé";
                    if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                } else {
                    tournamentStatusElement.textContent = "Statut indéfini";
                    if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                }
            }
            
            // Mettre à jour la période du tournoi
            if (periodeElement && data.tournoi.Date_debut && data.tournoi.Date_fin) {
                const debutDate = new Date(data.tournoi.Date_debut);
                const finDate = new Date(data.tournoi.Date_fin);
                const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
                periodeElement.textContent = `Du ${debutDate.toLocaleDateString('fr-FR', options)} au ${finDate.toLocaleDateString('fr-FR', options)}`;
            } else if (periodeElement) {
                periodeElement.textContent = "";
            }
        } else {
            // Réinitialiser les éléments si aucun tournoi n'est disponible
            if (tournamentNameElement) tournamentNameElement.textContent = "";
            if (tournamentStatusElement) tournamentStatusElement.textContent = "Aucun tournoi sélectionné";
            if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
            if (periodeElement) periodeElement.textContent = "";
        }
    };

    // Fonction pour charger les phases et matchs du tournoi
    const loadPhasesAndMatches = (tournamentId) => {
        // D'abord, vérifier le statut du tournoi
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_tournament_details',
                tournoi_id: tournamentId
            },
            success: function(response) {
                if (response.success && response.data) {
                    const tournamentData = response.data;
                    
                    // Mettre à jour l'interface avec les détails du tournoi
                    updateTournamentInterface(tournamentData);
                    
                    // Si le tournoi est terminé, charger directement le classement général
                    if (tournamentData.status === 'finished') {
                        updateMainContentWithPhases([], tournamentData);
                        return;
                    }
                    
                    // Sinon, charger les phases normalement
                    jQuery.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'get_phases_details_tournament',
                            tournoi_id: tournamentId
                        },
                        success: function(phasesResponse) {
                            if (phasesResponse.success && phasesResponse.data) {
                                updateMainContentWithPhases(phasesResponse.data.phases, tournamentData);
                            } else {
                                console.error('Erreur lors du chargement des phases :', phasesResponse);
                                updateMainContentWithPhases([], tournamentData);
                            }
                        },
                        error: function(error) {
                            console.error('Erreur AJAX (phases) :', error);
                            updateMainContentWithPhases([], tournamentData);
                        }
                    });
                } else {
                    console.error('Erreur lors du chargement des détails du tournoi :', response);
                    updateMainContentWithPhases([]);
                }
            },
            error: function(error) {
                console.error('Erreur AJAX (détails du tournoi) :', error);
                updateMainContentWithPhases([]);
            }
        });
    };
    
    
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

    // Fonction pour synchroniser le statut du tournoi et mettre à jour le header
    const synchroniserTournoi = () => {
        return new Promise((resolve, reject) => {
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'check_tournament_status',
                },
                success: function(response) {
                    try {
                        // Vérifier si un tournoi a déjà été sélectionné
                        const savedTournamentId = localStorage.getItem('selected_tournament_id');
                        
                        // Traitement en fonction du statut
                        if (response.status === 'multiple-active') {
                            // Si plusieurs tournois sont actifs
                            
                            // Créer le bouton du sélecteur dans le header
                            createTournamentSelectorButton();
                            
                            // Si un tournoi a déjà été sélectionné, vérifier s'il est toujours disponible
                            if (savedTournamentId) {
                                const tournoisIds = response.tournois.map(t => t.ID.toString());
                                if (tournoisIds.includes(savedTournamentId)) {
                                    // Le tournoi est toujours disponible, charger ses détails
                                    loadTournamentDetails(savedTournamentId);
                                } else {
                                    // Le tournoi n'est plus disponible, supprimer la sélection
                                    localStorage.removeItem('selected_tournament_id');
                                    selectedTournament = null;
                                    
                                    // Afficher le sélecteur principal
                                    createTournamentSelector(response.tournois);
                                }
                            } else {
                                // Aucun tournoi sélectionné, afficher le sélecteur principal
                                createTournamentSelector(response.tournois);
                            }
                        } else {
                            // Pour les autres statuts (un seul tournoi actif ou aucun)
                            
                            // Supprimer le bouton du sélecteur et le menu déroulant s'ils existent
                            const selectorButton = document.getElementById('tournament-selector-button');
                            if (selectorButton) {
                                selectorButton.remove();
                            }
                            
                            const dropdownContainer = document.getElementById('tournament-selector-dropdown');
                            if (dropdownContainer) {
                                dropdownContainer.remove();
                            }
                            
                            // Supprimer le sélecteur principal s'il existe
                            const mainSelectorContainer = document.getElementById('tournament-selector');
                            if (mainSelectorContainer) {
                                mainSelectorContainer.remove();
                            }
                            
                            // Réinitialiser la sélection
                            localStorage.removeItem('selected_tournament_id');
                            selectedTournament = null;
                            
                            const tournamentStatusElement = document.getElementById('tournoi-status');
                            const tournamentNameElement = document.getElementById('tournoi-nom');
                            const tournamentCountdownElement = document.getElementById('tournoi-countdown');
                            const periodeElement = document.getElementById('periode-tournoi');

                            // Réinitialiser le compte à rebours par défaut
                            tournamentCountdownSeconds = null;

                            // Mise à jour de l'interface en fonction du statut
                            if (response.status === 'no-active') {
                                if (tournamentNameElement) tournamentNameElement.textContent = "";
                                if (tournamentStatusElement) tournamentStatusElement.textContent = "Aucun tournoi actif pour le moment";
                                if (periodeElement) periodeElement.textContent = "";
                                if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                            } else if (response.tournoi) {
                                // Un seul tournoi actif
                                if (tournamentNameElement) tournamentNameElement.textContent = response.tournoi.Nom;
                                
                                if (response.status === 'starting_soon') {
                                    if (tournamentStatusElement) tournamentStatusElement.textContent = "Tournoi à venir";
                                    
                                    // Mettre à jour le compte à rebours
                                    if (tournamentCountdownElement) {
                                        if (response.remaining_seconds) {
                                            tournamentCountdownSeconds = parseInt(response.remaining_seconds, 10);
                                        } else if (response.start_in) {
                                            tournamentCountdownSeconds = parseInt(response.start_in, 10);
                                        }
                                        
                                        if (tournamentCountdownSeconds !== null) {
                                            const hours = Math.floor(tournamentCountdownSeconds / 3600);
                                            const minutes = Math.floor((tournamentCountdownSeconds % 3600) / 60);
                                            const seconds = tournamentCountdownSeconds % 60;
                                            tournamentCountdownElement.textContent = `Débute dans ${hours}h ${minutes}m ${seconds}s`;
                                        } else {
                                            tournamentCountdownElement.textContent = "";
                                        }
                                    }
                                } else if (response.status === 'in_progress') {
                                    if (tournamentStatusElement) tournamentStatusElement.textContent = "En cours";
                                    if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                                } else if (response.status === 'finished') {
                                    if (tournamentStatusElement) tournamentStatusElement.textContent = "Tournoi terminé";
                                    if (tournamentCountdownElement) tournamentCountdownElement.textContent = "";
                                }
                                
                                // Mise à jour de la période du tournoi
                                if (periodeElement && response.tournoi.Date_debut && response.tournoi.Date_fin) {
                                    const debutDate = new Date(response.tournoi.Date_debut);
                                    const finDate = new Date(response.tournoi.Date_fin);
                                    const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' };
                                    periodeElement.textContent = `Du ${debutDate.toLocaleDateString('fr-FR', options)} au ${finDate.toLocaleDateString('fr-FR', options)}`;
                                } else if (periodeElement) {
                                    periodeElement.textContent = "";
                                }
                                selectTournament(response.tournoi.ID);
                            }
                        }
                        
                        // Résoudre la promesse une fois tout le traitement terminé
                        console.info("✅ Synchronisation du tournoi terminée avec succès");
                        resolve(response);
                        
                    } catch (error) {
                        console.error('❌ Erreur pendant le traitement de la synchronisation:', error);
                        reject(error);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('❌ Erreur AJAX (tournoi):', {
                        status: status,
                        error: error,
                        response: xhr.responseText
                    });
                    reject(new Error(`Erreur AJAX: ${status} - ${error}`));
                }
            });
        });
    };

document.addEventListener('DOMContentLoaded', () => {
    
    // Synchronisations initiales au chargement
    synchroniserHeure();
    synchroniserTournoi();
    
    // Mettre à jour l'horloge chaque seconde
    setInterval(updateServerTimeAndDate, 1000);

    // Mise à jour du compte à rebours du tournoi chaque seconde
    setInterval(updateCountdownClock, 1000);

    // Resynchroniser l'heure toutes les minutes
    setInterval(synchroniserHeure, 60000);
});

function nettoyer_poule_nom_js(poule_nom) {
    var match = poule_nom.match(/^(.*?)\s*\(.*?\)$/);
    if (match && match[1].trim() !== '') {
        return match[1].trim();
    }
    return poule_nom;
}
</script>