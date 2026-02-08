
const pouleOriginalHTML = document.querySelector('#poule').innerHTML;

// 1) fonction principale d'init timeline (reset + build)
function initTimeline() {
const main = document.querySelector('#poule');
// restore HTML de base
main.innerHTML = pouleOriginalHTML;

// rebuild
setupTimelineLayout();
initializeTimelineEvents();
setupScrollDetection();
syncHeight();
bindPouleButtons();
}

// 2) Délégation globale pour les boutons de validation/dévalidation
function bindPouleButtons() {
// Désactive d’abord tout ancien handler pour éviter les doublons
$(document).off('click', '.all-matches-played-btn');
$(document).off('click', '.all-matches-played-btn-unvalidated');

// Validation
$(document).on('click', '.all-matches-played-btn', function(e) {
    e.preventDefault();
    const pouleId = $(this).data('poule-id');
    $.post(ajaxurl, {
    action:   'update_isValid',
    poule_id: pouleId
    })
    .done(function(response) {
    const swalOpts = response.success
        ? showToast('La poule a été validée avec succès', 'success', true)
        : showToast('Une erreur s’est produite lors de la validation', 'error', true);
    })
    .fail(function() {
    alert('Erreur de connexion');
    });
});

// Dé-validation
$(document).on('click', '.all-matches-played-btn-unvalidated', function(e) {
    e.preventDefault();
    const pouleId = $(this).data('poule-unvalid-id');
    $.post(ajaxurl, {
    action:   'update_UnValid',
    poule_id: pouleId
    })
    .done(function(response) {
    const swalOpts = response.success
        ? showToast('La poule a été dévalidée avec succès', 'success',  true)
        : showToast('Une erreur s’est produite lors de la dévalidation', 'error', true);
    })
    .fail(function() {
    alert('Erreur de connexion');
    });
});
}


// 3) Gestion des onglets + appel initTimeline() si besoin
document.addEventListener('DOMContentLoaded', () => {
const tabs     = document.querySelectorAll('.nav-tab-wrapper .nav-tab');
const contents = document.querySelectorAll('.tab-content .tab');

function activateTab(targetId) {
    tabs.forEach(t => t.classList.toggle('nav-tab-active', t.getAttribute('href') === `#${targetId}`));
    contents.forEach(c => c.id === targetId
    ? c.classList.add('active')
    : c.classList.remove('active')
    );
    localStorage.setItem('activeTab', targetId);
    if (targetId === 'poule') initTimeline();
}

// Onglet initial
const saved = localStorage.getItem('activeTab');
activateTab(saved || tabs[0].getAttribute('href').substring(1));

// Clics
tabs.forEach(tab => {
    tab.addEventListener('click', e => {
    e.preventDefault();
    activateTab(tab.getAttribute('href').substring(1));
    });
});
});

// 2) syncHeight inchangé
function syncHeight() {
const timeline = document.querySelector('.phases-timeline-wrapper');
const content  = document.querySelector('.content-area');
if (!timeline || !content) return;

// Si on est en dessous de 600px, on force auto
if (window.innerWidth < 992) {
    timeline.style.height = 'auto';
    return;
}

// Sinon on garde la logique existante
const h    = content.offsetHeight;
const maxH = window.innerHeight;
timeline.style.height = Math.min(h, maxH) + 'px';
}

window.addEventListener('load',  syncHeight);
window.addEventListener('resize', syncHeight);



document.addEventListener('DOMContentLoaded', function() {
    setupTimelineLayout();
    initializeTimelineEvents();
    setupScrollDetection();
    bindPouleButtons();
});

function setupTimelineLayout() {
    const mainContent = document.querySelector('#poule');
    const tournamentContainer = document.createElement('div');
    tournamentContainer.className = 'tournament-container';

    const h2 = document.createElement('h2');
    h2.textContent = 'Classement par poules';


    const timelineWrapper = document.createElement('div');
    timelineWrapper.className = 'phases-timeline-wrapper';
    
    const timeline = document.querySelector('.phases-timeline');
    if (timeline) {
        timelineWrapper.appendChild(timeline);
        
        const timelineItems = timeline.querySelectorAll('.timeline-item');
        timelineItems.forEach((item, index) => {
            if (index < timelineItems.length - 1) {
                const connector = document.createElement('div');
                connector.className = 'timeline-connector';
                const nextItem = timelineItems[index + 1];
                if (item.classList.contains('completed') && nextItem.classList.contains('completed')) {
                    connector.classList.add('completed');
                }
                item.after(connector);
            }
        });
    }
    
    const contentArea = document.createElement('div');
    contentArea.className = 'content-area';
    
    const phaseContainers = document.querySelectorAll('.phase-container');
    phaseContainers.forEach(phase => {
        const phaseTitle = phase.querySelector('.phase-header h2');
        if (phaseTitle) {
            const phaseId = phaseTitle.textContent.trim().toLowerCase().replace(/\s+/g, '-');
            phase.setAttribute('data-phase-id', phaseId);
        }
        contentArea.appendChild(phase);
    });
    
    tournamentContainer.appendChild(timelineWrapper);
    tournamentContainer.appendChild(contentArea);
    mainContent.innerHTML = '';
        mainContent.appendChild(h2);

        
    mainContent.appendChild(tournamentContainer);
    
    updateTimelineItems();
}

function updateTimelineItems() {
    const timelineItems = document.querySelectorAll('.timeline-item');
    const phaseContainers = document.querySelectorAll('.phase-container');
    
    timelineItems.forEach((item, index) => {
        const dot = item.querySelector('.timeline-dot');
        const label = item.querySelector('.timeline-label');
        const date = item.querySelector('.timeline-date');
        
        const textContainer = document.createElement('div');
        textContainer.className = 'timeline-text';
        
        if (label) textContainer.appendChild(label);
        if (date) textContainer.appendChild(date);
        
        item.innerHTML = '';
        if (dot) item.appendChild(dot);
        item.appendChild(textContainer);
        
        if (phaseContainers[index]) {
            const phaseId = phaseContainers[index].getAttribute('data-phase-id');
            item.setAttribute('data-phase-id', phaseId);
        }
    });
}

function initializeTimelineEvents() {
    const timelineItems = document.querySelectorAll('.timeline-item');
    
    timelineItems.forEach(item => {
        item.addEventListener('click', function() {
            const phaseId = this.getAttribute('data-phase-id');
            scrollToPhase(phaseId);
        });
    });
    
    if (timelineItems.length > 0) {
        timelineItems[0].classList.add('active');
        const firstPhaseId = timelineItems[0].getAttribute('data-phase-id');
        const firstPhase = document.querySelector(`.phase-container[data-phase-id="${firstPhaseId}"]`);
        if (firstPhase) {
            firstPhase.setAttribute('data-active', 'true');
        }
    }
}

function scrollToPhase(phaseId) {
    const targetPhase = document.querySelector(`.phase-container[data-phase-id="${phaseId}"]`);
    
    if (targetPhase) {
        const offset = window.innerWidth > 992 ? 30 : 80;
        const targetPosition = targetPhase.getBoundingClientRect().top + window.pageYOffset - offset;
        
        window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
        });
        
        targetPhase.classList.add('highlight-phase');
        setTimeout(() => {
            targetPhase.classList.remove('highlight-phase');
        }, 2000);
        
        updateActiveState(phaseId);
    }
}

function updateActiveState(activePhaseId) {
    const timelineItems = document.querySelectorAll('.timeline-item');
    timelineItems.forEach(item => {
        const itemPhaseId = item.getAttribute('data-phase-id');
        item.classList.toggle('active', itemPhaseId === activePhaseId);
    });
    
    const phaseContainers = document.querySelectorAll('.phase-container');
    phaseContainers.forEach(phase => {
        const phaseId = phase.getAttribute('data-phase-id');
        phase.setAttribute('data-active', phaseId === activePhaseId ? 'true' : 'false');
    });
}

function setupScrollDetection() {
    const phaseContainers = document.querySelectorAll('.phase-container');
    const phasePositions = [];
    
    phaseContainers.forEach(phase => {
        const phaseId = phase.getAttribute('data-phase-id');
        phasePositions.push({
            id: phaseId,
            top: phase.offsetTop,
            bottom: phase.offsetTop + phase.offsetHeight
        });
    });
    
    window.addEventListener('scroll', function() {
        const scrollPosition = window.scrollY + 100;
        
        let activePhaseId = null;
        for (let i = 0; i < phasePositions.length; i++) {
            const phase = phasePositions[i];
            if (scrollPosition >= phase.top && scrollPosition < phase.bottom) {
                activePhaseId = phase.id;
                break;
            }
        }
        
        if (!activePhaseId && window.innerHeight + window.scrollY >= document.body.offsetHeight - 100) {
            activePhaseId = phasePositions[phasePositions.length - 1].id;
        }
        
        if (activePhaseId) {
            updateActiveState(activePhaseId);
        }
    });
    
    window.addEventListener('resize', function() {
        setTimeout(() => {
            phaseContainers.forEach((phase, index) => {
                const phaseId = phase.getAttribute('data-phase-id');
                phasePositions[index] = {
                    id: phaseId,
                    top: phase.offsetTop,
                    bottom: phase.offsetTop + phase.offsetHeight
                };
            });
        }, 200);
    });
}

jQuery(document).ready(function($) {
// Variables globales
const breakpointMobile = 992;
let isMobileView = window.innerWidth <= breakpointMobile;

// Fonction pour ajouter des attributs data-label aux cellules de tableau
function addDataLabelsToTables() {
$('.wp-list-table').each(function() {
    const $table = $(this);
    const $headers = $table.find('thead th');
    
    $headers.each(function(index) {
    // Extraire le texte sans les icônes de tri
    let columnLabel = $(this).clone()
        .children()
        .remove()
        .end()
        .text()
        .trim();
    
    $table.find('tbody tr').each(function() {
        $(this).find('td').eq(index).attr('data-label', columnLabel);
    });
    });
});
}

// Fonction pour envelopper les tableaux dans un conteneur
function wrapTablesInContainers() {
$('.wp-list-table').each(function() {
    if (!$(this).parent().hasClass('table-container')) {
    $(this).wrap('<div class="table-container"></div>');
    }
});
}

// OPTIMISÉ: Affichage amélioré des informations en mode mobile avec format "VS"
function optimizeResponsiveDisplay() {
// D'abord, nettoyons les éléments existants
$('.responsive-info-container').remove();

if (isMobileView) {
    $('#matches-table tbody tr, #matches-table-termines tbody tr').each(function() {
    const $row = $(this);
    
    // Récupérer les équipes/joueurs (supposés être dans la première et deuxième colonne pour un match)
    const team1Index = 0;
    const team2Index = 3; // Ajusté pour correspondre à l'index réel après les colonnes de score/fairplay
    
    // Trouver l'index de la colonne score
    const scoreIndex1 = 1; // Score équipe 1
    const scoreIndex2 = 4; // Score équipe 2
    
    // Récupérer les noms des équipes
    let team1 = $row.find('td').eq(team1Index).clone().children('.responsive-info').remove().end().find('p').text().trim();
    let team2 = $row.find('td').eq(team2Index).clone().children('.responsive-info').remove().end().find('p').text().trim();
    
    // Récupérer les scores
    let score1 = $row.find('td').eq(scoreIndex1).find('input').val() || '0';
    let score2 = $row.find('td').eq(scoreIndex2).find('input').val() || '0';
    
    // Informations importantes à afficher
    const infoFields = ['Phase', 'Terrain', 'Poule', 'Horaire'];
    let infoHTML = '<div class="match-details">';
    
    // Collecter les informations importantes
    infoFields.forEach(field => {
        const index = $row.closest('table').find('thead th').filter(function() {
        return $(this).text().trim().includes(field);
        }).index();
        
        if (index >= 0) {
        const cellValue = $row.find('td').eq(index).text().trim();
        if (cellValue) {
            infoHTML += `<div class="detail-item detail-${field.toLowerCase()}"><strong>${field}</strong> ${cellValue}</div>`;
        }
        }
    });
    infoHTML += '</div>';
    
    // Créer le conteneur d'informations responsive avec indication claire des scores
    const responsiveContainer = `
        <div class="responsive-info-container">
            <div class="match-teams">
            <div class="team-score-group">
            <div class="team-label">Équipe 1</div>
            <div class="team-name">${team1}</div>
            </div>
            <div class="team-score-group">
            <div class="team-label">Équipe 2</div>
            <div class="team-name">${team2}</div>
            </div>
        </div>
        ${infoHTML}
        </div>
    `;
    
    // Ajouter le conteneur au début de la rangée
    if (!$row.find('.responsive-info-container').length) {
        $row.prepend(responsiveContainer);
    }
    });
    
    // Ajouter les styles pour l'affichage des informations et scores
    if (!$('#responsive-info-styles').length) {
    $('head').append(`
        <style id="responsive-info-styles">
        @media screen and (max-width: ${breakpointMobile}px) {
            .responsive-info-container {
            display: flex;
            flex-direction: column;
            width: 100%;
            margin-bottom: var(--spacing-sm);
            background-color: var(--primary-ultra-light);
            border-radius: var(--border-radius);
            }
            
            .match-details {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-evenly;
            gap: var(--spacing-xs);
            margin-bottom: var(--spacing-xs);
            }
            
            .detail-item {
            display: inline-flex;
            align-items: center;
            font-size: 0.85rem;
            padding: 2px 8px;
            border-radius: 4px;
            margin-right: 4px;
            white-space: nowrap;
            color: var(--primary-dark);
            }
            
            .detail-item strong {
            margin-right: 4px;
            color: var(--primary);
            font-weight: 600;
            }
            
            .detail-terrain {
            background-color: var(--warning-light);
            color: var(--warning);
            }
            
            .detail-phase {
            background-color: var(--success-light);
            color: var(--success-dark);
            }
            
            .detail-horaire {
            background-color: var(--primary-light);
            color: var(--primary);
            }
            
            .match-teams {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: var(--spacing-xs);
            font-weight: 600;
            padding: var(--spacing-sm);
            border-bottom: 1px solid var(--border-color);
            }
            
            .team-score-group {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 40%;
            }
            
            .team-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            color: var(--gray);
            margin-bottom: 2px;
            }
            
            .team-name {
            font-weight: 600;
            color: var(--primary-dark);
            }
            
            .match-score {
            background-color: var(--primary);
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 1.1rem;
            }
            
            .wp-list-table tr {
            display: flex;
            flex-direction: column;
            margin-bottom: var(--spacing-md);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            background-color: white;
            }
            
            .wp-list-table td {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-sm) !important;
            border-bottom: 1px dashed var(--border-color);
            }
            
            .wp-list-table td:last-child {
            border-bottom: none;
            }
            
            .hide-on-mobile {
            display: none !important;
            }
            
            /* Pour les cellules avec attribut data-label */
            .wp-list-table tbody td[data-label]:before {
            content: attr(data-label);
            font-weight: 600;
            flex: 1;
            font-size: 0.85em;
            color: var(--gray);
            margin-right: var(--spacing-sm);
            }
            
            /* Styles améliorés pour les inputs de score */
            input.score-input {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-dark);
            text-align: center;
            background-color: var(--primary-ultra-light);
            border: 2px solid var(--primary-light);
            }
            
            input.score-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(34, 113, 177, 0.2);
            }
            
            /* Styles améliorés pour les inputs de fairplay */
            input.fairplay-input {
            background-color: var(--success-light);
            border: 2px solid var(--success-light);
            color: var(--success-dark);
            font-weight: 600;
            }
            
            input.fairplay-input:focus {
            border-color: var(--success);
            box-shadow: 0 0 0 3px rgba(46, 133, 64, 0.2);
            }
            
            /* Ajouter des labels explicites */
            td[data-label="Score équipe 1"]:before,
            td[data-label="Score équipe 2"]:before {
            color: var(--primary);
            font-weight: bold;
            }
            
            td[data-label="Fairplay équipe 1"]:before,
            td[data-label="Fairplay équipe 2"]:before {
            color: var(--success);
            font-weight: bold;
            }
        }
        </style>
    `);
    }
} else {
    // En mode desktop, on nettoie les éléments responsives
    $('.responsive-info-container').remove();
}
}

// Améliorer les select pour le filtrage
function enhanceFilterSelects() {
// Initialiser select2 sur tous les selects
if ($.fn.select2) {
    $('.searchable-select').select2({
    width: '100%',
    placeholder: "Rechercher une équipe...",
    allowClear: true,
    dropdownAutoWidth: true
    });
    
    // Adapter select2 pour les petits écrans
    $(window).on('resize', function() {
    $('.select2-container').css('width', '100%');
    });
}

// Ajouter un effet de feedback lors de la soumission des filtres
$('select[onchange]').on('change', function() {
    // Ajouter un indicateur visuel pendant le chargement
    if (!$('.loading-overlay').length) {
    $('.filters').append('<div class="loading-overlay"><span class="loading-spinner"></span> Chargement des résultats...</div>');
    }
    
    // Soumettre le formulaire après un court délai
    setTimeout(() => {
    $(this).closest('form').submit();
    }, 100);
});
}

// Fonction pour adapter l'affichage des tableaux en responsive
function setupResponsiveTables() {
// Colonnes à cacher en mode mobile (mais dont les informations seront affichées différemment)
const columnsToHideOnMobile = [
    "Phase",
    "Terrain",
    "Poule",
    "Horaire"
];

// Parcourir les en-têtes pour ajouter les classes
$('.wp-list-table thead th').each(function() {
    // Extraire le texte sans les icônes de tri
    let headerText = $(this).clone()
    .children()
    .remove()
    .end()
    .text()
    .trim();
    
    if (columnsToHideOnMobile.includes(headerText)) {
    const index = $(this).index();
    
    // Ajouter la classe à l'en-tête
    $(this).addClass('hide-on-mobile');
    
    // Ajouter la classe aux cellules correspondantes
    $(this).closest('table').find('tbody tr').each(function() {
        $(this).find('td').eq(index).addClass('hide-on-mobile');
    });
    }
});
}

// OPTIMISÉ: Ajout d'un bouton "Retour en haut" pour les longues listes
function addBackToTopButton() {
// Supprimer d'abord tout bouton existant pour éviter les doublons
$('#backToTopBtn').remove();

// On ajoute le bouton dès que > 5 lignes
if ($('.wp-list-table tbody tr').length > 5) {
    $('body').append(
    '<button id="backToTopBtn" class="back-to-top-btn" title="Retour en haut">' +
        '<i class="fa-solid fa-arrow-up"></i>' +
    '</button>'
    );

    // Afficher/masquer selon le scroll
    $(window).off('scroll.backToTop').on('scroll.backToTop', function() {
    if ($(this).scrollTop() > 300) {
        $('#backToTopBtn').addClass('show');
    } else {
        $('#backToTopBtn').removeClass('show');
    }
    });

    // Trigger initial pour définir l'état correct au chargement
    $(window).trigger('scroll');

    // Scroll to top en douceur
    $('#backToTopBtn').off('click').on('click', function(e) {
    e.preventDefault();
    $('html, body').animate({ scrollTop: 0 }, 300);
    });
}
}

// Amélioration des contrôles de saisie de scores
function enhanceScoreInputs() {
// Ajouter des indications visuelles pour les champs de score et fairplay
$('.score-input').each(function() {
    const $input = $(this);
    if (!$input.parent().find('.score-label').length) {
    $input.before('<div class="score-label">Score</div>');
    }
    
    // Ajouter une classe visuelle basée sur la valeur
    updateScoreInputVisual($input);
    
    // Mettre à jour l'apparence lors de la modification
    $input.on('input change', function() {
    updateScoreInputVisual($(this));
    });
});

// Gérer les indications pour fairplay
$('.fairplay-input').each(function() {
    const $input = $(this);
    if (!$input.parent().find('.fairplay-label').length) {
    $input.before('<div class="fairplay-label">Fair-play</div>');
    }
    
    // Ajouter une classe visuelle basée sur la valeur
    updateFairplayInputVisual($input);
    
    // Mettre à jour l'apparence lors de la modification
    $input.on('input change', function() {
    updateFairplayInputVisual($(this));
    });
});

// Ajouter des styles pour ces labels
if (!$('#enhanced-inputs-styles').length) {
    $('head').append(`
    <style id="enhanced-inputs-styles">
        .score-label, .fairplay-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        color: var(--gray);
        margin-bottom: 3px;
        font-weight: 500;
        text-align: center;
        }
        
        .score-input {
        position: relative;
        transition: all 0.3s;
        }
        
        .fairplay-label {
        color: var(--success-dark);
        }
        
        .score-highlight {
        background-color: rgba(34, 113, 177, 0.1);
        border-color: var(--primary);
        }
        
        .fairplay-low { background-color: #fff1f0; border-color: #ffccc7; }
        .fairplay-medium { background-color: #fffbe6; border-color: #ffe58f; }
        .fairplay-high { background-color: #f6ffed; border-color: #b7eb8f; }
        
        /* Bouton de sauvegarde plus visible */
        button[name="save_resultat"] {
        position: relative;
        overflow: hidden;
        }
        
        button[name="save_resultat"]:after {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        transform: translateX(-100%);
        transition: transform 0.3s;
        }
        
        button[name="save_resultat"]:hover:after {
        transform: translateX(0);
        }
        
        /* Grouper visuellement les champs de score et fairplay */
        .team-input-group {
        border-left: 3px solid transparent;
        padding-left: var(--spacing-xs);
        transition: all 0.3s;
        }
        
        tr:hover .team-input-group {
        border-left-color: var(--primary-light);
        }
    </style>
    `);
}

}

// Fonction pour mettre à jour l'apparence visuelle des inputs de score
function updateScoreInputVisual($input) {
const value = parseInt($input.val());
if (value > 0) {
    $input.addClass('score-highlight');
} else {
    $input.removeClass('score-highlight');
}
}

// Fonction pour mettre à jour l'apparence visuelle des inputs de fairplay
function updateFairplayInputVisual($input) {
const value = parseInt($input.val());

$input.removeClass('fairplay-low fairplay-medium fairplay-high');

if (value < 4) {
    $input.addClass('fairplay-low');
} else if (value < 7) {
    $input.addClass('fairplay-medium');
} else {
    $input.addClass('fairplay-high');
}
}

// OPTIMISÉ: Ajout de styles complémentaires pour le responsive
function addResponsiveStyles() {
if ($('#responsive-styles').length) {
    $('#responsive-styles').remove();
}

const responsiveStyles = `
    <style id="responsive-styles">
    /* Styles pour l'indicateur de chargement */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        background: rgba(255,255,255,0.9);
        padding: 12px;
        text-align: center;
        z-index: 1000;
        font-weight: 500;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        border-bottom: 2px solid var(--primary);
    }
    
    .loading-spinner {
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 3px solid rgba(34, 113, 177, 0.2);
        border-radius: 50%;
        border-top-color: var(--primary);
        animation: spin 1s linear infinite;
        vertical-align: middle;
        margin-right: 8px;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    /* Styles pour le bouton retour en haut */
    .back-to-top-btn {
        position: fixed;
        bottom: 20px;
        right: 20px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background-color: var(--primary);
        color: white;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transition: var(--transition);
        box-shadow: var(--shadow);
        z-index: 999;
        font-size: 18px;
    }
    
    .back-to-top-btn:hover {
        background-color: var(--primary-hover);
        transform: translateY(-3px);
        box-shadow: var(--shadow-hover);
    }
    
    .back-to-top-btn.show {
        opacity: 1;
        visibility: visible;
    }
    
    /* Amélioration des styles responsifs */
    @media screen and (max-width: ${breakpointMobile}px) {
        .table-container {
        overflow-x: visible;
        margin-bottom: var(--spacing-lg);
        box-shadow: none;
        border: none;
        }
        
        .wp-list-table {
        box-shadow: none;
        border: none;
        }
        
        .score-input-wrapper {
        width: 100%;
        max-width: 120px;
        }
        
        .show-on-mobile {
        display: block !important;
        }
        
        .wp-list-table td {
        position: relative;
        }
        
        /* Mettre en évidence les scores */
        input.score-input, input.fairplay-input {
        font-size: 1.1rem;
        text-align: center;
        }
        
        /* Badge de fairplay */
        .fairplay-badge {
        font-size: 0.7rem;
        background: var(--success-light);
        color: var(--success);
        padding: 2px 6px;
        border-radius: 10px;
        margin-left: 5px;
        }
    }
    </style>
`;

$('head').append(responsiveStyles);


$('.score-input')
    .on('focus', function() {
    if ($(this).val() === '0') $(this).val('');
    })
    .on('blur', function() {
    if ($(this).val().trim() === '') $(this).val('0');
    });

// Fairplay inputs
$('.fairplay-input')
    .on('focus', function() {
    if ($(this).val() === '0') $(this).val('');
    })
    .on('blur', function() {
    if ($(this).val().trim() === '') $(this).val('0');
    });

}

// Adaptation dynamique au redimensionnement
function handleResize() {
const wasInMobileView = isMobileView;
isMobileView = window.innerWidth <= breakpointMobile;

// Si on change de mode (mobile->desktop ou desktop->mobile)
if (wasInMobileView !== isMobileView) {
    // Réinitialiser l'interface pour le nouveau mode
    initResponsiveBehaviors();
}
}

// OPTIMISÉ: Initialiser tous les comportements responsives dans le bon ordre
function initResponsiveBehaviors() {
// 1. Ajouter les styles en premier
addResponsiveStyles();

// 2. Structurer les tableaux
wrapTablesInContainers();
addDataLabelsToTables();
setupResponsiveTables();

// 3. Optimiser l'affichage des informations importantes
optimizeResponsiveDisplay();

// 4. Améliorer les contrôles de saisie
if(isMobileView){
enhanceScoreInputs();
}

// 5. Ajouter les fonctionnalités interactives
enhanceFilterSelects();
addBackToTopButton();
}

// Appeler la fonction d'initialisation au chargement de la page
initResponsiveBehaviors();
window.initResponsiveBehaviors = initResponsiveBehaviors; // Exposer la fonction pour un appel manuel

// Écouter les événements de redimensionnement
$(window).off('resize.responsive').on('resize.responsive', function() {
    handleResize();
});


});

(function(global, $) {
'use strict';

// Variables partagées
const breakpointMobile = 992;
let isMobileView = window.innerWidth <= breakpointMobile;

// 2) Déclare toutes tes fonctions...
function addResponsiveStyles() { /* … */ }
function wrapTablesInContainers() { /* … */ }
function addDataLabelsToTables() { /* … */ }
function setupResponsiveTables() { /* … */ }
function optimizeResponsiveDisplay() { /* … */ }
function enhanceScoreInputs() { /* … */ }
function enhanceFilterSelects() { /* … */ }
function addBackToTopButton() { /* … */ }
function handleResize() {
    const wasMobile = isMobileView;
    isMobileView = window.innerWidth <= breakpointMobile;
    if (wasMobile !== isMobileView) {
    initResponsiveBehaviors();
    }
}

// 3) Fonction centrale d’initialisation
function initResponsiveBehaviors() {
    addResponsiveStyles();
    wrapTablesInContainers();
    addDataLabelsToTables();
    setupResponsiveTables();
    optimizeResponsiveDisplay();
    if (isMobileView) enhanceScoreInputs();
    enhanceFilterSelects();
    addBackToTopButton();
}

// 4) Expose-la **AVANT** tout appel externe
global.initResponsiveBehaviors = initResponsiveBehaviors;

// 5) Tu peux maintenant lancer ton ready et tes listeners
$(document).ready(function() {
    initResponsiveBehaviors();
    $(window).on('resize.responsive', handleResize);


});

})(window, jQuery);




document.addEventListener('DOMContentLoaded', function () {
    const tabs     = document.querySelectorAll('.nav-tab-wrapper .nav-tab');
    const contents = document.querySelectorAll('.tab-content .tab');

    // restaurer onglet actif
    const active = localStorage.getItem('activeTab');
    if (active) {
        tabs.forEach(t => t.classList.remove('nav-tab-active'));
        contents.forEach(c => c.classList.remove('active'));
        const tabSel = document.querySelector(`.nav-tab[href="#${active}"]`);
        const cont   = document.getElementById(active);
        if (tabSel && cont) {
            tabSel.classList.add('nav-tab-active');
            cont.classList.add('active');
            if (active === 'poule') initTimeline();
        }
    } else {
        // défaut : 1er onglet
        tabs[0].classList.add('nav-tab-active');
        contents[0].classList.add('active');
        if (tabs[0].getAttribute('href') === '#poule') initTimeline();
    }

    // clic sur onglet
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href').substring(1);

            // mise à jour classes
            tabs.forEach(t => t.classList.remove('nav-tab-active'));
            contents.forEach(c => c.classList.remove('active'));
            this.classList.add('nav-tab-active');
            document.getElementById(targetId).classList.add('active');

            // sauvegarde en localStorage
            localStorage.setItem('activeTab', targetId);

            // si on bascule sur poule, on reset + rebuild timeline
            if (targetId === 'poule') {
                initTimeline();
            }
        });
    });

    // Gestionnaire pour les matchs en cours
    document.querySelectorAll('.submit-score').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            // Récupération des champs du formulaire
            const score_eq1  = form.elements['score_eq1'].value;
            const score_eq2  = form.elements['score_eq2'].value;
            const match_id   = form.elements['match_id'].value;
            const tournoi_id = form.elements['tournoi_id'].value;
            const pouleId    = form.elements['poule_id'] ? form.elements['poule_id'].value : null;
            const is_playoff = form.elements['is_playoff']
                ? (form.elements['is_playoff'].value === "1" || form.elements['is_playoff'].value.toLowerCase() === "true")
                : false;

            // Validation playoff = pas d'égalité
            if (is_playoff && score_eq1 === score_eq2) {
                Swal.fire({
                    title: 'Match de playoff avec égalité',
                    text: "Dans un match de playoff un vainqueur est obligatoire.",
                    icon: 'error',
                    confirmButtonText: 'Modifier les scores'
                });
                return;
            }

            // Récupération des données de fairplay dans CE formulaire
            const fairplayData = collectFairplayData(form, match_id, tournoi_id);

            // Mise à jour avec toutes les données
            updateResultatsEtClassements({
                match_id,
                score_eq1,
                score_eq2,
                tournoi_id,
                pouleId,
                is_playoff,
                fairplayData
            }, form);
        });
    });

    // Gestionnaire pour les matchs terminés
    document.querySelectorAll('.submit-score-termine').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            const score_eq1   = form.elements['score_eq1'];
            const score_eq2   = form.elements['score_eq2'];
            const match_id    = form.elements['match_id'];
            const tournoi_id  = form.elements['tournoi_id'];
            const pouleId     = form.elements['poule_id'] ? form.elements['poule_id'].value : null;
            const is_playoff  = form.elements['is_playoff']
                ? form.elements['is_playoff'].value == "1" || form.elements['is_playoff'].value.toLowerCase() === "true"
                : false;

            if (is_playoff && score_eq1.value === score_eq2.value) {
                Swal.fire({
                    title: 'Égalité interdite en playoff',
                    text: "Dans un match de playoff, un vainqueur est obligatoire. Veuillez modifier les scores.",
                    icon: 'error',
                    confirmButtonText: 'Modifier les scores'
                });
                return;
            }

            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "ATTENTION : Vous allez soumettre de nouveaux scores.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, je suis sûr !',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Récupération des données de fairplay pour les matchs terminés
                    const fairplayData = collectFairplayData(form, match_id.value, tournoi_id.value);
                    
                    updateResultatsEtClassementsTermine({
                        match_id: match_id.value,
                        score_eq1: score_eq1.value,
                        score_eq2: score_eq2.value,
                        tournoi_id: tournoi_id.value,
                        pouleId,
                        is_playoff,
                        fairplayData
                    });
                }
            });
        });
    });

    // Fonction pour collecter les données de fairplay d'un formulaire
    function collectFairplayData(form, matchId, tournoiId) {
        const fairplayData = [];
        
        // Récupérer fairplay_eq1 si présent
        const fairplayEq1 = form.elements['fairplay_eq1'];
        if (fairplayEq1) {
            const rawValue = fairplayEq1.value.trim();
            const fairplayValue = rawValue === '' ? 0 : parseInt(rawValue, 10);
            
            fairplayData.push({
                match_id: fairplayEq1.dataset.matchId || matchId,
                equipe_id: fairplayEq1.dataset.equipeId,
                tournoi_id: fairplayEq1.dataset.tournoiId || tournoiId,
                fairplay_val: isNaN(fairplayValue) ? 0 : fairplayValue
            });
        }
        
        // Récupérer fairplay_eq2 si présent
        const fairplayEq2 = form.elements['fairplay_eq2'];
        if (fairplayEq2) {
            const rawValue = fairplayEq2.value.trim();
            const fairplayValue = rawValue === '' ? 0 : parseInt(rawValue, 10);
            
            fairplayData.push({
                match_id: fairplayEq2.dataset.matchId || matchId,
                equipe_id: fairplayEq2.dataset.equipeId,
                tournoi_id: fairplayEq2.dataset.tournoiId || tournoiId,
                fairplay_val: isNaN(fairplayValue) ? 0 : fairplayValue
            });
        }
        
        console.log('Données fairplay collectées:', fairplayData);
        return fairplayData;
    }

    function updateResultatsEtClassements(opts, form) {
        console.log('Début mise à jour avec options:', opts);
        
        // 1) Sauvegarder le résultat du match
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_save_match_result',
                match_id: opts.match_id,
                score_eq1: opts.score_eq1,
                score_eq2: opts.score_eq2
            },
            success: function() {
                console.log('Résultat du match sauvegardé');
                
                // 2) Sauvegarder les données de fairplay
                if (opts.fairplayData && opts.fairplayData.length > 0) {
                    saveFairplayData(opts.fairplayData, function() {
                        // 3) Continuer avec la mise à jour du classement
                        updateClassementAndContinue(opts, form);
                    });
                } else {
                    // Pas de données fairplay, continuer directement
                    updateClassementAndContinue(opts, form);
                }
            },
            error: function() {
                showToast('Erreur lors de la sauvegarde des résultats du match.', 'error');
            }
        });
    }

    function saveFairplayData(fairplayData, callback) {
        if (!fairplayData || fairplayData.length === 0) {
            console.log('Aucune donnée fairplay à sauvegarder');
            if (callback) callback();
            return;
        }

        console.log('Sauvegarde des données fairplay:', fairplayData);
        
        // Traiter chaque donnée fairplay individuellement
        let completedRequests = 0;
        let hasError = false;
        
        fairplayData.forEach(function(data) {
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'ajax_save_match_fairplay',
                    match_id: data.match_id,
                    fairplay_value: data.fairplay_val,
                    equipe_id: data.equipe_id,
                    tournoi_id: data.tournoi_id
                },
                success: function(response) {
                    console.log('Donnée fairplay sauvegardée:', data);
                    completedRequests++;
                    
                    // Quand toutes les requêtes sont terminées
                    if (completedRequests === fairplayData.length && !hasError) {
                        console.log('Toutes les données fairplay sauvegardées avec succès');
                        if (callback) callback();
                    }
                },
                error: function(xhr, status, error) {
                    hasError = true;
                    console.error('Erreur lors de la sauvegarde fairplay:', data, error);
                    showToast('Erreur lors de la sauvegarde des points de fairplay.', 'error');
                }
            });
        });
    }

    function updateClassementAndContinue(opts, form) {
        // Mise à jour du classement
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_update_classement',
                tournoi_id: opts.tournoi_id,
                poule_id: opts.pouleId
            },
            success: function() {
                console.log('Classement mis à jour');
                
                // Mise à jour des matchs fictifs
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ajax_update_match_fictif',
                        tournoi_id: opts.tournoi_id
                    },
                    success: function() {
                        console.log('Matchs fictifs mis à jour');
                        
                        // Vérification finale pour les playoffs
                        if (opts.is_playoff && opts.pouleId) {
                            checkAllMatchesAndValidate(opts, form);
                        } else {
                            showToast('Matchs mis à jour avec succès', 'success', true);
                        }
                    },
                    error: function() {
                        showToast('Erreur lors de la mise à jour des équipes fictives.', 'error');
                    }
                });
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: "Erreur lors de la mise à jour du classement.",
                });
            }
        });
    }

    function checkAllMatchesAndValidate(opts, form) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'check_all_matches_played',
                poule_id: opts.pouleId,
                tournoi_id: opts.tournoi_id
            },
            success: function(response) {
                if (response.success && response.data.all_matches_played) {
                    updatePouleIsValid(form);
                } else {
                    showToast('Matchs mis à jour, mais la poule n\'est pas encore complète.', 'info', true);
                }
            },
            error: function() {
                showToast('Erreur lors de la vérification des matchs de la poule.', 'error');
            }
        });
    }

    function updatePouleIsValid(form) {
        const pouleId = form.elements['poule_id'] ? form.elements['poule_id'].value : null;

        jQuery.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'update_isValid',
                poule_id: pouleId
            },
            success: function (response) {
                if (response.success) {
                    showToast('Poule validée avec succès', 'success', true);
                } else {
                    showToast('Erreur lors de la validation de la poule.', 'error');
                }
            },
            error: function () {
                showToast('Erreur de connexion pour la validation de la poule.', 'error');
            }
        });
    }

    function updateResultatsEtClassementsTermine(opts) {
        console.log('Mise à jour match terminé avec options:', opts);
        
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_save_match_result',
                match_id: opts.match_id,
                score_eq1: opts.score_eq1,
                score_eq2: opts.score_eq2
            },
            success: function () {
                console.log('Résultat match terminé sauvegardé');
                
                // Sauvegarder les données fairplay si présentes
                if (opts.fairplayData && opts.fairplayData.length > 0) {
                    saveFairplayData(opts.fairplayData, function() {
                        continueUpdateTermine(opts);
                    });
                } else {
                    continueUpdateTermine(opts);
                }
            },
            error: function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: "Erreur lors de l'enregistrement des résultats.",
                });
            }
        });
    }

    function continueUpdateTermine(opts) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_update_classement',
                tournoi_id: opts.tournoi_id,
                poule_id: opts.pouleId
            },
            success: function () {
                jQuery.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'ajax_update_match_fictif',
                        tournoi_id: opts.tournoi_id
                    },
                    success: function () {
                        // Si playoff, vérifier si tous les matchs sont joués
                        if (opts.is_playoff && opts.pouleId) {
                            jQuery.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'check_all_matches_played',
                                    poule_id: opts.pouleId,
                                    tournoi_id: opts.tournoi_id
                                },
                                success: function (response) {
                                    if (response.success && response.data.all_matches_played) {
                                        // Créer un objet form temporaire pour la validation
                                        const tempForm = {
                                            elements: {
                                                'poule_id': { value: opts.pouleId }
                                            }
                                        };
                                        updatePouleIsValid(tempForm);
                                    } else {
                                        showToast('Matchs mis à jour, mais la poule n\'est pas encore complète.', 'info', true);
                                    }
                                },
                                error: function () {
                                    showToast('Erreur lors de la vérification des matchs de la poule.', 'error');
                                }
                            });
                        } else {
                            showToast('Match terminé mis à jour avec succès', 'success', true);
                        }  
                    },
                    error: function () {
                        showToast('Erreur lors de la mise à jour des équipes fictives.', 'error');
                    }
                });
            },
            error: function () {
                showToast('Erreur lors de la mise à jour du classement.', 'error');
            }
        });
    }
});

document.addEventListener('DOMContentLoaded', () => {
const toastData = sessionStorage.getItem('toastData');
if (toastData) {
    // On supprime tout de suite pour ne pas réafficher à chaque reload ultérieur
    sessionStorage.removeItem('toastData');

    const { message, type } = JSON.parse(toastData);
    // Affichage sans reload à nouveau
    _showToast(message, type, false);
}
});

function showToast(message, type = 'success', reload = false) {
if (reload) {
    // Stockage temporaire en session pour le toast post-reload
    sessionStorage.setItem('toastData', JSON.stringify({ message, type }));
    // On reload immédiatement
    window.location.reload();
} else {
    // Affichage direct
    _showToast(message, type, false);
}
}

function _showToast(message, type = 'success') {
const toastConfig = {
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
    toast.addEventListener('mouseenter', Swal.stopTimer);
    toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
};

const Toast = Swal.mixin(toastConfig);
Toast.fire({ icon: type, title: message });
}

    
let allMatchesActuels = [];
let allMatchesTermines = [];
let currentPageActuel = 1;
let currentPageTermine = 1;
const matchsPerPage = 10;

const sortState = {};  // colonne -> true (asc) / false (desc)
const sortOrder = [];  // liste de colonnes dans l'ordre d'application

document.addEventListener('DOMContentLoaded', function () {
    const actuelContainer = document.querySelector("#actuel tbody");
    const finiContainer = document.querySelector("#fini tbody");

    allMatchesActuels = Array.from(actuelContainer.querySelectorAll("tr"));
    allMatchesTermines = Array.from(finiContainer.querySelectorAll("tr"));

    const storedPageActuel = localStorage.getItem('currentPageActuel');
    const storedPageTermine = localStorage.getItem('currentPageTermine');
    currentPageActuel = storedPageActuel ? parseInt(storedPageActuel) : 1;
    currentPageTermine = storedPageTermine ? parseInt(storedPageTermine) : 1;

    // Détection dynamique des types de colonnes
    const hasFairplay = document.querySelector('.fairplay-column') !== null;

    if (!hasFairplay){
        sortState[5] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(6);
        trier(6);  // Appliquer un tri initial

        sortState[7] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(8);
        trier(8);  // Appliquer un tri initial
    }else{
        sortState[7] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(8);
        trier(8);  // Appliquer un tri initial

        sortState[9] = false;  // Par exemple, initialisation du tri pour une colonne donnée
        sortOrder.length = 0;
        sortOrder.push(10);
        trier(10);  // Appliquer un tri initial 
    }

    updateArrows();
    showPageActuel(1);
    showPageTermine(1);

    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function () {
            localStorage.setItem('currentPageActuel', currentPageActuel);
            localStorage.setItem('currentPageTermine', currentPageTermine);
        });
    });
});

/**
 * Fonction améliorée pour trier à partir d'un en-tête
 */
function trierFromHeader(th) {
    if (!th) return;
    
    // Obtenir l'index réel de la colonne
    const columnIndex = th.cellIndex;
    
    trier(columnIndex);
}

function compareTimeRows(a, b, columnIndex) {
    const getTimeOfDay = (text) => {
        const m = text.match(/\d{2}\/\d{2}\/\d{4} (\d{2}):(\d{2})/);
        if (!m) return 0;
        const [, , , hour, minute] = m;
        return parseInt(hour, 10)*60 + parseInt(minute, 10);
    };
    const tA = getTimeOfDay(a.cells[columnIndex].textContent);
    const tB = getTimeOfDay(b.cells[columnIndex].textContent);
    const dir = sortState[columnIndex] ? 1 : -1;
    return (tA - tB) * dir;
}

function trier(columnIndex) {
    // Reset other sorts
    Object.keys(sortState).forEach(k => {
        if (parseInt(k,10) !== columnIndex) delete sortState[k];
    });
    // Toggle direction
    sortState[columnIndex] = !sortState[columnIndex];

    // Détection de la colonne date+heure (ici on reprend votre logique)
    const hasFairplay = document.querySelector('.fairplay-column') !== null;
    const isDateColumn = columnIndex === (hasFairplay ? 10 : 8);

    try {
        if (isDateColumn) {
            // 1) tri secondaire sur la date complète
            allMatchesActuels.sort((a, b) => compareRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareRows(a, b, columnIndex));
            // 2) tri principal sur l'heure seule
            allMatchesActuels.sort((a, b) => compareTimeRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareTimeRows(a, b, columnIndex));
        } else {
            // tri standard
            allMatchesActuels.sort((a, b) => compareRows(a, b, columnIndex));
            allMatchesTermines.sort((a, b) => compareRows(a, b, columnIndex));
        }
    } catch (e) {
        console.error('Erreur dans trier():', e);
    }

    // mise à jour de l’affichage
    showPageActuel(currentPageActuel);
    showPageTermine(currentPageTermine);
    updateArrows();
}

function showPageActuel(pageNumber) {
    currentPageActuel = pageNumber;
    localStorage.setItem('currentPageActuel', currentPageActuel);
    const start = (pageNumber - 1) * matchsPerPage;
    const end = start + matchsPerPage;
    const totalPages = Math.ceil(allMatchesActuels.length / matchsPerPage);

    const visibleRows = allMatchesActuels.slice(start, end);
    const actuelContainer = document.querySelector("#actuel tbody");
    actuelContainer.innerHTML = "";
    visibleRows.forEach(row => actuelContainer.appendChild(row));

    updatePagination(totalPages, pageNumber, 'actuel');
    window.initResponsiveBehaviors(); // Reinitialize responsive behaviors
}

function showPageTermine(pageNumber) {
    currentPageTermine = pageNumber;
    localStorage.setItem('currentPageTermine', currentPageTermine);
    const start = (pageNumber - 1) * matchsPerPage;
    const end = start + matchsPerPage;
    const totalPages = Math.ceil(allMatchesTermines.length / matchsPerPage);

    const visibleRows = allMatchesTermines.slice(start, end);
    const finiContainer = document.querySelector("#fini tbody");
    finiContainer.innerHTML = "";
    visibleRows.forEach(row => finiContainer.appendChild(row));

    updatePagination(totalPages, pageNumber, 'fini');
    window.initResponsiveBehaviors(); // Reinitialize responsive behaviors
}

function updatePagination(totalPages, pageNumber, tab) {
    const paginationContainer = document.getElementById(`pagination-${tab}`);
    const maxVisibleButtons = 3;
    paginationContainer.innerHTML = '';

    if (totalPages <= 1) return;

    const prevArrow = document.createElement('button');
    prevArrow.textContent = '«';
    prevArrow.disabled = pageNumber === 1;
    prevArrow.onclick = () => {
        if (tab === 'actuel') showPageActuel(pageNumber - 1);
        else showPageTermine(pageNumber - 1);
    };
    paginationContainer.appendChild(prevArrow);

    const startPage = Math.max(1, pageNumber - Math.floor(maxVisibleButtons / 2));
    const endPage = Math.min(totalPages, startPage + maxVisibleButtons - 1);

    for (let i = startPage; i <= endPage; i++) {
        const button = document.createElement('button');
        button.textContent = i;
        button.classList.add('pagination-button');
        if (i === pageNumber) button.classList.add('current');
        button.onclick = () => {
            if (tab === 'actuel') showPageActuel(i);
            else showPageTermine(i);
        };
        paginationContainer.appendChild(button);
    }

    const nextArrow = document.createElement('button');
    nextArrow.textContent = '»';
    nextArrow.disabled = pageNumber === totalPages;
    nextArrow.onclick = () => {
        if (tab === 'actuel') showPageActuel(pageNumber + 1);
        else showPageTermine(pageNumber + 1);
    };
    paginationContainer.appendChild(nextArrow);
}


/**
 * Compare two table rows for sorting - Version corrigée avec détection dynamique des colonnes
 */
function compareRows(a, b, columnIndex) {
    const cellA = a.cells[columnIndex], cellB = b.cells[columnIndex];
    const textA = cellA.textContent.trim();
    const textB = cellB.textContent.trim();

    // 1) Gérer en priorité les "N/A" : toujours les envoyer en fin de tri
    if (textA === "N/A" && textB !== "N/A") return 1;
    if (textB === "N/A" && textA !== "N/A") return -1;

    // 2) Détection dynamique du type de colonne
    const hasFairplay = document.querySelector('.fairplay-column') !== null;
    const isDateColumn = (columnIndex === (hasFairplay ? 10 : 8)) 
                    || /\d{2}\/\d{2}\/\d{4}/.test(textA);
    const isTerrainColumn = cellA.textContent.includes('Terrain') ||
                            columnIndex === (hasFairplay ? 8 : 6);

    let valA, valB;

    if (isDateColumn) {
        const parseDateFr = (t) => {
            const m = t.match(/^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}):(\d{2})$/);
            if (!m) return null;
            const [, dd, mm, yyyy, hh, min] = m;
            return new Date(`${yyyy}-${mm}-${dd}T${hh}:${min}`);
        };
        const dA = parseDateFr(textA), dB = parseDateFr(textB);
        if (!dA && !dB) return 0;
        if (!dA) return sortState[columnIndex] ? 1 : -1;
        if (!dB) return sortState[columnIndex] ? -1 : 1;
        valA = dA.getTime(); valB = dB.getTime();
    }
    else if (isTerrainColumn) {
        const nA = textA.match(/\d+/), nB = textB.match(/\d+/);
        if (nA && nB) {
            valA = +nA[0]; valB = +nB[0];
        } else {
            valA = textA.toLowerCase();
            valB = textB.toLowerCase();
        }
    }
    else {
        valA = textA.toLowerCase();
        valB = textB.toLowerCase();
    }

    const dir = sortState[columnIndex] ? 1 : -1;
    if (valA < valB) return -1 * dir;
    if (valA > valB) return 1 * dir;
    return 0;
}


// Select2 for search in filters equipes
    $(document).ready(function() {
    $('#equipes_id').select2({
        placeholder: "<?php echo esc_html($selected_team_name); ?>",
        minimumInputLength: 0,
        allowClear: true,
    });
});


function updateArrows() {
    const arrows = document.querySelectorAll("th i.tri");

    arrows.forEach(arrow => {
        const th = arrow.closest("th");
        const colIndex = th.cellIndex; // ➜ nouvelle méthode
        if (sortState.hasOwnProperty(colIndex)) {
            th.classList.add("active-sort");
            arrow.style.color = "green";
            arrow.style.opacity = "1";
            arrow.style.transform = sortState[colIndex] ? "rotate(90deg)" : "rotate(-90deg)";
        } else {
            th.classList.remove("active-sort");
            arrow.style.color = "#000";
            arrow.style.transform = "rotate(0deg)";
            arrow.style.opacity = "0.3";
        }
    });
}




document.addEventListener("DOMContentLoaded", function () {
    const classementTab = document.getElementById("classement-tab");
    const filters = document.querySelector(".filters");  // Assuming this is the container of your filters

    // Check if the 'Classement par Poule' tab should hide the filters based on sessionStorage
    if (sessionStorage.getItem("filtersHidden") === "true") {
        filters.style.display = "none";
    } else {
        filters.style.display = "block";
    }

    // Handle the click on the 'Classement par Poule' tab
    classementTab.addEventListener("click", function () {
        // Hide filters and store the state in sessionStorage
        filters.style.display = "none";
        sessionStorage.setItem("filtersHidden", "true");
    });

    // Optional: Make sure the filters are visible if another tab is clicked
    const otherTabs = document.querySelectorAll(
'.nav-tab-wrapper .nav-tab:not(#classement-tab)'
);


    otherTabs.forEach(tab => {
        tab.addEventListener("click", function () {
            // Show the filters when any other tab is clicked
            filters.style.display = "block";
            sessionStorage.setItem("filtersHidden", "false");
        });
    });
});




let allMatchesNonFinalises = [];

/**
 * Fonction corrigée pour récupérer les poules visibles dans les tableaux affichés
 */
function getVisiblePoules(printContent, dateFrom, dateTo, timeFrom, timeTo) {
    const visiblePoules = new Set();
    
    // Fonction utilitaire pour vérifier si une date correspond aux critères
    function matchesDateFilter(dateText) {
        if (!dateFrom || !dateTo || !timeFrom || !timeTo || !dateText || dateText === 'N/A') {
            return true;
        }
        
        const [datePart, timePart] = dateText.split(' ');
        if (!datePart || !timePart) return true;
        
        const [day, month, year] = datePart.split('/');
        if (!day || !month || !year) return true;
        
        const rowDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
        const rowTime = timePart.substring(0, 5);
        
        try {
            const rowDateTime = new Date(`${rowDate}T${rowTime}:00`);
            const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
            const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
            
            return rowDateTime >= fromDateTime && rowDateTime <= toDateTime;
        } catch (error) {
            console.warn('Erreur lors du parsing de date:', error);
            return true;
        }
    }
    
    // Fonction améliorée pour extraire le nom de poule d'une ligne de tableau
    function extractPouleFromRow(row) {
        const cells = row.querySelectorAll('td');
        
        // Identifier la colonne "Poule" en analysant les en-têtes du tableau parent
        const table = row.closest('table');
        if (table) {
            const headers = table.querySelectorAll('thead th');
            let pouleColumnIndex = -1;
            
            // Chercher l'index de la colonne "Poule"
            headers.forEach((header, index) => {
                const headerText = header.textContent.trim().toLowerCase();
                if (headerText.includes('poule') || headerText.includes('groupe')) {
                    pouleColumnIndex = index;
                }
            });
            
            // Si on a trouvé la colonne poule, récupérer sa valeur
            if (pouleColumnIndex >= 0 && cells[pouleColumnIndex]) {
                const pouleText = cells[pouleColumnIndex].textContent.trim();
                if (pouleText && pouleText !== 'N/A' && pouleText !== '-' && pouleText !== '') {
                    return pouleText;
                }
            }
        }
        
        // Fallback: chercher dans toutes les cellules
        for (const cell of cells) {
            const text = cell.textContent.trim();
            // Vérifier si le texte ressemble à un nom de poule
            if (text && text !== 'N/A' && text !== '-' && text !== '' && 
                (text.toLowerCase().includes('poule') || 
                text.toLowerCase().includes('groupe') ||
                /^[A-Z]$/.test(text) || // Poule A, B, C, etc.
                /^Poule\s+[A-Z0-9]+/i.test(text) ||
                /^Groupe\s+[A-Z0-9]+/i.test(text))) {
                return text;
            }
        }
        
        return null;
    }
    
    
    // Récupérer les poules des matchs actuels (non terminés)
    // CORRECTION: Récupérer les poules même pour 'current' et 'finished-active'
    if (printContent === 'current' || printContent === 'finished-active' || printContent === 'all') {
        
        if (typeof allMatchesActuels !== 'undefined' && allMatchesActuels.length > 0) {
            
            allMatchesActuels.forEach((row, index) => {
                try {
                    // Vérification du filtre de date
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match actuel ${index}:`, error);
                }
            });
        } else {
            console.log('DEBUG: Aucun match actuel trouvé');
        }
    }
    
    // Récupérer les poules des matchs terminés
    // CORRECTION: Récupérer les poules pour tous les types de contenu
    if (printContent === 'current' || printContent === 'finished-active' || printContent === 'all') {
        if (typeof allMatchesTermines !== 'undefined' && allMatchesTermines.length > 0) {
            allMatchesTermines.forEach((row, index) => {
                try {
                    // Vérification du filtre de date
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match terminé ${index}:`, error);
                }
            });
        } else {
            console.log('DEBUG: Aucun match terminé trouvé');
        }
    }
    
    // Récupérer les poules des matchs non finalisés (seulement pour 'all')
    if (printContent === 'all') {
        
        if (typeof allMatchesNonFinalises !== 'undefined' && allMatchesNonFinalises.length > 0) {
            
            allMatchesNonFinalises.forEach((match, index) => {
                try {
                    // Vérifier le filtre de date si applicable
                    let includeMatch = true;
                    if (dateFrom && dateTo && timeFrom && timeTo && match.Horaire_depart) {
                        const matchDate = new Date(match.Horaire_depart);
                        const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
                        const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
                        includeMatch = matchDate >= fromDateTime && matchDate <= toDateTime;
                    }
                    
                    if (includeMatch) {
                        // Essayer différentes propriétés pour le nom de la poule
                        const pouleName = match.poule_nom || match.Poule_Nom || match.Poule_nom || match.poule;
                        
                        if (pouleName && 
                            pouleName.trim() !== 'N/A' && 
                            pouleName.trim() !== '' &&
                            pouleName.trim() !== '-') {
                            visiblePoules.add(pouleName.trim());
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match non finalisé ${index}:`, error);
                }
            });
        } else {
            console.log('DEBUG: Aucun match non finalisé trouvé');
        }
    }
    
    return visiblePoules;
}

/**
 * Section corrigée de la fonction preparePrint pour l'affichage des classements
 * Remplacez cette partie dans votre fonction preparePrint existante
 */
function preparePrint_ClassementSection(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter = 'all', showClassement = false, printWindow) {
    // SECTION CLASSEMENTS CORRIGÉE
    if (showClassement) {
        console.log('DEBUG: Début du traitement des classements');
        
        // CORRECTION: Récupérer les poules qui apparaissent dans les tableaux selon les paramètres
        // Peu importe le printContent, on veut afficher les classements des poules visibles
        const visiblePoules = getVisiblePoules(printContent, dateFrom, dateTo, timeFrom, timeTo);
        
        const classementTab = document.querySelector('#poule');
        if (classementTab) {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Classements par poule</h2>');
            
            const phaseContainers = classementTab.querySelectorAll('.phase-container');
            
            if (phaseContainers.length > 0 && visiblePoules.size > 0) {
                let hasVisibleContent = false;
                
                phaseContainers.forEach((phaseContainer, phaseIndex) => {
                    
                    // Cloner le conteneur de phase
                    const phaseClone = phaseContainer.cloneNode(true);
                    const pouleElements = phaseClone.querySelectorAll('.poule');
                    
                    let hasVisiblePouleInPhase = false;
                    
                    pouleElements.forEach((poule, pouleIndex) => {
                        const pouleNameElement = poule.querySelector('h3');
                        if (pouleNameElement) {
                            const pouleName = pouleNameElement.textContent.trim();

                            // Vérifier si cette poule apparaît dans les tableaux visibles
                            const shouldShow = visiblePoules.has(pouleName);
                            
                            if (!shouldShow) {
                                poule.remove();
                            } else {
                                hasVisiblePouleInPhase = true;
                                hasVisibleContent = true;
                            }
                        } else {
                            console.log(`DEBUG: Poule ${pouleIndex} sans nom trouvé`);
                        }
                    });
                    
                    // Ajouter la phase seulement si elle contient des poules visibles
                    if (hasVisiblePouleInPhase) {
                        printWindow.document.write(phaseClone.outerHTML);
                    } else {
                        console.log(`DEBUG: Phase ${phaseIndex} ignorée (aucune poule visible)`);
                    }
                });
                
                if (!hasVisibleContent) {
                    printWindow.document.write('<p>Aucun classement ne correspond aux matchs affichés avec les critères de filtrage sélectionnés.</p>');
                }
            } else {
                if (visiblePoules.size === 0) {
                    printWindow.document.write('<p>Aucune poule trouvée dans les matchs affichés avec les critères de filtrage sélectionnés.</p>');
                } else {
                    printWindow.document.write('<p>Aucun classement disponible.</p>');
                }
            }
            printWindow.document.write('</div>');
        } else {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Classements par poule</h2>');
            printWindow.document.write('<p>Onglet classement non trouvé dans le DOM.</p>');
            printWindow.document.write('</div>');
        }
    }
}
/**
 * Fonction améliorée pour filtrer et afficher les classements
 */
function addClassementsToePrint(visiblePoules, printWindow) {
    console.log('DEBUG: Début addClassementsToePrint avec', visiblePoules.size, 'poules visibles');
    
    if (visiblePoules.size === 0) {
        console.log('DEBUG: Aucune poule visible');
        printWindow.document.write('<p>Aucune poule trouvée dans les matchs affichés avec les critères de filtrage sélectionnés.</p>');
        return;
    }
    
    const classementTab = document.querySelector('#poule');
    if (!classementTab) {
        console.log('DEBUG: Onglet classement non trouvé');
        printWindow.document.write('<p>Onglet classement non trouvé dans le DOM.</p>');
        return;
    }
    
    // Fonction pour normaliser les noms de poules pour la comparaison
    function normalizePoolName(name) {
        if (!name) return '';
        return name.trim()
                .toLowerCase()
                .replace(/^(poule|groupe)\s+/i, '') // Enlever "Poule " ou "Groupe " du début
                .replace(/\s+/g, ' '); // Normaliser les espaces
    }
    
    // Fonction pour vérifier si une poule doit être affichée
    function shouldShowPoule(pouleName, visiblePoules) {
        const normalizedPouleName = normalizePoolName(pouleName);
        
        for (const visiblePoule of visiblePoules) {
            const normalizedVisiblePoule = normalizePoolName(visiblePoule);
            
            // Correspondance exacte après normalisation
            if (normalizedPouleName === normalizedVisiblePoule) {
                return true;
            }
            
            // Correspondance partielle
            if (normalizedPouleName.includes(normalizedVisiblePoule) || 
                normalizedVisiblePoule.includes(normalizedPouleName)) {
                return true;
            }
            
            // Correspondance pour les formats courts (A vs Poule A)
            if (normalizedPouleName === normalizedVisiblePoule.replace(/.*\s+/, '') ||
                normalizedVisiblePoule === normalizedPouleName.replace(/.*\s+/, '')) {
                return true;
            }
        }
        
        return false;
    }
    
    // Chercher les conteneurs de phases
    const phaseContainers = classementTab.querySelectorAll('.phase-container');
    console.log('DEBUG: Nombre de conteneurs de phases trouvés:', phaseContainers.length);
    
    if (phaseContainers.length === 0) {
        // Essayer d'autres sélecteurs possibles
        const alternativeSelectors = [
            '.poule',
            '.classement-poule', 
            '[class*="poule"]',
            '.equipes-table-container',
            'table.equipes-table'
        ];
        
        let foundContent = false;
        
        for (const selector of alternativeSelectors) {
            const elements = classementTab.querySelectorAll(selector);
            console.log(`DEBUG: Selector "${selector}" trouvé ${elements.length} éléments`);
            
            if (elements.length > 0) {
                elements.forEach((element, index) => {
                    // Chercher le nom de la poule dans différents endroits
                    const titleSelectors = ['h3', 'h2', '.poule-title', '.classement-title', '[class*="title"]'];
                    let pouleNameElement = null;
                    let pouleName = '';
                    
                    for (const titleSelector of titleSelectors) {
                        pouleNameElement = element.querySelector(titleSelector);
                        if (pouleNameElement) {
                            pouleName = pouleNameElement.textContent.trim();
                            break;
                        }
                    }
                    
                    // Si pas trouvé dans l'élément, chercher dans le parent
                    if (!pouleName) {
                        const parent = element.closest('.poule, .phase-container, .classement-section');
                        if (parent) {
                            for (const titleSelector of titleSelectors) {
                                pouleNameElement = parent.querySelector(titleSelector);
                                if (pouleNameElement) {
                                    pouleName = pouleNameElement.textContent.trim();
                                    break;
                                }
                            }
                        }
                    }
                    
                    console.log(`DEBUG: Élément ${index} - Poule trouvée: "${pouleName}"`);
                    
                    if (pouleName && shouldShowPoule(pouleName, visiblePoules)) {
                        console.log(`DEBUG: Affichage de la poule: "${pouleName}"`);
                        printWindow.document.write(element.outerHTML);
                        foundContent = true;
                    }
                });
                
                if (foundContent) break;
            }
        }
        
        if (!foundContent) {
            console.log('DEBUG: Aucun contenu alternatif trouvé');
            printWindow.document.write('<p>Aucun classement disponible dans la structure actuelle.</p>');
        }
        return;
    }
    
    // Traitement des phases normales
    let hasVisibleContent = false;
    
    phaseContainers.forEach((phaseContainer, phaseIndex) => {
        console.log(`DEBUG: Traitement de la phase ${phaseIndex}`);
        
        const phaseClone = phaseContainer.cloneNode(true);
        const pouleElements = phaseClone.querySelectorAll('.poule');
        console.log(`DEBUG: Phase ${phaseIndex} contient ${pouleElements.length} poules`);
        
        let hasVisiblePouleInPhase = false;
        
        pouleElements.forEach((poule, pouleIndex) => {
            // Chercher le nom de la poule avec différents sélecteurs
            const titleSelectors = ['h3', 'h2', '.poule-title', '.classement-title', '.poule-header h3'];
            let pouleNameElement = null;
            let pouleName = '';
            
            for (const selector of titleSelectors) {
                pouleNameElement = poule.querySelector(selector);
                if (pouleNameElement) {
                    pouleName = pouleNameElement.textContent.trim();
                    break;
                }
            }
            
            if (pouleName) {
                console.log(`DEBUG: Phase ${phaseIndex}, Poule ${pouleIndex}: "${pouleName}"`);
                
                if (shouldShowPoule(pouleName, visiblePoules)) {
                    console.log(`DEBUG: Conservation de la poule: "${pouleName}"`);
                    hasVisiblePouleInPhase = true;
                    hasVisibleContent = true;
                } else {
                    console.log(`DEBUG: Suppression de la poule: "${pouleName}"`);
                    poule.remove();
                }
            } else {
                console.log(`DEBUG: Phase ${phaseIndex}, Poule ${pouleIndex}: Nom non trouvé`);
                // Si pas de nom trouvé, on supprime par sécurité
                poule.remove();
            }
        });
        
        // Ajouter la phase seulement si elle contient des poules visibles
        if (hasVisiblePouleInPhase) {
            console.log(`DEBUG: Ajout de la phase ${phaseIndex} (contient des poules visibles)`);
            printWindow.document.write(phaseClone.outerHTML);
        } else {
            console.log(`DEBUG: Phase ${phaseIndex} ignorée (aucune poule visible)`);
        }
    });
    
    if (!hasVisibleContent) {
        console.log('DEBUG: Aucun contenu visible trouvé');
        printWindow.document.write('<p>Aucun classement ne correspond aux matchs affichés avec les critères de filtrage sélectionnés.</p>');
    } else {
        console.log('DEBUG: Classements affichés avec succès');
    }
}

/**
 * Fonction pour générer automatiquement les classements
 */
function generateClassements(matchsData) {
    if (!matchsData || matchsData.length === 0) {
        return '';
    }
    
    // Grouper les matchs par poule
    const matchsByPoule = {};
    const equipesStats = {};
    
    matchsData.forEach(match => {
        // Ignorer les matchs sans poule ou non terminés
        if (!match.Poule_Nom || !match.Poule_ID || 
            match.Score_e1 === null || match.Score_e2 === null ||
            match.Score_e1 === undefined || match.Score_e2 === undefined) {
            return;
        }
        
        const pouleKey = `${match.Poule_ID}_${match.Poule_Nom}`;
        
        if (!matchsByPoule[pouleKey]) {
            matchsByPoule[pouleKey] = [];
            equipesStats[pouleKey] = {};
        }
        
        matchsByPoule[pouleKey].push(match);
        
        // Initialiser les stats des équipes
        const equipe1 = match.Nom_Equipe1;
        const equipe2 = match.Nom_Equipe2;
        
        if (equipe1 && !equipesStats[pouleKey][equipe1]) {
            equipesStats[pouleKey][equipe1] = {
                nom: equipe1,
                matchs: 0,
                victoires: 0,
                nuls: 0,
                defaites: 0,
                buts_pour: 0,
                buts_contre: 0,
                diff: 0,
                points: 0
            };
        }
        
        if (equipe2 && !equipesStats[pouleKey][equipe2]) {
            equipesStats[pouleKey][equipe2] = {
                nom: equipe2,
                matchs: 0,
                victoires: 0,
                nuls: 0,
                defaites: 0,
                buts_pour: 0,
                buts_contre: 0,
                diff: 0,
                points: 0
            };
        }
        
        // Calculer les stats
        if (equipe1 && equipe2) {
            const score1 = parseInt(match.Score_e1);
            const score2 = parseInt(match.Score_e2);
            
            equipesStats[pouleKey][equipe1].matchs++;
            equipesStats[pouleKey][equipe2].matchs++;
            
            equipesStats[pouleKey][equipe1].buts_pour += score1;
            equipesStats[pouleKey][equipe1].buts_contre += score2;
            equipesStats[pouleKey][equipe2].buts_pour += score2;
            equipesStats[pouleKey][equipe2].buts_contre += score1;
            
            if (score1 > score2) {
                equipesStats[pouleKey][equipe1].victoires++;
                equipesStats[pouleKey][equipe1].points += 3;
                equipesStats[pouleKey][equipe2].defaites++;
            } else if (score1 < score2) {
                equipesStats[pouleKey][equipe2].victoires++;
                equipesStats[pouleKey][equipe2].points += 3;
                equipesStats[pouleKey][equipe1].defaites++;
            } else {
                equipesStats[pouleKey][equipe1].nuls++;
                equipesStats[pouleKey][equipe1].points += 1;
                equipesStats[pouleKey][equipe2].nuls++;
                equipesStats[pouleKey][equipe2].points += 1;
            }
            
            // Calculer la différence
            equipesStats[pouleKey][equipe1].diff = equipesStats[pouleKey][equipe1].buts_pour - equipesStats[pouleKey][equipe1].buts_contre;
            equipesStats[pouleKey][equipe2].diff = equipesStats[pouleKey][equipe2].buts_pour - equipesStats[pouleKey][equipe2].buts_contre;
        }
    });
    
    // Générer le HTML des classements
    let classementHTML = '<div class="classements-container">';
    
    Object.keys(matchsByPoule).forEach(pouleKey => {
        const [pouleId, pouleNom] = pouleKey.split('_');
        const equipes = Object.values(equipesStats[pouleKey]);
        
        if (equipes.length === 0) return;
        
        // Trier les équipes par points, puis par différence, puis par buts marqués
        equipes.sort((a, b) => {
            if (b.points !== a.points) return b.points - a.points;
            if (b.diff !== a.diff) return b.diff - a.diff;
            return b.buts_pour - a.buts_pour;
        });
        
        classementHTML += `
            <div class="classement-poule">
                <h3 class="classement-title">Classement - ${pouleNom}</h3>
                <table class="wp-list-table widefat striped classement-table">
                    <thead>
                        <tr>
                            <th class="pos-column">Pos</th>
                            <th class="team-column">Équipe</th>
                            <th class="stat-column">MJ</th>
                            <th class="stat-column">G</th>
                            <th class="stat-column">N</th>
                            <th class="stat-column">P</th>
                            <th class="stat-column">BP</th>
                            <th class="stat-column">BC</th>
                            <th class="stat-column">Diff</th>
                            <th class="stat-column">Pts</th>
                        </tr>
                    </thead>
                    <tbody>
        `;
        
        equipes.forEach((equipe, index) => {
            const position = index + 1;
            const rowClass = `classement-row position-${position}`;
            
            classementHTML += `
                <tr class="${rowClass}">
                    <td class="position">${position}</td>
                    <td class="team-name">${equipe.nom}</td>
                    <td class="stat-value">${equipe.matchs}</td>
                    <td class="stat-value">${equipe.victoires}</td>
                    <td class="stat-value">${equipe.nuls}</td>
                    <td class="stat-value">${equipe.defaites}</td>
                    <td class="stat-value">${equipe.buts_pour}</td>
                    <td class="stat-value">${equipe.buts_contre}</td>
                    <td class="stat-value ${equipe.diff >= 0 ? 'positive' : 'negative'}">${equipe.diff >= 0 ? '+' : ''}${equipe.diff}</td>
                    <td class="stat-value points">${equipe.points}</td>
                </tr>
            `;
        });
        
        classementHTML += `
                    </tbody>
                </table>
            </div>
        `;
    });
    
    classementHTML += '</div>';
    
    return classementHTML;
}

/**
 * Fonction corrigée pour récupérer les matchs non finalisés via AJAX avec tous les filtres
 */
function loadMatchsNonFinalises(dateFrom = null, dateTo = null, timeFrom = null, timeTo = null) {
    const phaseId = document.querySelector('#phases_id') ? document.querySelector('#phases_id').value : 0;
    const pouleId = document.querySelector('#poules_id') ? document.querySelector('#poules_id').value : 0;
    const terrainId = document.querySelector('#terrains_id') ? document.querySelector('#terrains_id').value : 0;
    const equipeId = document.querySelector('#equipes_id') ? document.querySelector('#equipes_id').value : 0;
    
    if (!tournoiId) {
        console.warn('ID du tournoi non trouvé');
        return Promise.resolve([]);
    }
    
    const formData = new FormData();
    formData.append('action', 'get_matchs_non_finalises');
    formData.append('tournoi_id', tournoiId);
    formData.append('phase_id', phaseId);
    formData.append('poule_id', pouleId);
    formData.append('terrain_id', terrainId);
    formData.append('equipe_id', equipeId);
    
    // AJOUT: Paramètres de période
    if (dateFrom && dateTo) {
        formData.append('date_from', dateFrom);
        formData.append('date_to', dateTo);
        formData.append('time_from', timeFrom || '00:00');
        formData.append('time_to', timeTo || '23:59');
    }
    
    return fetch(ajaxurl, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            allMatchesNonFinalises = data.data.matchs || [];
            return allMatchesNonFinalises;
        } else {
            console.error('Erreur lors du chargement des matchs non finalisés:', data.data);
            allMatchesNonFinalises = [];
            return [];
        }
    })
    .catch(error => {
        console.error('Erreur AJAX matchs non finalisés:', error);
        allMatchesNonFinalises = [];
        return [];
    });
}

/**
 * Filtre les matchs non finalisés selon les critères
 */
function filterMatchsNonFinalises(matchsData, dateFrom, dateTo, timeFrom, timeTo, phaseFilter) {
    if (!matchsData || matchsData.length === 0) {
        return [];
    }
    
    return matchsData.filter(match => {
        // Filtrage par phase
        if (phaseFilter && phaseFilter !== '0' && phaseFilter !== 'all' && match.phase_id !== phaseFilter) {
            return false;
        }
        
        // Filtrage par date/heure - LOGIQUE CORRIGÉE
        if (dateFrom && dateTo && timeFrom && timeTo && match.Horaire_depart) {
            // Parse de la date du match
            const matchDate = new Date(match.Horaire_depart);
            if (isNaN(matchDate.getTime())) {
                return false; // Date invalide
            }
            
            // Construction des dates de début et fin avec les heures
            const startDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
            const endDateTime = new Date(`${dateTo}T${timeTo}:59`);
            
            // Vérification que la date du match est dans la plage
            if (matchDate < startDateTime || matchDate > endDateTime) {
                return false;
            }
        }
        
        return true;
    });
}

/**
 * Crée le tableau HTML pour les matchs non finalisés - FONCTION AMÉLIORÉE
 * AVEC gestion du filtrage intégré
 */
function createMatchsNonFinalisesTable(matchsData, dateFrom = null, dateTo = null, timeFrom = null, timeTo = null) {
    if (!matchsData || matchsData.length === 0) {
        return '<div class="no-matches-message"><p>Aucun match non finalisé trouvé.</p></div>';
    }
    
    // DÉDUPLICATION DES MATCHS - Utiliser l'ID comme clé unique
    const uniqueMatches = {};
    matchsData.forEach(match => {
        if (match.ID && !uniqueMatches[match.ID]) {
            uniqueMatches[match.ID] = match;
        }
    });
    
    let uniqueMatchsArray = Object.values(uniqueMatches);
    
    // APPLIQUER LE FILTRAGE PAR PÉRIODE si fourni
    if (dateFrom && dateTo && timeFrom && timeTo) {
        uniqueMatchsArray = applyPeriodFilterToNonFinalisedMatches(
            uniqueMatchsArray, 
            dateFrom, 
            dateTo, 
            timeFrom, 
            timeTo
        );
    }
    
    if (uniqueMatchsArray.length === 0) {
        return '<div class="no-matches-message"><p>Aucun match non finalisé ne correspond aux critères de filtrage.</p></div>';
    }
    
    // Message d'information
    let infoMessage = `
        <div class="matchs-non-finalises-info info-message">
            <i class="fas fa-info-circle"></i>
            Les équipes de ces matchs seront déterminées selon les résultats des phases précédentes.
        </div>
    `;
    
    // STRUCTURE avec la classe CSS spécifique pour les matchs non finalisés
    let tableHTML = `
        ${infoMessage}
        <table class="wp-list-table widefat striped impression-table matchs-non-finalises">
            <thead>
                <tr>
                    <th class="manage-column team-column">Équipe 1</th>
                    <th class="manage-column team-column">Équipe 2</th>
                    <th class="manage-column phase-column">Phase</th>
                    <th class="manage-column terrain-column">Terrain</th>
                    <th class="manage-column poule-column">Poule</th>
                    <th class="manage-column date-column">Horaire</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    uniqueMatchsArray.forEach(match => {
        // Formatage de la date identique aux autres tableaux
        let dateFormatted = 'N/A';
        if (match.Horaire_depart) {
            const date = new Date(match.Horaire_depart);
            if (!isNaN(date.getTime())) {
                dateFormatted = date.toLocaleString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        }
        
        // Gestion des équipes fictives – même logique que les autres tableaux
        let equipe1 = match.equipe1_nom || 'À déterminer';
        let equipe2 = match.equipe2_nom || 'À déterminer';

        // Si on a des informations sur l'origine de l'équipe 1
        if (match.classement_origin1 && match.poule_origin_nom1) {
        // Préfixe : nom de la poule
        equipe1 = `${match.poule_origin_nom1} - `;

        // Selon le type, on affiche V/P ou un ordinal
        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type1)) {
            // 1er → V, sinon P
            equipe1 += match.classement_origin1 == 1 ? 'V' : 'P';
        } else {
            // ordinal classique : 1er / 2ème, etc.
            const suffixe = match.classement_origin1 == 1 ? 'er' : 'ème';
            equipe1 += `${match.classement_origin1}${suffixe}`;
        }
        }

        // Même logique pour l'équipe 2
        if (match.classement_origin2 && match.poule_origin_nom2) {
        equipe2 = `${match.poule_origin_nom2} - `;

        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type2)) {
            equipe2 += match.classement_origin2 === 1 ? 'V' : 'P';
        } else {
            const suffixe2 = match.classement_origin2 === 1 ? 'er' : 'ème';
            equipe2 += `${match.classement_origin2}${suffixe2}`;
        }
        }
        
        // Nom de la poule avec gestion des cas particuliers
        let pouleNom = 'N/A';
        if (match.poule_nom && match.poule_nom.trim() !== '') {
            pouleNom = match.poule_nom.trim();
        } else if (match.poule_id && match.poule_id !== '0') {
            pouleNom = `Poule ${match.poule_id}`;
        }
        
        // STRUCTURE DE LIGNE SANS COLONNES DE SCORES
        tableHTML += `
            <tr class="match-row match-non-finalise">
                <td class="team-name">
                    <p><strong>${equipe1}</strong></p>
                </td>
                <td class="team-name">
                    <p><strong>${equipe2}</strong></p>
                </td>
                <td class="phase-name">
                    <p>${match.phase_nom || 'N/A'}</p>
                </td>
                <td class="terrain-name">
                    <p>${match.terrain_nom || 'N/A'}</p>
                </td>
                <td class="poule-name">
                    <p>${pouleNom}</p>
                </td>
                <td class="match-date">
                    ${dateFormatted}
                </td>
            </tr>
        `;
    });
    
    tableHTML += `
                </tbody>
            </table>
    `;
    
    return tableHTML;
}

/**
 * Crée les lignes de tableau pour les matchs non finalisés avec STRUCTURE HARMONISÉE
 * SANS SCORES et avec déduplication
 */
function createMatchsNonFinalisesTableRows(matchsData) {
    if (!matchsData || matchsData.length === 0) {
        return [];
    }
    
    // DÉDUPLICATION DES MATCHS - Utiliser l'ID comme clé unique
    const uniqueMatches = {};
    matchsData.forEach(match => {
        if (match.ID && !uniqueMatches[match.ID]) {
            uniqueMatches[match.ID] = match;
        }
    });
    
    const uniqueMatchsArray = Object.values(uniqueMatches);
    const rows = [];
    
    uniqueMatchsArray.forEach(match => {
        // Création de l'élément tr avec les MÊMES classes CSS
        const row = document.createElement('tr');
        row.className = 'match-row match-non-finalise';
        
        // Formatage de la date - IDENTIQUE aux autres tableaux
        let dateFormatted = 'N/A';
        if (match.Horaire_depart) {
            const date = new Date(match.Horaire_depart);
            if (!isNaN(date.getTime())) {
                dateFormatted = date.toLocaleString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        }
        
        // Gestion des équipes fictives - MÊME logique
        let equipe1 = match.equipe1_nom || 'À déterminer';
        let equipe2 = match.equipe2_nom || 'À déterminer';

        // Si on a des informations sur l'origine de l'équipe 1
        if (match.classement_origin1 && match.poule_origin_nom1) {
        // Préfixe : nom de la poule
        equipe1 = `${match.poule_origin_nom1} - `;

        // Selon le type, on affiche V/P ou un ordinal
        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type1)) {
            // 1er → V, sinon P
            equipe1 += match.classement_origin1 == 1 ? 'V' : 'P';
        } else {
            // ordinal classique : 1er / 2ème, etc.
            const suffixe = match.classement_origin1 == 1 ? 'er' : 'ème';
            equipe1 += `${match.classement_origin1}${suffixe}`;
        }
        }

        // Même logique pour l'équipe 2
        if (match.classement_origin2 && match.poule_origin_nom2) {
        equipe2 = `${match.poule_origin_nom2} - `;

        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type2)) {
            equipe2 += match.classement_origin2 === 1 ? 'V' : 'P';
        } else {
            const suffixe2 = match.classement_origin2 === 1 ? 'er' : 'ème';
            equipe2 += `${match.classement_origin2}${suffixe2}`;
        }
        }
        
        // Meilleure gestion du nom de la poule
        let pouleNom = 'N/A';
        if (match.poule_nom && match.poule_nom.trim() !== '') {
            pouleNom = match.poule_nom.trim();
        } else if (match.poule_id && match.poule_id !== '0') {
            pouleNom = `Poule ${match.poule_id}`;
        }
        
        // STRUCTURE DE CELLULES SANS COLONNES DE SCORES
        // Ordre: Équipe 1, Équipe 2, Phase, Terrain, Poule, Horaire
        row.innerHTML = `
            <td class="team-name">
                <p><strong>${equipe1}</strong></p>
            </td>
            <td class="team-name">
                <p><strong>${equipe2}</strong></p>
            </td>
            <td class="phase-name">
                <p>${match.phase_nom || 'N/A'}</p>
            </td>
            <td class="terrain-name">
                <p>${match.terrain_nom || 'N/A'}</p>
            </td>
            <td class="poule-name">
                <p>${pouleNom}</p>
            </td>
            <td class="match-date">
                ${dateFormatted}
            </td>
        `;
        
        rows.push(row);
    });
    
    return rows;
}


/**
 * Fonction corrigée pour filtrer les matchs non finalisés par période
 * Cette fonction applique le même filtrage que pour les matchs normaux et terminés
 */
function filterMatchsNonFinalisesForPrint(matchsData, dateFrom, dateTo, timeFrom, timeTo) {
    if (!matchsData || matchsData.length === 0) {
        return [];
    }
    
    // Si aucun filtre de période n'est défini, retourner tous les matchs
    if (!dateFrom || !dateTo || !timeFrom || !timeTo) {
        return matchsData;
    }
    
    return matchsData.filter(match => {
        // Vérifier si le match a une date/heure
        if (!match.Horaire_depart) {
            return false;
        }
        
        const matchDate = new Date(match.Horaire_depart);
        if (isNaN(matchDate.getTime())) {
            return false;
        }
        
        // Construction des dates de début et fin avec les heures (même logique que les autres matchs)
        const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
        const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
        
        // Vérifier si le match est dans la période
        return matchDate >= fromDateTime && matchDate <= toDateTime;
    });
}

/**
 * Fonction corrigée pour créer le tableau des matchs non finalisés avec filtrage par période
 * Applique le même principe de filtrage que les autres types de matchs
 */
function createMatchsNonFinalisesTableWithFilter(matchsData, dateFrom, dateTo, timeFrom, timeTo) {
    if (!matchsData || matchsData.length === 0) {
        return '<div class="no-matches-message"><p>Aucun match non finalisé trouvé.</p></div>';
    }
    
    // APPLIQUER LE FILTRAGE PAR PÉRIODE AVANT LA GÉNÉRATION DU TABLEAU
    const filteredMatches = filterMatchsNonFinalisesForPrint(matchsData, dateFrom, dateTo, timeFrom, timeTo);
    
    if (filteredMatches.length === 0) {
        return '<div class="no-matches-message"><p>Aucun match non finalisé ne correspond aux critères de filtrage par période.</p></div>';
    }
    
    // DÉDUPLICATION DES MATCHS - Utiliser l'ID comme clé unique
    const uniqueMatches = {};
    filteredMatches.forEach(match => {
        if (match.ID && !uniqueMatches[match.ID]) {
            uniqueMatches[match.ID] = match;
        }
    });
    
    const uniqueMatchsArray = Object.values(uniqueMatches);
    
    if (uniqueMatchsArray.length === 0) {
        return '<div class="no-matches-message"><p>Aucun match non finalisé unique trouvé après filtrage.</p></div>';
    }
    
    // Message d'information
    let infoMessage = `
        <div class="matchs-non-finalises-info info-message">
            <i class="fas fa-info-circle"></i>
            Les équipes de ces matchs seront déterminées selon les résultats des phases précédentes.
        </div>
    `;
    
    // STRUCTURE avec la classe CSS spécifique pour les matchs non finalisés
    let tableHTML = `
        ${infoMessage}
        <table class="wp-list-table widefat striped impression-table matchs-non-finalises">
            <thead>
                <tr>
                    <th class="manage-column team-column">Équipe 1</th>
                    <th class="manage-column team-column">Équipe 2</th>
                    <th class="manage-column phase-column">Phase</th>
                    <th class="manage-column terrain-column">Terrain</th>
                    <th class="manage-column poule-column">Poule</th>
                    <th class="manage-column date-column">Horaire</th>
                </tr>
            </thead>
            <tbody>
    `;
    
    uniqueMatchsArray.forEach(match => {
        // Formatage de la date identique aux autres tableaux
        let dateFormatted = 'N/A';
        if (match.Horaire_depart) {
            const date = new Date(match.Horaire_depart);
            if (!isNaN(date.getTime())) {
                dateFormatted = date.toLocaleString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        }
        
        // Gestion des équipes fictives - MÊME logique que les autres tableaux
        let equipe1 = match.equipe1_nom || 'À déterminer';
        let equipe2 = match.equipe2_nom || 'À déterminer';

        // Si on a des informations sur l'origine de l'équipe 1
        if (match.classement_origin1 && match.poule_origin_nom1) {
        // Préfixe : nom de la poule
        equipe1 = `${match.poule_origin_nom1} - `;

        // Selon le type, on affiche V/P ou un ordinal
        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type1)) {
            // 1er → V, sinon P
            equipe1 += match.classement_origin1 == 1 ? 'V' : 'P';
        } else {
            // ordinal classique : 1er / 2ème, etc.
            const suffixe = match.classement_origin1 == 1 ? 'er' : 'ème';
            equipe1 += `${match.classement_origin1}${suffixe}`;
        }
        }

        // Même logique pour l'équipe 2
        if (match.classement_origin2 && match.poule_origin_nom2) {
        equipe2 = `${match.poule_origin_nom2} - `;

        if (['Match', 'classement', 'Classement'].includes(match.poule_origin_type2)) {
            equipe2 += match.classement_origin2 === 1 ? 'V' : 'P';
        } else {
            const suffixe2 = match.classement_origin2 === 1 ? 'er' : 'ème';
            equipe2 += `${match.classement_origin2}${suffixe2}`;
        }
        }
        
        // Nom de la poule avec gestion des cas particuliers
        let pouleNom = 'N/A';
        if (match.poule_nom && match.poule_nom.trim() !== '') {
            pouleNom = match.poule_nom.trim();
        } else if (match.poule_id && match.poule_id !== '0') {
            pouleNom = `Poule ${match.poule_id}`;
        }
        
        // STRUCTURE DE LIGNE SANS COLONNES DE SCORES
        tableHTML += `
            <tr class="match-row match-non-finalise">
                <td class="team-name">
                    <p><strong>${equipe1}</strong></p>
                </td>
                <td class="team-name">
                    <p><strong>${equipe2}</strong></p>
                </td>
                <td class="phase-name">
                    <p>${match.phase_nom || 'N/A'}</p>
                </td>
                <td class="terrain-name">
                    <p>${match.terrain_nom || 'N/A'}</p>
                </td>
                <td class="poule-name">
                    <p>${pouleNom}</p>
                </td>
                <td class="match-date">
                    ${dateFormatted}
                </td>
            </tr>
        `;
    });
    
    tableHTML += `
                </tbody>
            </table>
    `;
    
    return tableHTML;
}

/**
 * Section corrigée de la fonction preparePrint pour les matchs non finalisés
 * Remplace la section existante dans preparePrint()
 */
function preparePrint_NonFinalisesSection(printWindow, printContent, dateFrom, dateTo, timeFrom, timeTo) {
    // Matchs non finalisés (équipes fictives) - SECTION CORRIGÉE
    if (printContent === 'all') {
        printWindow.document.write('<div class="print-section">');
        printWindow.document.write('<h2>Matchs non finalisés</h2>');
        
        // UTILISER LA NOUVELLE FONCTION AVEC FILTRAGE INTÉGRÉ
        const matchesNonFinalisesHTML = createMatchsNonFinalisesTableWithFilter(
            allMatchesNonFinalises, 
            dateFrom, 
            dateTo, 
            timeFrom, 
            timeTo
        );
        
        printWindow.document.write(matchesNonFinalisesHTML);
        printWindow.document.write('</div>');
    }
}



/**
 * Affiche les options d'impression avec SweetAlert (version corrigée)
 */
function showPrintOptions() {
    // Vérifier si SweetAlert est chargé, sinon le charger dynamiquement
    if (typeof Swal === 'undefined') {
        const sweetalertScript = document.createElement('script');
        sweetalertScript.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
        sweetalertScript.onload = () => showPrintSwal();
        document.head.appendChild(sweetalertScript);
    } else {
        showPrintSwal();
    }
}

/**
 * Affiche SweetAlert avec les options d'impression améliorées
 */
function showPrintSwal() {
    // Récupération de toutes les phases disponibles pour le filtre
    const phasesSelect = document.querySelector('#phases_id');
    const phaseOptions = Array.from(phasesSelect.options).map(option => {
        return {
            value: option.value,
            text: option.textContent
        };
    });
    
    // Calculer le nombre total de pages pour informer l'utilisateur
    const totalPagesActuel = Math.ceil((allMatchesActuels || []).length / (matchsPerPage || 10));
    const totalPagesTermine = Math.ceil((allMatchesTermines || []).length / (matchsPerPage || 10));
    const totalPagesNonFinalise = Math.ceil(allMatchesNonFinalises.length / (matchsPerPage || 10));
    const totalPages = totalPagesActuel + totalPagesTermine + totalPagesNonFinalise;
    
    // HTML pour le contenu de SweetAlert avec des améliorations visuelles et informatives
    const modalContent = `
        <div class="print-options card">
            <div class="card-body">
                <div class="print-option">
                    <h4 class="print-section-title"><i class="fas fa-list-alt"></i> Contenu à exporter</h4>
                    <div class="radio-group">
                        <label class="radio-label"><input type="radio" name="print-content" value="current" checked> Onglet actuel uniquement</label>
                        <label class="radio-label"><input type="radio" name="print-content" value="finished-active"> Matchs terminés et en cours</label>
                        <label class="radio-label"><input type="radio" name="print-content" value="all"> Tous les matchs (terminés, en cours et non-finalisés)</label>
                    </div>
                </div>
                <div class="print-option">
                    <h4 class="print-section-title"><i class="fas fa-trophy"></i> Affichage des classements</h4>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="print-show-classement"> 
                            Inclure les classements par poule (génération automatique)
                        </label>
                    </div>
                </div>
                <div class="print-option" id="print-phase-option" style="display: none;">
                    <h4 class="print-section-title"><i class="fas fa-layer-group"></i> Phase à exporter</h4>
                    <div class="select-container">
                        <select id="print-phase-select" class="form-select">
                            ${phaseOptions.map(phase => `<option value="${phase.value}">${phase.text}</option>`).join('')}
                        </select>
                    </div>
                </div>
                <div class="print-option">
                    <h4 class="print-section-title"><i class="fas fa-calendar-alt"></i> Période de filtrage</h4>
                    <div class="checkbox-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="enable-date-filter"> 
                            Activer le filtrage par période
                        </label>
                    </div>
                    <div id="date-filter-container" class="date-filter-container" style="display: none; margin-top: 10px;">
                        <div class="date-field">
                            <label><strong>Du:</strong></label>
                            <input type="date" id="print-date-from" class="form-control">
                            <input type="time" id="print-time-from" class="form-control" value="00:00">
                        </div>
                        <div class="date-field">
                            <label><strong>Au:</strong></label>
                            <input type="date" id="print-date-to" class="form-control">
                            <input type="time" id="print-time-to" class="form-control" value="23:59">
                        </div>
                    </div>
                </div>
                <div class="print-option">
                    <h4 class="print-section-title"><i class="fas fa-download"></i> Format d'export</h4>
                    <div class="radio-group">
                        <label class="radio-label"><input type="radio" name="export-format" value="print" checked> <i class="fas fa-print"></i> Imprimer (PDF)</label>
                        <label class="radio-label" id="excel-option"><input type="radio" name="export-format" value="excel"> <i class="fas fa-file-excel"></i> Export Excel (.xlsx)</label>
                    </div>
                </div>
                <div class="print-preview-info notice notice-primary">
                    <i class="fas fa-info-circle"></i> <span id="export-info">Une fenêtre de prévisualisation s'ouvrira pour vérifier votre impression avant d'imprimer.</span>
                </div>
            </div>
        </div>
    `;
    
    // Affichage SweetAlert avec des styles améliorés
    Swal.fire({
        title: '<i class="fas fa-download"></i> Options d\'export',
        html: modalContent,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-download"></i> <span id="confirm-btn-text">Prévisualiser et imprimer</span>',
        cancelButtonText: 'Annuler',
        customClass: {
            container: 'print-swal-container',
            popup: 'print-swal-popup card',
            content: 'print-swal-content',
            confirmButton: 'button button-primary',
            cancelButton: 'button button-secondary'
        },
        didOpen: () => {
            // Gérer l'affichage conditionnel du sélecteur de phase
            const formatRadios = document.querySelectorAll('input[name="export-format"]');
            const phaseOptionDiv = document.querySelector('#print-phase-option');
            const classementCheckbox = document.querySelector('#print-show-classement');
            const excelOption = document.querySelector('#excel-option');
            const excelRadio = document.querySelector('input[name="export-format"][value="excel"]');
            const printRadio = document.querySelector('input[name="export-format"][value="print"]');
            const exportInfo = document.querySelector('#export-info');
            const confirmBtnText = document.querySelector('#confirm-btn-text');
            const enableDateFilter = document.querySelector('#enable-date-filter');
            const dateFilterContainer = document.querySelector('#date-filter-container');
            
            // Afficher/masquer les options en fonction de la sélection
            const toggleOptions = () => {
                const selectedFormat = document.querySelector('input[name="export-format"]:checked').value;
                const showClassement = classementCheckbox.checked;
                
                // Masquer toujours l'option de phase quand les classements sont activés
                phaseOptionDiv.style.display = 'none';
                
                // Désactiver Excel si les classements sont activés
                if (showClassement) {
                    // Désactiver l'option Excel
                    excelRadio.disabled = true;
                    excelOption.style.opacity = '0.5';
                    excelOption.style.pointerEvents = 'none';
                    excelOption.style.color = '#999';
                    
                    // Forcer la sélection sur "print" si Excel était sélectionné
                    if (selectedFormat === 'excel') {
                        printRadio.checked = true;
                    }
                } else {
                    // Réactiver l'option Excel
                    excelRadio.disabled = false;
                    excelOption.style.opacity = '1';
                    excelOption.style.pointerEvents = 'auto';
                    excelOption.style.color = '';
                }
                
                // Mettre à jour le texte selon le format actuel
                const currentFormat = document.querySelector('input[name="export-format"]:checked').value;
                if (currentFormat === 'excel' && !showClassement) {
                    exportInfo.innerHTML = '<i class="fas fa-file-excel"></i> Le fichier Excel sera téléchargé automatiquement.';
                    confirmBtnText.textContent = 'Télécharger Excel';
                } else {
                    exportInfo.innerHTML = '<i class="fas fa-print"></i> Une fenêtre de prévisualisation s\'ouvrira pour vérifier votre impression avant d\'imprimer.';
                    confirmBtnText.textContent = 'Prévisualiser et imprimer';
                }
            };
            
            // Gérer l'affichage du filtre de date
            const toggleDateFilter = () => {
                dateFilterContainer.style.display = enableDateFilter.checked ? 'block' : 'none';
            };
            
            // Initialiser l'état
            toggleOptions();
            toggleDateFilter();
            
            // Ajouter les écouteurs d'événements
            classementCheckbox.addEventListener('change', toggleOptions);
            enableDateFilter.addEventListener('change', toggleDateFilter);
            formatRadios.forEach(radio => {
                radio.addEventListener('change', toggleOptions);
            });
            
            // Pré-remplir les dates avec une période par défaut (mois en cours)
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            const formatDate = (date) => {
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };
            
            document.querySelector('#print-date-from').value = formatDate(firstDay);
            document.querySelector('#print-date-to').value = formatDate(lastDay);
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const printContent = document.querySelector('input[name="print-content"]:checked').value;
            const exportFormat = document.querySelector('input[name="export-format"]:checked').value;
            const phaseFilter = document.querySelector('#print-phase-select').value;
            const enableDateFilterChecked = document.querySelector('#enable-date-filter').checked;
            const dateFrom = enableDateFilterChecked ? document.querySelector('#print-date-from').value : null;
            const dateTo = enableDateFilterChecked ? document.querySelector('#print-date-to').value : null;
            const timeFrom = enableDateFilterChecked ? document.querySelector('#print-time-from').value : null;
            const timeTo = enableDateFilterChecked ? document.querySelector('#print-time-to').value : null;
            const showClassement = document.querySelector('#print-show-classement').checked;
            
            if (exportFormat === 'excel') {
                exportToExcel(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement);
            } else {
                preparePrint(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement);
            }
        }
    });
}

/**
    * Prépare le contenu pour l'impression
    * @param {string} printContent - Type de contenu à imprimer ('current', 'all')
    * @param {string} dateFrom - Date de début pour le filtre (format YYYY-MM-DD)
    * @param {string} dateTo - Date de fin pour le filtre (format YYYY-MM-DD)
    * @param {string} timeFrom - Heure de début pour le filtre (format HH:MM)
    * @param {string} timeTo - Heure de fin pour le filtre (format HH:MM)
    * @param {string} phaseFilter - ID de la phase à filtrer ou 'all'
    * @param {boolean} showClassement - Indique si les classements doivent être affichés
    */
function preparePrint(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter = 'all', showClassement = false) {
    // Création d'une copie des données avec les filtres actuels
    let printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Impression des matchs</title>');
    
    // Copie des styles CSS de la page actuelle
    const styleSheets = document.styleSheets;
    for (let i = 0; i < styleSheets.length; i++) {
        try {
            if (styleSheets[i].href) {
                const linkTag = document.createElement('link');
                linkTag.rel = 'stylesheet';
                linkTag.href = styleSheets[i].href;
                printWindow.document.head.appendChild(linkTag);
            }
        } catch (e) {
            console.warn("Impossible de copier une feuille de style", e);
        }
    }

    // Ajout des styles spécifiques pour l'impression avec orientation portrait
    printWindow.document.write(`
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                background-color: #fff;
                font-size: 16px; 
                line-height: 1.5; 
                color: #000; 
            }

            .print-header { margin-bottom: 25px; text-align: center; }
            .print-header h1 { margin: 0; color: #333; font-size: 24px; }
            .print-header p { color: #666; font-size: 14px; margin-top: 5px; }
            .print-section { margin-bottom: 35px; }
            .print-filters { 
                background-color: #f9f9f9; 
                padding: 15px; 
                border-radius: 5px; 
                margin-bottom: 20px; 
                font-size: 14px;
                border-left: 4px solid #0073aa;
            }
            .print-filters h3 {
                margin: 0 0 10px 0;
                color: #0073aa;
                font-size: 16px;
            }
            .filter-row {
                margin-bottom: 8px;
            }
            .period-info {
                background-color: #e8f4fd;
                padding: 10px;
                border-radius: 3px;
                margin-top: 10px;
                color: #0073aa;
                font-weight: 600;
            }

            /* Assure que les bordures soient collées et que le tableau tienne sur la page */
            .impression-table {
                border-collapse: collapse;
                width: 100%;
                max-width: 100%;
                table-layout: auto;
                overflow: visible;
            }

            /* Bordures plus foncées sur les cellules et en-têtes */
            .impression-table th,
            .impression-table td {
                border: 1px solid #888; 
                word-wrap: break-word;
                overflow-wrap: break-word;
            }

            .impression-table td, .impression-table th, .impression-table td p {
                font-size: 16px; 
                color: #333; 
            }
            .impression-table td {
                padding: var(--spacing-sm);
            }

            /* Styles pour les classements */
            .poule {
                margin-bottom: 20px;
                page-break-inside: avoid;
            }
            .poule-header {
                background-color: #f8f9fa;
                padding: 10px;
                border-bottom: 2px solid #dee2e6;
                margin-bottom: 10px;
            }
            .poule-header h3 {
                margin: 0;
                color: #495057;
                font-size: 18px;
            }
            .equipes-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }
            .equipes-table th,
            .equipes-table td {
                border: 1px solid #888;
                padding: 8px;
                text-align: left;
            }
            .equipes-table th {
                background-color: #f8f9fa;
                font-weight: bold;
            }
            .stats-badge {
                display: inline-block;
                padding: 2px 6px;
                border-radius: 3px;
                font-weight: bold;
            }
            .points-badge {
                background-color: #e3f2fd;
                color: #1976d2;
            }
            .ga-positive {
                background-color: #e8f5e8;
                color: #2e7d32;
            }
            .ga-negative {
                background-color: #ffebee;
                color: #c62828;
            }
            .ga-neutral {
                background-color: #f5f5f5;
                color: #757575;
            }
            
            @media print {
                .no-print { display: none; }
                button { display: none; }
                .print-header { margin-bottom: 20px; }
                
                @page {
                    size: A4 portrait;
                    margin: 0.5cm;
                }
                
                body {
                    margin: 0;
                    padding: 10px;
                }
                
                /* Optimisation des tableaux pour l'impression */
                .impression-table {
                    width: 100% !important;
                    max-width: none !important;
                    font-size: 14px !important;
                }
                
                .impression-table th,
                .impression-table td {
                    padding: 4px 2px !important;
                    font-size: 12px !important;
                    line-height: 1.2 !important;
                    word-break: break-word;
                    hyphens: auto;
                }
                
                .impression-table td p {
                    font-size: 12px !important;
                    margin: 0 !important;
                    line-height: 1.2 !important;
                }
                .wp-list-table thead th{
                    text-align: center !important;
                }
                
                /* Forcer l'ajustement automatique des colonnes */
                .impression-table th:nth-child(1),
                .impression-table td:nth-child(1) { width: 15%; } /* Équipe 1 */
                .impression-table th:nth-child(2),
                .impression-table td:nth-child(2) { width: 5%; } /* score */
                .impression-table th:nth-child(3),
                .impression-table td:nth-child(3) { width: 15%; } /* Équipe 2 */
                .impression-table th:nth-child(4),
                .impression-table td:nth-child(4) { width: 5%; } /* Score */
                .impression-table th:nth-child(5),
                .impression-table td:nth-child(5) { width: 15%; } /* Phase */
                .impression-table th:nth-child(6),
                .impression-table td:nth-child(6) { width: 10%; } /* Terrain */
                .impression-table th:nth-child(7),
                .impression-table td:nth-child(7) { width: 10%; } /* Poule */
                .impression-table th:nth-child(8),
                .impression-table td:nth-child(8) { width: 15%; } /* Date/Heure */
                
                /* Éviter les coupures de page dans les tableaux */
                .impression-table {
                    page-break-inside: avoid;
                }
                
                .print-section {
                    page-break-inside: avoid;
                    margin-bottom: 20px;
                }
            }

            /* Styles spécifiques pour les matchs non finalisés - Impression */

            /* Structure de base identique aux autres tableaux de matchs */
            .impression-table.matchs-non-finalises {
                border-collapse: collapse;
                width: 100%;
                max-width: 100%;
                table-layout: auto;
                overflow: visible;
            }

            /* Bordures cohérentes avec les autres tableaux */
            .impression-table.matchs-non-finalises th,
            .impression-table.matchs-non-finalises td {
                border: 1px solid #888; 
                word-wrap: break-word;
                overflow-wrap: break-word;
            }

            .impression-table.matchs-non-finalises td, 
            .impression-table.matchs-non-finalises th, 
            .impression-table.matchs-non-finalises td p {
                font-size: 16px; 
                color: #333; 
            }

            .impression-table.matchs-non-finalises td {
                padding: var(--spacing-sm);
            }

            /* En-têtes avec style cohérent */
            .impression-table.matchs-non-finalises th {
                background-color: #f8f9fa;
                font-weight: bold;
                padding: 10px 8px;
            }

            /* Lignes de matchs non finalisés */
            .impression-table.matchs-non-finalises .match-non-finalise {
                background-color: #fefefe;
            }

            .impression-table.matchs-non-finalises .match-non-finalise:nth-child(even) {
                background-color: #f9f9f9;
            }

            /* Styles pour l'affichage écran - largeurs adaptées aux 6 colonnes */
            .impression-table.matchs-non-finalises th:nth-child(1),
            .impression-table.matchs-non-finalises td:nth-child(1) { 
                width: 20%; /* Équipe 1 */
            }

            .impression-table.matchs-non-finalises th:nth-child(2),
            .impression-table.matchs-non-finalises td:nth-child(2) { 
                width: 20%; /* Équipe 2 */
            }

            .impression-table.matchs-non-finalises th:nth-child(3),
            .impression-table.matchs-non-finalises td:nth-child(3) { 
                width: 15%; /* Phase */
            }

            .impression-table.matchs-non-finalises th:nth-child(4),
            .impression-table.matchs-non-finalises td:nth-child(4) { 
                width: 12%; /* Terrain */
            }

            .impression-table.matchs-non-finalises th:nth-child(5),
            .impression-table.matchs-non-finalises td:nth-child(5) { 
                width: 15%; /* Poule */
            }

            .impression-table.matchs-non-finalises th:nth-child(6),
            .impression-table.matchs-non-finalises td:nth-child(6) { 
                width: 18%; /* Horaire */
            }

            /* Styles spécifiques pour l'impression */
            @media print {
                /* Optimisation des tableaux de matchs non finalisés pour l'impression */
                .impression-table.matchs-non-finalises {
                    width: 100% !important;
                    max-width: none !important;
                    font-size: 14px !important;
                }
                
                .impression-table.matchs-non-finalises th,
                .impression-table.matchs-non-finalises td {
                    padding: 4px 2px !important;
                    font-size: 12px !important;
                    line-height: 1.2 !important;
                    word-break: break-word;
                    hyphens: auto;
                }
                
                .impression-table.matchs-non-finalises td p {
                    font-size: 12px !important;
                    margin: 0 !important;
                    line-height: 1.2 !important;
                }
                
                /* Largeurs optimisées pour l'impression A4 - 6 colonnes sans scores */
                .impression-table.matchs-non-finalises th:nth-child(1),
                .impression-table.matchs-non-finalises td:nth-child(1) { 
                    width: 22%; /* Équipe 1 - plus large */
                }
                
                .impression-table.matchs-non-finalises th:nth-child(2),
                .impression-table.matchs-non-finalises td:nth-child(2) { 
                    width: 22%; /* Équipe 2 - plus large */
                }
                
                .impression-table.matchs-non-finalises th:nth-child(3),
                .impression-table.matchs-non-finalises td:nth-child(3) { 
                    width: 16%; /* Phase */
                }
                
                .impression-table.matchs-non-finalises th:nth-child(4),
                .impression-table.matchs-non-finalises td:nth-child(4) { 
                    width: 12%; /* Terrain */
                }
                
                .impression-table.matchs-non-finalises th:nth-child(5),
                .impression-table.matchs-non-finalises td:nth-child(5) { 
                    width: 14%; /* Poule */
                }
                
                .impression-table.matchs-non-finalises th:nth-child(6),
                .impression-table.matchs-non-finalises td:nth-child(6) { 
                    width: 14%; /* Horaire */
                }
                
                /* Éviter les coupures de page dans les tableaux de matchs non finalisés */
                .impression-table.matchs-non-finalises {
                    page-break-inside: avoid;
                }
                
                /* Message d'information pour les matchs non finalisés */
                .print-section h2 + .info-message {
                    background-color: #fff3cd;
                    border: 1px solid #ffeaa7;
                    padding: 8px 12px;
                    border-radius: 4px;
                    margin-bottom: 15px;
                    font-size: 12px;
                    color: #856404;
                }
            }

            /* Style pour le message d'information sur écran */
            .matchs-non-finalises-info {
                background-color: #fff3cd;
                border: 1px solid #ffeaa7;
                padding: 10px 15px;
                border-radius: 4px;
                margin-bottom: 20px;
                font-size: 14px;
                color: #856404;
            }

            .matchs-non-finalises-info .fas {
                margin-right: 8px;
                color: #f39c12;
            }

            /* Highlighting des équipes "À déterminer" */
            .impression-table.matchs-non-finalises .team-name p strong {
                color: #333;
            }

            .impression-table.matchs-non-finalises .team-name p strong:contains("À déterminer"),
            .impression-table.matchs-non-finalises .team-name p strong:contains("1er"),
            .impression-table.matchs-non-finalises .team-name p strong:contains("2ème"),
            .impression-table.matchs-non-finalises .team-name p strong:contains("3ème"),
            .impression-table.matchs-non-finalises .team-name p strong:contains("4ème") {
                color: #0073aa;
                font-style: italic;
            }

            /* Responsive pour les petits écrans */
            @media screen and (max-width: 768px) {
                .impression-table.matchs-non-finalises {
                    font-size: 12px;
                }
                
                .impression-table.matchs-non-finalises th,
                .impression-table.matchs-non-finalises td {
                    padding: 6px 4px;
                }
                
                .impression-table.matchs-non-finalises td p {
                    font-size: 12px;
                }
            }
        </style>
    `);
    printWindow.document.write('</head><body>');

    // En-tête d'impression
    const tournamentName = document.querySelector('.nom-tournoi').textContent;
    printWindow.document.write(`
        <div class="print-header">
            <h1>${tournamentName}</h1>
            <p>Document généré le ${new Date().toLocaleDateString('fr-FR')} à ${new Date().toLocaleTimeString('fr-FR')}</p>
        </div>
    `);

    // Récupération des informations de filtrage
    const phaseFilter_current = document.querySelector('#phases_id').value;
    const pouleFilter = document.querySelector('#poules_id').value;
    const terrainFilter = document.querySelector('#terrains_id').value;
    const equipeFilter = document.querySelector('#equipes_id').value;

    // Formatage de la période pour l'affichage
    let periodText = '';
    if (dateFrom && dateTo && timeFrom && timeTo) {
        const formatDateForDisplay = (dateStr) => {
            const [year, month, day] = dateStr.split('-');
            return `${day}/${month}/${year}`;
        };
        const formatTimeForDisplay = (timeStr) => {
            return timeStr; // déjà au format HH:MM
        };
        periodText = `Du ${formatDateForDisplay(dateFrom)} à ${formatTimeForDisplay(timeFrom)} au ${formatDateForDisplay(dateTo)} à ${formatTimeForDisplay(timeTo)}`;
    } else {
        periodText = 'Aucun filtrage par période';
    }

    printWindow.document.write(`
        <div class="print-filters">
            <h3><i class="fas fa-filter"></i> Filtres appliqués</h3>
            <div class="filter-row"><strong>Phase:</strong> ${document.querySelector('#phases_id option:checked').textContent}</div>
            <div class="filter-row"><strong>Poule:</strong> ${document.querySelector('#poules_id option:checked').textContent}</div>
            <div class="filter-row"><strong>Terrain:</strong> ${document.querySelector('#terrains_id option:checked').textContent}</div>
            <div class="filter-row"><strong>Équipe:</strong> ${document.querySelector('#equipes_id option:checked').textContent}</div>
            <div class="period-info">
                <i class="fas fa-calendar-alt"></i> <strong>Période:</strong> ${periodText}
            </div>
        </div>
    `);

    // Contenu à imprimer selon l'option choisie
    if (printContent === 'current' || printContent === 'finished-active' || printContent === 'all') {
        // Contenu actuel: matchs non terminés
        const matchesTab = document.querySelector('#actuel');
        if (matchesTab && (printContent === 'current' && matchesTab.classList.contains('active') || printContent === 'finished-active' || printContent === 'all')) {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Matchs</h2>');
            const tempMatchesTable = document.createElement('table');
            tempMatchesTable.className = 'wp-list-table widefat striped impression-table';
            const originalHeader = document.querySelector('#matches-table thead').cloneNode(true);
            const actionHeaderIndex = Array.from(originalHeader.querySelectorAll('th')).findIndex(th => 
                th.textContent.toLowerCase().includes('action')
            );
            if (actionHeaderIndex !== -1) {
                originalHeader.querySelectorAll('th')[actionHeaderIndex].remove();
            }
            tempMatchesTable.appendChild(originalHeader);
            const tempTbody = document.createElement('tbody');
            const matchesToPrint = [...allMatchesActuels];
            matchesToPrint.forEach(row => {
                if (dateFrom && dateTo && timeFrom && timeTo) {
                    let include = true;
                    const dateCell = row.querySelector('td:last-child').textContent;
                    if (dateCell && dateCell !== 'N/A') {
                        const [datePart, timePart] = dateCell.split(' ');
                        if (datePart && timePart) {
                            const [day, month, year] = datePart.split('/');
                            const rowDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
                            const rowTime = timePart.substring(0, 5);
                            const rowDateTime = new Date(`${rowDate}T${rowTime}:00`);
                            const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
                            const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
                            if (rowDateTime < fromDateTime || rowDateTime > toDateTime) {
                                include = false;
                            }
                        }
                    }
                    if (!include) return;
                }
                const clonedRow = row.cloneNode(true);
                const cells = clonedRow.querySelectorAll('td');
                cells.forEach(cell => {
                    if (cell.querySelector('button') || cell.querySelector('.action-btn')) {
                        cell.remove();
                    }
                });
                tempTbody.appendChild(clonedRow);
            });
            tempMatchesTable.appendChild(tempTbody);
            printWindow.document.write(tempMatchesTable.outerHTML);
            printWindow.document.write('</div>');
        }

        // Matchs terminés
        const finishedTab = document.querySelector('#fini');
        if (finishedTab && (printContent === 'current' && finishedTab.classList.contains('active') || printContent === 'finished-active' || printContent === 'all')) {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Matchs terminés</h2>');
            const tempFinishedTable = document.createElement('table');
            tempFinishedTable.className = 'wp-list-table widefat striped impression-table';
            const originalFinishedHeader = document.querySelector('#matches-table-termines thead').cloneNode(true);
            const actionHeaderIndex = Array.from(originalFinishedHeader.querySelectorAll('th')).findIndex(th => 
                th.textContent.toLowerCase().includes('action')
            );
            if (actionHeaderIndex !== -1) {
                originalFinishedHeader.querySelectorAll('th')[actionHeaderIndex].remove();
            }
            tempFinishedTable.appendChild(originalFinishedHeader);
            const tempTbody = document.createElement('tbody');
            const matchesToPrint = [...allMatchesTermines];
            matchesToPrint.forEach(row => {
                if (dateFrom && dateTo && timeFrom && timeTo) {
                    let include = true;
                    const dateCell = row.querySelector('td:last-child').textContent;
                    if (dateCell && dateCell !== 'N/A') {
                        const [datePart, timePart] = dateCell.split(' ');
                        if (datePart && timePart) {
                            const [day, month, year] = datePart.split('/');
                            const rowDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
                            const rowTime = timePart.substring(0, 5);
                            const rowDateTime = new Date(`${rowDate}T${rowTime}:00`);
                            const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
                            const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
                            if (rowDateTime < fromDateTime || rowDateTime > toDateTime) {
                                include = false;
                            }
                        }
                    }
                    if (!include) return;
                }
                const clonedRow = row.cloneNode(true);
                const cells = clonedRow.querySelectorAll('td');
                cells.forEach(cell => {
                    if (cell.querySelector('button') || cell.querySelector('.action-btn')) {
                        cell.remove();
                    }
                });
                tempTbody.appendChild(clonedRow);
            });
            tempFinishedTable.appendChild(tempTbody);
            printWindow.document.write(tempFinishedTable.outerHTML);
            printWindow.document.write('</div>');
        }

        // Matchs non finalisés (équipes fictives)
        if (printContent === 'all') {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Matchs non finalisés</h2>');
            const matchesNonFinalisesHTML = createMatchsNonFinalisesTableWithFilter(
                allMatchesNonFinalises, 
                dateFrom, 
                dateTo, 
                timeFrom, 
                timeTo
            );
            printWindow.document.write(matchesNonFinalisesHTML);
            printWindow.document.write('</div>');
        }
    }

    // SECTION CLASSEMENTS CORRIGÉE - Remplace la partie "if (showClassement)" dans preparePrint
    if (showClassement) {
        
        // CORRECTION: Récupérer les poules selon l'onglet actuellement actif et le contenu demandé
        let visiblePoules = new Set();
        
        // Fonction utilitaire pour vérifier si une date correspond aux critères
        function matchesDateFilter(dateText) {
            if (!dateFrom || !dateTo || !timeFrom || !timeTo || !dateText || dateText === 'N/A') {
                return true;
            }
            
            const [datePart, timePart] = dateText.split(' ');
            if (!datePart || !timePart) return true;
            
            const [day, month, year] = datePart.split('/');
            if (!day || !month || !year) return true;
            
            const rowDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
            const rowTime = timePart.substring(0, 5);
            
            try {
                const rowDateTime = new Date(`${rowDate}T${rowTime}:00`);
                const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
                const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
                
                return rowDateTime >= fromDateTime && rowDateTime <= toDateTime;
            } catch (error) {
                console.warn('Erreur lors du parsing de date:', error);
                return true;
            }
        }
    
    // Fonction pour extraire le nom de poule d'une ligne de tableau
    function extractPouleFromRow(row) {
        const cells = row.querySelectorAll('td');
        
        // Identifier la colonne "Poule" en analysant les en-têtes du tableau parent
        const table = row.closest('table');
        if (table) {
            const headers = table.querySelectorAll('thead th');
            let pouleColumnIndex = -1;
            
            // Chercher l'index de la colonne "Poule"
            headers.forEach((header, index) => {
                const headerText = header.textContent.trim().toLowerCase();
                if (headerText.includes('poule') || headerText.includes('groupe')) {
                    pouleColumnIndex = index;
                }
            });
            
            // Si on a trouvé la colonne poule, récupérer sa valeur
            if (pouleColumnIndex >= 0 && cells[pouleColumnIndex]) {
                const pouleText = cells[pouleColumnIndex].textContent.trim();
                if (pouleText && pouleText !== 'N/A' && pouleText !== '-' && pouleText !== '') {
                    return pouleText;
                }
            }
        }
        
        // Fallback: chercher dans toutes les cellules
        for (const cell of cells) {
            const text = cell.textContent.trim();
            // Vérifier si le texte ressemble à un nom de poule
            if (text && text !== 'N/A' && text !== '-' && text !== '' && 
                (text.toLowerCase().includes('poule') || 
                text.toLowerCase().includes('groupe') ||
                /^[A-Z]$/.test(text) || // Poule A, B, C, etc.
                /^Poule\s+[A-Z0-9]+/i.test(text) ||
                /^Groupe\s+[A-Z0-9]+/i.test(text))) {
                return text;
            }
        }
        
        return null;
    }
    
    // Récupérer les poules selon l'onglet actuellement actif
    if (printContent === 'current') {
        // Vérifier quel onglet est actuellement actif
        const matchesTab = document.querySelector('#actuel');
        const finishedTab = document.querySelector('#fini');
        
        if (matchesTab && matchesTab.classList.contains('active')) {
            // Récupérer uniquement les poules des matchs actuels
            if (typeof allMatchesActuels !== 'undefined' && allMatchesActuels.length > 0) {
                allMatchesActuels.forEach((row, index) => {
                    try {
                        const dateCell = row.querySelector('td:last-child');
                        const dateText = dateCell ? dateCell.textContent.trim() : '';
                        
                        if (matchesDateFilter(dateText)) {
                            const pouleName = extractPouleFromRow(row);
                            if (pouleName) {
                                visiblePoules.add(pouleName);
                            }
                        }
                    } catch (error) {
                        console.warn(`Erreur lors du traitement du match actuel ${index}:`, error);
                    }
                });
            }
        } else if (finishedTab && finishedTab.classList.contains('active')) {
            // Récupérer uniquement les poules des matchs terminés
            if (typeof allMatchesTermines !== 'undefined' && allMatchesTermines.length > 0) {
                allMatchesTermines.forEach((row, index) => {
                    try {
                        const dateCell = row.querySelector('td:last-child');
                        const dateText = dateCell ? dateCell.textContent.trim() : '';
                        
                        if (matchesDateFilter(dateText)) {
                            const pouleName = extractPouleFromRow(row);
                            if (pouleName) {
                                visiblePoules.add(pouleName);
                            }
                        }
                    } catch (error) {
                        console.warn(`Erreur lors du traitement du match terminé ${index}:`, error);
                    }
                });
            }
        }
    } else if (printContent === 'finished-active') {
        
        // Traiter les matchs actuels
        if (typeof allMatchesActuels !== 'undefined' && allMatchesActuels.length > 0) {
            allMatchesActuels.forEach((row, index) => {
                try {
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match actuel ${index}:`, error);
                }
            });
        }
        
        // Traiter les matchs terminés
        if (typeof allMatchesTermines !== 'undefined' && allMatchesTermines.length > 0) {
            allMatchesTermines.forEach((row, index) => {
                try {
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match terminé ${index}:`, error);
                }
            });
        }
    } else if (printContent === 'all') {
        
        // Traiter les matchs actuels
        if (typeof allMatchesActuels !== 'undefined' && allMatchesActuels.length > 0) {
            allMatchesActuels.forEach((row, index) => {
                try {
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match actuel ${index}:`, error);
                }
            });
        }
        
        // Traiter les matchs terminés
        if (typeof allMatchesTermines !== 'undefined' && allMatchesTermines.length > 0) {
            allMatchesTermines.forEach((row, index) => {
                try {
                    const dateCell = row.querySelector('td:last-child');
                    const dateText = dateCell ? dateCell.textContent.trim() : '';
                    
                    if (matchesDateFilter(dateText)) {
                        const pouleName = extractPouleFromRow(row);
                        if (pouleName) {
                            visiblePoules.add(pouleName);
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match terminé ${index}:`, error);
                }
            });
        }
        
        // Traiter les matchs non finalisés
        if (typeof allMatchesNonFinalises !== 'undefined' && allMatchesNonFinalises.length > 0) {
            allMatchesNonFinalises.forEach((match, index) => {
                try {
                    let includeMatch = true;
                    if (dateFrom && dateTo && timeFrom && timeTo && match.Horaire_depart) {
                        const matchDate = new Date(match.Horaire_depart);
                        const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
                        const toDateTime = new Date(`${dateTo}T${timeTo}:00`);
                        includeMatch = matchDate >= fromDateTime && matchDate <= toDateTime;
                    }
                    
                    if (includeMatch) {
                        const pouleName = match.poule_nom || match.Poule_Nom || match.Poule_nom || match.poule;
                        
                        if (pouleName && 
                            pouleName.trim() !== 'N/A' && 
                            pouleName.trim() !== '' &&
                            pouleName.trim() !== '-') {
                            visiblePoules.add(pouleName.trim());
                        }
                    }
                } catch (error) {
                    console.warn(`Erreur lors du traitement du match non finalisé ${index}:`, error);
                }
            });
        }
    }
    
    
    const classementTab = document.querySelector('#poule');
        if (classementTab) {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Classements par poule</h2>');
            
            const phaseContainers = classementTab.querySelectorAll('.phase-container');
            if (phaseContainers.length > 0 && visiblePoules.size > 0) {
                let hasVisibleContent = false;
                
                phaseContainers.forEach((phaseContainer, phaseIndex) => {
                    // Cloner le conteneur de phase
                    const phaseClone = phaseContainer.cloneNode(true);
                    const pouleElements = phaseClone.querySelectorAll('.poule');
                    
                    let hasVisiblePouleInPhase = false;
                    
                    pouleElements.forEach((poule, pouleIndex) => {
                        const pouleNameElement = poule.querySelector('h3');
                        if (pouleNameElement) {
                            const pouleName = pouleNameElement.textContent.trim();
                            
                            // Vérifier si cette poule apparaît dans les tableaux visibles
                            const shouldShow = visiblePoules.has(pouleName);
                            if (!shouldShow) {
                                poule.remove();
                            } else {
                                hasVisiblePouleInPhase = true;
                                hasVisibleContent = true;
                            }
                        } else {
                            console.log(`DEBUG: Poule ${pouleIndex} sans nom trouvé`);
                        }
                    });
                    
                    // Ajouter la phase seulement si elle contient des poules visibles
                    if (hasVisiblePouleInPhase) {
                        printWindow.document.write(phaseClone.outerHTML);
                    }
                });
                
                if (!hasVisibleContent) {
                    printWindow.document.write('<p>Aucun classement ne correspond aux matchs affichés avec les critères de filtrage sélectionnés.</p>');
                }
            } else {
                if (visiblePoules.size === 0) {
                    printWindow.document.write('<p>Aucune poule trouvée dans les matchs affichés avec les critères de filtrage sélectionnés.</p>');
                } else {
                    printWindow.document.write('<p>Aucun classement disponible.</p>');
                }
            }
            printWindow.document.write('</div>');
        } else {
            printWindow.document.write('<div class="print-section">');
            printWindow.document.write('<h2>Classements par poule</h2>');
            printWindow.document.write('<p>Onglet classement non trouvé dans le DOM.</p>');
            printWindow.document.write('</div>');
        }
    }

    // Bouton pour revenir à l'application
    printWindow.document.write(`
        <div class="no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print();" style="padding: 12px 24px; background-color: #0073aa; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 15px; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                <i class="fa-solid fa-print"></i> Imprimer maintenant
            </button>
            <button onclick="window.close();" style="padding: 12px 24px; margin-left: 15px; background-color: #f2f2f2; color: #333; border: none; border-radius: 4px; cursor: pointer; font-size: 15px; font-weight: 600; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                Fermer
            </button>
        </div>
    `);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
}

/**
    * Initialise les variables globales pour l'impression après le chargement du DOM
    */
document.addEventListener('DOMContentLoaded', function() {
    // Stockage de tous les matchs pour l'impression
    const actuelsRows = document.querySelectorAll('#matches-table tbody tr');
    const terminesRows = document.querySelectorAll('#matches-table-termines tbody tr');
    
    // IMPORTANT : on stocke dans de nouvelles variables pour l'impression
    const printMatchesActuels = Array.from(actuelsRows);
    const printMatchesTermines = Array.from(terminesRows);
    
    // NOUVEAU : Chargement des matchs non finalisés
    loadMatchsNonFinalises().then(matchsNonFinalises => {
        allMatchesNonFinalises = matchsNonFinalises;
        console.log('Matchs non finalisés chargés:', allMatchesNonFinalises.length);
    });
    
    // Fonction utilitaire pour créer un conteneur + bouton d'impression
    function createPrintOptionsContainer() {
        const container = document.createElement('div');
        container.className = 'print-options-container';
        const btn = document.createElement('button');
        btn.innerHTML = '<i class="fa-solid fa-print"></i> Imprimer';
        btn.className = 'print-btn';
        btn.onclick = showPrintOptions;
        container.appendChild(btn);
        return container;
    }
    
    // Pour chaque titre <h2> dans une tab
    const headers = document.querySelectorAll('.tab:not(#poule) h2');
    if (headers.length) {
        headers.forEach(header => {
            // Insère un nouveau conteneur <div>…</div> à l'intérieur du <h2>
            const printContainer = createPrintOptionsContainer();
            header.appendChild(printContainer);
        });
    } else {
        // Fallback : après les filtres extérieurs
        const filtersContainer = document.querySelector('.filters');
        if (filtersContainer) {
            const printContainer = createPrintOptionsContainer();
            filtersContainer.parentNode.insertBefore(printContainer, filtersContainer.nextSibling);
        }
    }
    
    // Ajout des styles CSS pour l'impression
    addPrintStyles();
});

/**
    * Ajoute les styles CSS pour l'impression et les éléments d'interface
    */
function addPrintStyles() {
    const style = document.createElement('style');
    style.textContent = `
        .print-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: var(--spacing-sm) var(--spacing-md);
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
            display: inline-flex;
            align-items: center;
            gap: var(--spacing-sm);
        }
        
        .print-btn:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--shadow-hover);
        }
        
        .print-btn:active {
            transform: translateY(0);
            box-shadow: var(--shadow);
        }
        
        .print-btn i {
            font-size: 16px;
        }
    `;
    
    document.head.appendChild(style);
}

/**
    * Exporte les données vers un fichier Excel
    * @param {string} printContent - Type de contenu à exporter ('current', 'all', 'classement')
    * @param {string} dateFrom - Date de début pour le filtre (format YYYY-MM-DD)
    * @param {string} dateTo - Date de fin pour le filtre (format YYYY-MM-DD)
    * @param {string} timeFrom - Heure de début pour le filtre (format HH:MM)
    * @param {string} timeTo - Heure de fin pour le filtre (format HH:MM)
    * @param {string} phaseFilter - ID de la phase à filtrer ou 'all'
    * @param {boolean} showClassement - Indique si les classements doivent être inclus
    */
function exportToExcel(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter = 'all', showClassement = false) {
    // Vérifier si SheetJS est chargé, sinon le charger dynamiquement
    if (typeof XLSX === 'undefined') {
        const xlsxScript = document.createElement('script');
        xlsxScript.src = 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js';
        xlsxScript.onload = () => performExcelExport(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement);
        xlsxScript.onerror = () => {
            Swal.fire({
                icon: 'error',
                title: 'Erreur de chargement',
                text: 'Impossible de charger la bibliothèque Excel. Vérifiez votre connexion internet.',
                confirmButtonText: 'OK'
            });
        };
        document.head.appendChild(xlsxScript);
    } else {
        performExcelExport(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement);
    }
}

/**
    * Fonction utilitaire pour vérifier si une date/heure correspond aux critères de filtrage
    * @param {string} dateTimeText - Texte contenant date et heure (format: DD/MM/YYYY HH:MM)
    * @param {string} dateFrom - Date de début (YYYY-MM-DD)
    * @param {string} dateTo - Date de fin (YYYY-MM-DD)
    * @param {string} timeFrom - Heure de début (HH:MM)
    * @param {string} timeTo - Heure de fin (HH:MM)
    * @returns {boolean} - true si la date correspond aux critères
    */
function isDateTimeInRange(dateTimeText, dateFrom, dateTo, timeFrom, timeTo) {
    if (!dateFrom || !dateTo || !timeFrom || !timeTo || !dateTimeText || dateTimeText === 'N/A') {
        return true; // Pas de filtre ou données invalides -> inclure
    }

    try {
        const parts = dateTimeText.trim().split(' ');
        if (parts.length < 2) return true;

        const datePart = parts[0]; // DD/MM/YYYY
        const timePart = parts[1]; // HH:MM:SS ou HH:MM

        const [day, month, year] = datePart.split('/');
        if (!day || !month || !year) return true;

        const formattedDate = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
        const formattedTime = timePart.substring(0, 5); // Garder seulement HH:MM

        const rowDateTime = new Date(`${formattedDate}T${formattedTime}:00`);
        const fromDateTime = new Date(`${dateFrom}T${timeFrom}:00`);
        const toDateTime = new Date(`${dateTo}T${timeTo}:00`);

        return rowDateTime >= fromDateTime && rowDateTime <= toDateTime;
    } catch (error) {
        console.warn('Erreur lors du parsing de date:', dateTimeText, error);
        return true; // En cas d'erreur, inclure la ligne
    }
}

/**
 * Fonction améliorée pour extraire les données d'un tableau HTML vers Excel
 * @param {string} tableSelector - Sélecteur CSS du tableau
 * @param {Array} matchesArray - Tableau des éléments TR à traiter
 * @param {string} dateFrom - Date de début pour filtrage
 * @param {string} dateTo - Date de fin pour filtrage
 * @param {string} timeFrom - Heure de début pour filtrage
 * @param {string} timeTo - Heure de fin pour filtrage
 * @returns {Array|null} - Données formatées pour Excel ou null si aucune donnée
 */
function extractTableDataForExcel(tableSelector, matchesArray, dateFrom, dateTo, timeFrom, timeTo) {
    const table = document.querySelector(tableSelector);
    if (!table) {
        console.warn(`Table ${tableSelector} non trouvée`);
        return null;
    }

    if (!matchesArray || matchesArray.length === 0) {
        console.warn(`Aucune donnée fournie pour ${tableSelector}`);
        return null;
    }

    // Extraction des en-têtes en excluant les colonnes d'actions
    const headerRow = table.querySelector('thead tr');
    if (!headerRow) {
        console.warn(`En-têtes non trouvés pour ${tableSelector}`);
        return null;
    }

    const headers = [];
    const validColumnIndexes = [];
    const headerCells = headerRow.querySelectorAll('th');
    
    headerCells.forEach((th, index) => {
        const headerText = th.textContent.trim();
        // Exclure les colonnes qui contiennent des boutons, des actions ou sont vides
        if (headerText && 
            !headerText.toLowerCase().includes('action') && 
            !headerText.toLowerCase().includes('modifier') &&
            !headerText.toLowerCase().includes('supprimer') &&
            !th.querySelector('button') &&
            headerText !== '') {
            headers.push(headerText);
            validColumnIndexes.push(index);
        }
    });

    if (headers.length === 0) {
        console.warn(`Aucun en-tête valide trouvé pour ${tableSelector}`);
        return null;
    }

    // Filtrage et extraction des données des lignes
    const rows = [];
    let filteredCount = 0;
    let totalCount = 0;

    matchesArray.forEach((row, index) => {
        totalCount++;
        
        if (!row || !row.querySelectorAll) {
            console.warn(`Ligne ${index} invalide dans ${tableSelector}`);
            return;
        }

        // Filtrage par période si spécifié
        if (dateFrom && dateTo && timeFrom && timeTo) {
            const dateCells = row.querySelectorAll('td');
            let dateTimeText = null;

            // Chercher la cellule contenant la date (généralement la dernière colonne ou colonne spécifique)
            for (let i = dateCells.length - 1; i >= 0; i--) {
                const cellText = dateCells[i].textContent.trim();
                if (cellText.match(/\d{1,2}\/\d{1,2}\/\d{4}/)) {
                    dateTimeText = cellText;
                    break;
                }
            }

            if (!isDateTimeInRange(dateTimeText, dateFrom, dateTo, timeFrom, timeTo)) {
                filteredCount++;
                return; // Exclure cette ligne
            }
        }

        // Extraction des données de la ligne
        const cells = row.querySelectorAll('td');
        const rowData = [];
        
        validColumnIndexes.forEach(columnIndex => {
            if (cells[columnIndex]) {
                const cell = cells[columnIndex];
                
                // Gestion des champs input (scores)
                const input = cell.querySelector('input[type="number"]');
                if (input) {
                    rowData.push(input.value || '0');
                    return;
                }

                // Gestion des sélects
                const select = cell.querySelector('select');
                if (select) {
                    const selectedOption = select.options[select.selectedIndex];
                    rowData.push(selectedOption ? selectedOption.textContent.trim() : '');
                    return;
                }

                // Exclure les cellules avec des boutons
                if (cell.querySelector('button')) {
                    rowData.push('');
                    return;
                }

                // Texte normal de la cellule
                let cellText = cell.textContent.trim();
                // Nettoyage du texte (suppression des caractères de contrôle)
                cellText = cellText.replace(/[\r\n\t]/g, ' ').replace(/\s+/g, ' ').trim();
                rowData.push(cellText);
            } else {
                rowData.push('');
            }
        });

        // Ajouter la ligne seulement si elle contient des données significatives
        if (rowData.some(cell => cell !== '' && cell !== '0' && cell !== 'N/A')) {
            rows.push(rowData);
        }
    });

    console.log(`Extraction ${tableSelector}: ${totalCount} lignes total, ${filteredCount} filtrées, ${rows.length} exportées`);
    return rows.length > 0 ? [headers, ...rows] : null;
}

/**
 * Fonction pour créer et traiter les matchs non finalisés
 * @param {Array} matchesArray - Tableau des matchs non finalisés
 * @param {string} dateFrom - Date de début pour filtrage
 * @param {string} dateTo - Date de fin pour filtrage
 * @param {string} timeFrom - Heure de début pour filtrage
 * @param {string} timeTo - Heure de fin pour filtrage
 * @returns {Array|null} - Données formatées pour Excel
 */
function extractNonFinalisedMatchesForExcel(matchesArray, dateFrom, dateTo, timeFrom, timeTo) {
    if (!matchesArray || matchesArray.length === 0) {
        console.warn('Aucun match non finalisé fourni');
        return null;
    }

    // Créer un tableau temporaire pour générer le HTML
    const tempContainer = document.createElement('div');
    tempContainer.innerHTML = createMatchsNonFinalisesTable(matchesArray);
    const table = tempContainer.querySelector('table');
    
    if (!table) {
        console.warn('Impossible de créer le tableau des matchs non finalisés');
        return null;
    }

    // Extraction des en-têtes
    const headerRow = table.querySelector('thead tr');
    if (!headerRow) {
        console.warn('En-têtes non trouvés pour les matchs non finalisés');
        return null;
    }

    const headers = [];
    const validColumnIndexes = [];
    
    headerRow.querySelectorAll('th').forEach((th, index) => {
        const headerText = th.textContent.trim();
        if (headerText && 
            !headerText.toLowerCase().includes('action') &&
            !headerText.toLowerCase().includes('modifier') &&
            !headerText.toLowerCase().includes('supprimer')) {
            headers.push(headerText);
            validColumnIndexes.push(index);
        }
    });

    if (headers.length === 0) {
        console.warn('Aucun en-tête valide pour les matchs non finalisés');
        return null;
    }

    // Extraction des données filtrées
    const rows = [];
    const tableRows = table.querySelectorAll('tbody tr');
    let filteredCount = 0;
    
    tableRows.forEach((row, index) => {
        // Filtrage par période si spécifié
        if (dateFrom && dateTo && timeFrom && timeTo) {
            // Trouver la cellule de date (généralement colonne 8 - index 7)
            const dateCell = row.querySelector('td:nth-child(8)');
            if (dateCell) {
                const dateTimeText = dateCell.textContent.trim();
                if (!isDateTimeInRange(dateTimeText, dateFrom, dateTo, timeFrom, timeTo)) {
                    filteredCount++;
                    return;
                }
            }
        }
        
        const cells = row.querySelectorAll('td');
        const rowData = [];
        
        validColumnIndexes.forEach(columnIndex => {
            if (cells[columnIndex]) {
                let cellText = cells[columnIndex].textContent.trim();
                // Nettoyage du texte
                cellText = cellText.replace(/[\r\n\t]/g, ' ').replace(/\s+/g, ' ').trim();
                rowData.push(cellText);
            } else {
                rowData.push('');
            }
        });
        
        if (rowData.some(cell => cell !== '' && cell !== 'N/A')) {
            rows.push(rowData);
        }
    });
    
    console.log(`Matchs non finalisés: ${tableRows.length} lignes total, ${filteredCount} filtrées, ${rows.length} exportées`);
    return rows.length > 0 ? [headers, ...rows] : null;
}

/**
 * Fonction principale pour l'export Excel
 */
function performExcelExport(printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement) {
    console.log('Début export Excel:', { printContent, dateFrom, dateTo, timeFrom, timeTo, phaseFilter, showClassement });
    
    // Afficher un indicateur de chargement
    Swal.fire({
        title: 'Export en cours...',
        text: 'Préparation des données Excel',
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Créer un nouveau classeur
    const workbook = XLSX.utils.book_new();
    let sheetsAdded = 0;

    try {
        // 1. Export des matchs en cours
        if (printContent === 'current' || printContent === 'all' || printContent === 'finished-active') {
            const actuelsTab = document.querySelector('#actuel');
            const shouldExportActuels = (
                (printContent === 'current' && actuelsTab && actuelsTab.classList.contains('active')) ||
                (printContent === 'all') ||
                (printContent === 'finished-active')
            );

            if (shouldExportActuels) {
                console.log('Tentative export des matchs en cours...');
                
                if (typeof allMatchesActuels !== 'undefined' && allMatchesActuels.length > 0) {
                    const matchesData = extractTableDataForExcel('#matches-table', allMatchesActuels, dateFrom, dateTo, timeFrom, timeTo);
                    
                    if (matchesData && matchesData.length > 1) {
                        const worksheet = XLSX.utils.aoa_to_sheet(matchesData);
                        
                        // Formatage des colonnes
                        const range = XLSX.utils.decode_range(worksheet['!ref']);
                        worksheet['!cols'] = [];
                        for (let col = range.s.c; col <= range.e.c; col++) {
                            worksheet['!cols'][col] = { width: 15 };
                        }
                        
                        XLSX.utils.book_append_sheet(workbook, worksheet, 'Matchs en cours');
                        sheetsAdded++;
                        console.log(`✓ Ajouté: Matchs en cours (${matchesData.length - 1} lignes)`);
                    } else {
                        console.warn('Aucune donnée valide pour les matchs en cours après filtrage');
                    }
                } else {
                    console.warn('Variable allMatchesActuels non définie ou vide');
                }
            }
        }

        // 2. Export des matchs terminés
        if (printContent === 'current' || printContent === 'all' || printContent === 'finished-active') {
            const finishedTab = document.querySelector('#fini');
            const shouldExportTermines = (
                (printContent === 'current' && finishedTab && finishedTab.classList.contains('active')) ||
                (printContent === 'all') ||
                (printContent === 'finished-active')
            );

            if (shouldExportTermines) {
                console.log('Tentative export des matchs terminés...');
                
                if (typeof allMatchesTermines !== 'undefined' && allMatchesTermines.length > 0) {
                    const finishedData = extractTableDataForExcel('#matches-table-termines', allMatchesTermines, dateFrom, dateTo, timeFrom, timeTo);
                    
                    if (finishedData && finishedData.length > 1) {
                        const worksheet = XLSX.utils.aoa_to_sheet(finishedData);
                        
                        // Formatage des colonnes
                        const range = XLSX.utils.decode_range(worksheet['!ref']);
                        worksheet['!cols'] = [];
                        for (let col = range.s.c; col <= range.e.c; col++) {
                            worksheet['!cols'][col] = { width: 15 };
                        }
                        
                        XLSX.utils.book_append_sheet(workbook, worksheet, 'Matchs terminés');
                        sheetsAdded++;
                        console.log(`✓ Ajouté: Matchs terminés (${finishedData.length - 1} lignes)`);
                    } else {
                        console.warn('Aucune donnée valide pour les matchs terminés après filtrage');
                    }
                } else {
                    console.warn('Variable allMatchesTermines non définie ou vide');
                }
            }
        }

        // 3. Export des matchs non finalisés
        if (printContent === 'all' || printContent === 'non-finalises') {
            console.log('Tentative export des matchs non finalisés...');
            
            if (typeof allMatchesNonFinalises !== 'undefined' && allMatchesNonFinalises.length > 0) {
                const nonFinalisedData = extractNonFinalisedMatchesForExcel(allMatchesNonFinalises, dateFrom, dateTo, timeFrom, timeTo);
                
                if (nonFinalisedData && nonFinalisedData.length > 1) {
                    const worksheet = XLSX.utils.aoa_to_sheet(nonFinalisedData);
                    
                    // Formatage des colonnes
                    const range = XLSX.utils.decode_range(worksheet['!ref']);
                    worksheet['!cols'] = [];
                    for (let col = range.s.c; col <= range.e.c; col++) {
                        worksheet['!cols'][col] = { width: 15 };
                    }
                    
                    XLSX.utils.book_append_sheet(workbook, worksheet, 'Matchs non finalisés');
                    sheetsAdded++;
                    console.log(`✓ Ajouté: Matchs non finalisés (${nonFinalisedData.length - 1} lignes)`);
                } else {
                    console.warn('Aucune donnée valide pour les matchs non finalisés après filtrage');
                }
            } else {
                console.warn('Variable allMatchesNonFinalises non définie ou vide');
            }
        }

        // 4. Export des classements (si demandé)
        if (showClassement && (printContent === 'all' || printContent === 'classement')) {
            console.log('Tentative export des classements...');
            const classementTab = document.querySelector('#poule');
            
            if (classementTab) {
                const phaseContainers = classementTab.querySelectorAll('.phase-container');
                
                phaseContainers.forEach((phaseContainer, phaseIndex) => {
                    try {
                        const phaseHeader = phaseContainer.querySelector('.phase-header h2, h2');
                        const phaseName = phaseHeader ? phaseHeader.textContent.trim() : `Phase ${phaseIndex + 1}`;
                        
                        // Vérifier le filtre de phase
                        const shouldIncludePhase = (phaseFilter === 'all') || 
                            (phaseFilter !== 'all' && document.querySelector(`#phases_id option[value="${phaseFilter}"]`) && 
                            document.querySelector(`#phases_id option[value="${phaseFilter}"]`).textContent.trim() === phaseName);
                        
                        if (shouldIncludePhase) {
                            const poules = phaseContainer.querySelectorAll('.poule-container, .poule');
                            
                            poules.forEach((poule, pouleIndex) => {
                                try {
                                    const pouleHeader = poule.querySelector('.poule-header h3, h3');
                                    const pouleName = pouleHeader ? pouleHeader.textContent.trim() : `Poule ${pouleIndex + 1}`;
                                    const table = poule.querySelector('.poule-classement table, table');
                                    
                                    if (table) {
                                        const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
                                        const rows = Array.from(table.querySelectorAll('tbody tr')).map(row => {
                                            return Array.from(row.querySelectorAll('td')).map(td => {
                                                // Gestion des inputs dans les cellules
                                                const input = td.querySelector('input');
                                                if (input) {
                                                    return input.value || '0';
                                                }
                                                return td.textContent.trim();
                                            });
                                        });
                                        
                                        if (rows.length > 0 && headers.length > 0) {
                                            const worksheetData = [headers, ...rows];
                                            const worksheet = XLSX.utils.aoa_to_sheet(worksheetData);
                                            
                                            // Nom de l'onglet sécurisé (limité à 31 caractères pour Excel)
                                            let sheetName = `${phaseName} - ${pouleName}`;
                                            sheetName = sheetName.replace(/[\\\/\?\*\[\]]/g, ''); // Supprimer les caractères interdits
                                            sheetName = sheetName.substring(0, 31);
                                            
                                            XLSX.utils.book_append_sheet(workbook, worksheet, sheetName);
                                            sheetsAdded++;
                                            console.log(`✓ Ajouté: Classement ${sheetName} (${rows.length} lignes)`);
                                        }
                                    }
                                } catch (error) {
                                    console.error(`Erreur lors de l'export de la poule ${pouleIndex}:`, error);
                                }
                            });
                        }
                    } catch (error) {
                        console.error(`Erreur lors de l'export de la phase ${phaseIndex}:`, error);
                    }
                });
            } else {
                console.warn('Onglet classement non trouvé');
            }
        }

        // Vérifier qu'on a au moins une feuille
        if (sheetsAdded === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Aucune donnée à exporter',
                text: 'Aucune donnée ne correspond aux critères sélectionnés. Vérifiez vos filtres et les données disponibles.',
                confirmButtonText: 'OK'
            });
            return;
        }

        // Générer le nom du fichier
        const tournamentName = document.querySelector('.nom-tournoi') ? 
            document.querySelector('.nom-tournoi').textContent.replace(/[^a-zA-Z0-9\-_]/g, '_') : 
            'tournoi';
        const today = new Date();
        const dateString = today.toISOString().split('T')[0];
        const timeString = today.toTimeString().split(' ')[0].replace(/:/g, '-');
        const filename = `${tournamentName}_export_${dateString}_${timeString}.xlsx`;

        // Télécharger le fichier
        XLSX.writeFile(workbook, filename);

        // Notification de succès
        Swal.fire({
            icon: 'success',
            title: 'Export réussi !',
            html: `
                <p>Le fichier <strong>${filename}</strong> a été téléchargé avec succès.</p>
                <p><small>${sheetsAdded} feuille(s) exportée(s)</small></p>
            `,
            timer: 4000,
            timerProgressBar: true,
            confirmButtonText: 'OK'
        });

        console.log(`Export terminé avec succès: ${sheetsAdded} feuilles exportées`);

    } catch (error) {
        console.error('Erreur lors de l\'export Excel:', error);
        Swal.fire({
            icon: 'error',
            title: 'Erreur d\'export',
            text: `Une erreur est survenue lors de l'export Excel: ${error.message}`,
            confirmButtonText: 'OK'
        });
    }
}

/**
    * Fonction utilitaire pour déboguer les données avant export
    */
function debugExportData() {
    console.log('=== DEBUG EXPORT EXCEL ===');
    
    // Vérifier les variables globales
    console.log('allMatchesActuels:', typeof allMatchesActuels !== 'undefined' ? `${allMatchesActuels.length} éléments` : 'undefined');
    console.log('allMatchesTermines:', typeof allMatchesTermines !== 'undefined' ? `${allMatchesTermines.length} éléments` : 'undefined');
    console.log('allMatchesNonFinalises:', typeof allMatchesNonFinalises !== 'undefined' ? `${allMatchesNonFinalises.length} éléments` : 'undefined');
    
    // Vérifier les tableaux DOM
    const tableActuel = document.querySelector('#matches-table');
    const tableTermine = document.querySelector('#matches-table-termines');
    const classementTab = document.querySelector('#poule');
    
    console.log('Table matchs actuels:', tableActuel ? 'trouvée' : 'NON TROUVÉE');
    console.log('Table matchs terminés:', tableTermine ? 'trouvée' : 'NON TROUVÉE');
    console.log('Onglet classements:', classementTab ? 'trouvé' : 'NON TROUVÉ');
    
    if (tableActuel) {
        const rows = tableActuel.querySelectorAll('tbody tr');
        const headers = tableActuel.querySelectorAll('thead th');
        console.log(`  - En-têtes: ${headers.length}`);
        console.log(`  - Lignes: ${rows.length}`);
    }
    
    if (tableTermine) {
        const rows = tableTermine.querySelectorAll('tbody tr');
        const headers = tableTermine.querySelectorAll('thead th');
        console.log(`  - En-têtes: ${headers.length}`);
        console.log(`  - Lignes: ${rows.length}`);
    }
    
    if (classementTab) {
        const phaseContainers = classementTab.querySelectorAll('.phase-container');
        console.log(`  - Phases: ${phaseContainers.length}`);
        phaseContainers.forEach((phase, index) => {
            const poules = phase.querySelectorAll('.poule-container, .poule');
            console.log(`    Phase ${index + 1}: ${poules.length} poules`);
        });
    }
    
    // Vérifier les onglets actifs
    const actuelsTab = document.querySelector('#actuel');
    const finisTab = document.querySelector('#fini');
    console.log('Onglet actuels actif:', actuelsTab && actuelsTab.classList.contains('active'));
    console.log('Onglet terminés actif:', finisTab && finisTab.classList.contains('active'));
    
    console.log('=== FIN DEBUG ===');
}

/**
 * Fonction de test pour l'export Excel
 * @param {string} testType - Type de test ('current', 'all', 'classement')
 */
function testExcelExport(testType = 'all') {
    console.log(`Test export Excel: ${testType}`);
    debugExportData();
    
    // Paramètres de test
    const dateFrom = '2024-01-01';
    const dateTo = '2024-12-31';
    const timeFrom = '00:00';
    const timeTo = '23:59';
    
    exportToExcel(testType, dateFrom, dateTo, timeFrom, timeTo, 'all', true);
}


