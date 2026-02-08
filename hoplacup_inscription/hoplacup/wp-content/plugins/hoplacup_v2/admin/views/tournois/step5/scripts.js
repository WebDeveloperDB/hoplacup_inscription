const pouleOriginalHTML = document.querySelector('#poule').innerHTML;

// 2) Fonction principale d'init : reset + build
function initTimeline() {
const mainContent = document.querySelector('#poule');

// Réinitialise le contenu de #poule
mainContent.innerHTML = pouleOriginalHTML;

// Puis on rebâtit la timeline et ses events
setupTimelineLayout();
initializeTimelineEvents();
setupScrollDetection();
syncHeight();
}

// 3) syncHeight, inchangée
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
});

function setupTimelineLayout() {
    const mainContent = document.querySelector('#poule');
    const tournamentContainer = document.createElement('div');
    tournamentContainer.className = 'tournament-container';
    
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

function initTabs() {
const tabs     = document.querySelectorAll('.nav-tab-wrapper .nav-tab');
const contents = document.querySelectorAll('.tab-content .tab');
const hash     = window.location.hash;

function activateTab(hashOrId) {
    // Désactivation onglets + contenus
    tabs.forEach(tab => tab.classList.remove('nav-tab-active'));
    contents.forEach(c => c.classList.remove('active'));

    // Activation
    const tabToAct     = document.querySelector(`.nav-tab-wrapper a[href="${hashOrId}"]`);
    const contentToShow = document.querySelector(hashOrId);
    if (tabToAct && contentToShow) {
    tabToAct.classList.add('nav-tab-active');
    contentToShow.classList.add('active');

    // Si on est sur #poule, on (re)initialise la timeline
    if (hashOrId === '#poule') {
        initTimeline();
    }
    }
}

// Activation hash initial
if (hash) activateTab(hash);

// Clic onglet
tabs.forEach(tab => {
    tab.addEventListener('click', function(e) {
    e.preventDefault();
    const targetHash = this.getAttribute('href');
    history.replaceState(null, '', targetHash);
    activateTab(targetHash);
    });
});
}

// 5) Au DOM ready, on initialise la nav (et la timeline si hash déjà #poule)
document.addEventListener('DOMContentLoaded', function () {
initTabs();
});


// Script pour gérer le bouton "Validé"
jQuery(document).ready(function ($) {
    $('button.all-matches-played-btn').on('click', function () {
        var pouleId = $(this).data('poule-id');

        // envoyer une requête AJAX pour mettre à jour la base de données
        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'update_isValid',
                poule_id: pouleId
            },
            success: function (response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: 'La poule a été validée avec succès',
                    }).then(() => {
                        window.location.reload();
                    });
                    // 
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: 'Une erreur s\'est produite lors de la validation de la poule',
                    });
                }
            },
            error: function () {
                alert('Error en connexion');
            }
        });
    });
});

jQuery(document).ready(function ($) {
    $('button.all-matches-played-btn-unvalidated').on('click', function () {
        var pouleId = $(this).data('poule-unvalid-id');

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: {
                action: 'update_UnValid',
                poule_id: pouleId
            },
            success: function (response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Succès',
                        text: 'La poule a été dé-validée avec succès',
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: response.data || 'Une erreur s\'est produite lors de la dé-validation de la poule.',
                    });
                }
            },
            error: function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur de connexion',
                    text: 'Impossible de contacter le serveur. Veuillez réessayer.',
                });
            }
        });
    });
});

jQuery(document).ready(function ($) {

    // Gestion de la soumission du formulaire d'ajout de points
    $(document).on('submit', '.ajouter-points-form', function (e) {
        e.preventDefault();
        const form = $(this);
        const equipe_id = form.find('input[name="equipe_id"]').val();
        const points_ajouter = form.find('input[name="points_ajouter"]').val();
        const fairplay_id = form.find('input[name="fairplay_id"]').val();

        form.find('button[type="submit"]').prop('disabled', true);

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_ajouter_points_fairplay',
                equipe_id: equipe_id,
                points_ajouter: points_ajouter,
                fairplay_id: fairplay_id
            },
            success: function (response) {
                form.find('button[type="submit"]').prop('disabled', false);
                if (response.success) {
                    // Recharge le classement sur le critère actif
                    chargerClassement($('#classement-filtre').val() || 'points_totaux');
                } else {
                    alert('Erreur lors de l\'ajout des points.');
                }
            },
            error: function () {
                form.find('button[type="submit"]').prop('disabled', false);
                alert('Une erreur s\'est produite.');
            }
        });
    });

    // Changement de critère de tri
    $('#classement-filtre').on('change', function () {
        chargerClassement($(this).val());
    });

    // Chargement initial
    chargerClassement($('#classement-filtre').val() || 'points_totaux');
});



jQuery(function($){

// currentMode vaut 'cup' ou 'general'
let currentMode   = '<?php echo esc_js($mode); ?>';

// Charge et affiche le classement
function charger(){
    $('#classement-container').addClass('loading').empty();
    $.post( ajaxurl, {
        action: 'ajax_get_classement_tournoi',
        tournoi_id: tournoiId,
        display_mode: currentMode
    })
    .done(res => res.success && render(res.data))
    .always(() => $('#classement-container').removeClass('loading') );
}

// Quand on change le toggle
$('#toggleDisplayMode').on('change', function(){
    // Nouveau mode en base = 'general' si checked, sinon 'cup'
    const newMode = this.checked ? 'general' : 'cup';

    // Persiste en base
    $.post( ajaxurl, {
        action: 'ajax_change_mode_classement_tournoi',
        tournoi_id: tournoiId,
        display_mode: newMode
    })
    .done(resp => {
        if (resp.success) {
            // Met à jour JS et label
            currentMode = newMode;
            $('#mode-label').text( currentMode === 'general' ? 'Mode général' : 'Mode cup' );
            // Recharge l'affichage
            charger();
        } else {
            console.error('Échec mise à jour mode :', resp.data);
        }
    })
    .fail(() => console.error('Erreur AJAX lors de la mise à jour du mode'));
});

// Vérifie si une position générale est en attente
function estPositionEnAttente(positionGen, poules_en_attente) {
    if (!poules_en_attente || !poules_en_attente.length) return false;
    return poules_en_attente.some(plage => {
        const [debut, fin] = plage.split('-').map(Number);
        return positionGen >= debut && positionGen <= fin;
    });
}


// Ligne "En attente du match de classement" améliorée
function buildAttenteRow(position) {
    return `
        <tr class="equipe-row equipe-attente">
            <td class="text-center position-cell">
                <div class="position-indicator pending">${position}</div>
            </td>
            <td class="team-cell" colspan="5">
                <div class="container_info attente-match">
                    <div class="pending-icon"></div>
                    <span class="team-name">En attente du match de classement</span>
                </div>
            </td>
        </tr>`;
}

// Format des derniers résultats
function formatDerniersResultats(resultats) {
    if (!resultats || !resultats.length) return '';
    return resultats.slice(-5).map(r => {
        const cls = r === 'V' ? 'victoire' : r === 'D' ? 'defaite' : 'nul';
        return `<span class="resultat ${cls}">${r}</span>`;
    }).join('');
}

// Extraire les positions en attente pour chaque cup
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

// Formater les positions en attente de manière plus lisible
function formaterPositionsAttente(positions) {
    if (!positions.length) return '';
    
    // Trier les positions
    positions.sort((a, b) => a - b);
    
    // Regrouper les positions consécutives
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
    
    // Formater chaque groupe
    return groupes.map(groupe => {
        if (groupe.length === 1) return groupe[0];
        return `${groupe[0]}-${groupe[groupe.length-1]}`;
    }).join(', ');
}

// Remplacer la fonction render existante par celle-ci
function render(data){
    const isCup = data.display_mode === 'cup';
    const poules_en_attente = data.poules_en_attente || [];
    const general = data.classement_final || [];
    
    // Met à jour le label en ajoutant (provisoire) si le tournoi n'est pas finalisé
    let titleSuffix = isCup ? 'Mode Cup' : 'Mode Général';
    if (!data.tournoi_finalise) titleSuffix += ' (provisoire)';
    
    // Mise à jour du titre (vérification de l'existence de l'élément)
    if ($('.classement-title').length) {
        $('.classement-title').text(`Classement ${data.tournoi_finalise?'Final':'Provisoire'} du Tournoi – ${titleSuffix}`);
    }
    
    // Vérifier si le tournoi est finalisé ou si des classements partiels sont disponibles
    if (!data.tournoi_finalise && !data.classement_partiel) {
        // Message tournoi non finalisé
        let html = `
        <div class="classement-non-finalise">
            <div class="message-attente">
                <h3>Les matchs de classement n'ont pas encore débuté</h3>
                <p>Veuillez patienter jusqu'au début des matchs de classement.</p>
            </div>
        </div>`;
        $('#classement-container').html(html);
        return;
    }

// header commun
let html = ``;

if(isCup){
    // 3 colonnes cup - vérifier l'existence des tableaux avant de les utiliser
    html += `<div class="classement-general-container three-columns">`;
    
    // Hopla Cup
    html += buildCupCol(
        data.classement_hopla_table || [], 
        'Hopla Cup', 
        'hoplacup', 
        '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png', 
        poules_en_attente, 
        general
    );
    
    // Castor Cup
    html += buildCupCol(
        data.classement_castor_table || [], 
        'Castor Cup', 
        'castorcup', 
        '/wp-content/plugins/hoplacup/images/mascotte-castor-nobg.png', 
        poules_en_attente, 
        general
    );
    
    // Hamster Cup
    html += buildCupCol(
        data.classement_hamster_table || [], 
        'Hamster Cup', 
        'hamstercup', 
        '/wp-content/plugins/hoplacup/images/mascotte-hamster-nobg.png', 
        poules_en_attente, 
        general
    );
    
    html += `</div>
        <div class="classement-footer">
            <div class="stats-legend">
                <div class="legend-item"><span class="legend-bullet victoire">V</span> Victoires</div>
                <div class="legend-item"><span class="legend-bullet defaite">D</span> Défaites</div>
                <div class="legend-item"><span class="legend-bullet nul">N</span> Nuls</div>
                <div class="legend-item"><span class="legend-bullet">BM</span> Buts marqués</div>
                <div class="legend-item"><span class="legend-bullet">BE</span> Buts encaissés</div>
            </div>
        </div>`;
} else {
    // Classement général détaillé
    html += buildGeneralTable(general, poules_en_attente);
    
    html += `
        <div class="classement-footer">
            <div class="stats-legend">
                <div class="legend-item"><span class="legend-bullet victoire">V</span> Victoires</div>
                <div class="legend-item"><span class="legend-bullet defaite">D</span> Défaites</div>
                <div class="legend-item"><span class="legend-bullet nul">N</span> Nuls</div>
                <div class="legend-item"><span class="legend-bullet">BM</span> Buts marqués</div>
                <div class="legend-item"><span class="legend-bullet">BE</span> Buts encaissés</div>
            </div>
        </div>`;
}

$('#classement-container').html(html);

// Ajout de logs de debugging pour analyser les données
console.log('Debug - Données reçues:', {
    mode: data.display_mode,
    finalise: data.tournoi_finalise,
    partiel: data.classement_partiel,
    totalEquipes: general.length,
    hopla: data.classement_hopla_table ? data.classement_hopla_table.length : 0,
    castor: data.classement_castor_table ? data.classement_castor_table.length : 0,
    hamster: data.classement_hamster_table ? data.classement_hamster_table.length : 0
});
}

// Modifier la fonction buildCupCol pour gérer les équipes correctement
function buildCupCol(table, title, cssClass, logo, poules_en_attente, generalTable){
    if (!table || table.length === 0) {
        return `
        <div class="column">
            <table class="classement-general-table">
            <thead>
                <tr>
                <th width="10%">Pos.</th><th width="40%">Équipe</th>
                <th width="15%">Club</th><th width="15%">Division</th>
                <th width="10%">Matchs joués</th><th width="20%">Performance</th>
                </tr>
            </thead>
            <tbody>
                <tr class="classement-header">
                <td colspan="6">
                    <div class="tier-header">
                    <img src="${logo}" alt="Mascotte ${title.toLowerCase()}" class="club-logo">
                    <span class="tier-icon ${cssClass}"></span> ${title}
                    </div>
                </td>
                </tr>
                <tr><td colspan="6" class="no-data">Pas de données disponibles</td></tr>
            </tbody>
            </table>
        </div>`;
    }

    // Positions en attente pour cette cup
    const positionsEnAttente = extrairePositionsAttenteCup(table, generalTable, poules_en_attente);
    
    // Notification des positions en attente pour cette cup spécifique
    let banniereAttente = '';
    if (positionsEnAttente.length) {
        const positionsFormattees = formaterPositionsAttente(positionsEnAttente);
        banniereAttente = `
            <div class="pending-matches-banner">
                <div class="pending-icon-small"></div>
                <p>Matches en attente: positions ${positionsFormattees}</p>
            </div>`;
    }

    let s = `
    <div class="column">
        <table class="classement-general-table">
        <thead>
            <tr>
            <th width="10%">Pos.</th><th width="40%">Équipe</th>
            <th width="15%">Club</th><th width="15%">Division</th>
            <th width="10%">Matchs joués</th><th width="20%">Performance</th>
            </tr>
        </thead>
        <tbody>
            <tr class="classement-header">
            <td colspan="6">
                <div class="tier-header">
                <img src="${logo}" alt="Mascotte ${title.toLowerCase()}" class="club-logo">
                <span class="tier-icon ${cssClass}"></span> ${title}
                </div>
            </td>
            </tr>`;

    // Ajouter la bannière d'attente s'il y en a
    if (banniereAttente) {
        s += `<tr><td colspan="6">${banniereAttente}</td></tr>`;
    }

    // Tri des équipes par position pour s'assurer qu'elles sont dans le bon ordre
    const sortedTable = [...table].sort((a, b) => (a.position || 999) - (b.position || 999));

    sortedTable.forEach((eq, i) => {
        const cupPos = eq.position_cup;
        const gen = generalTable.find(e => e.id === eq.id);
        const posGen = gen ? gen.position : null;

        if (posGen !== null && estPositionEnAttente(posGen, poules_en_attente)) {
            s += buildAttenteRow(cupPos);
        } else {
            const posClass = cupPos === 1 ? 'gold' : cupPos === 2 ? 'silver' : cupPos === 3 ? 'bronze' : 'standard';
            const resultatsHtml = formatDerniersResultats(eq.resultats || gen?.resultats || []);
            
            // Vérification des valeurs nulles/undefined et fourniture de valeurs par défaut
            const clubNom = eq.club_nom || (gen ? gen.club_nom : '') || '';
            const division = eq.division || (gen ? gen.division : '') || '';
            const matchsJoues = parseInt(eq.matchs_joues || (gen ? gen.matchs_joues : 0) || 0, 10);
            const butsMarques = eq.buts_marques || (gen ? gen.buts_marques : 0) || 0;
            const butsEncaisses = eq.buts_encaisses || (gen ? gen.buts_encaisses : 0) || 0;
            
            s+=`
            <tr class="equipe-row ${cssClass}-row">
            <td class="text-center position-cell">
                <div class="position-indicator ${posClass}">${cupPos}</div>
            </td>
            <td class="team-cell">
                <div class="container_info">
                <img src="${eq.club_logo || logo}" alt="Logo équipe" class="club-logo">
                <div class="team-info">
                    <span class="team-name">${eq.nom || ''}</span>
                ${ eq.position_general
                    ? `<span class="team-cup">Classement général #${eq.position_general}</span>`
                    : ''
                    }
                </div>
                </div>
            </td>
            <td class="club-cell">${clubNom}</td>
            <td class="division-cell">${division}</td>
            <td class="form-cell">${matchsJoues}</td>
            <td class="stats-cell">
                <div class="stats-container">
                <div class="resultats-inline">
                    ${resultatsHtml}
                </div>
                <div class="stats-details">
                    <span class="buts-marques">BM: ${butsMarques}</span>
                    <span class="buts-encaisses">BE: ${butsEncaisses}</span>
                </div>
                </div>
            </td>
            </tr>`;
        }
    });
    s+=`
        </tbody>
        </table>
    </div>`;
    return s;
}

// Corriger la fonction buildGeneralTable pour traiter correctement toutes les équipes
function buildGeneralTable(generalTable, poules_en_attente) {
    if (!generalTable || !generalTable.length) {
        return '<div class="no-data-message"><p>Aucune donnée de classement disponible pour le moment.</p></div>';
    }
    
    // Déterminer le nombre total de positions à afficher
    let maxPosition = 0;
    generalTable.forEach(e => {
        if (e.position && e.position > maxPosition) {
            maxPosition = e.position;
        }
    });
    
    // S'assurer qu'on a au moins autant de positions que d'équipes
    const totalPos = Math.max(maxPosition, generalTable.length);
    
    let s = `
        <table class="classement-general-table" id="general-table">
            <thead>
                <tr>
                    <th width="5%">Pos.</th>
                    <th width="30%">Équipe</th>
                    <th width="15%">Club</th>
                    <th width="10%">Division</th>
                    <th width="10%">Matchs joués</th>
                    <th width="30%">Performance</th>
                </tr>
            </thead>
            <tbody>`;
    
    // Tri du tableau par position pour s'assurer qu'elles sont dans le bon ordre
    const sortedTable = [...generalTable].sort((a, b) => (a.position || 999) - (b.position || 999));
    
    // Création d'un index des équipes par position pour un accès rapide
    const equipesByPosition = {};
    sortedTable.forEach(e => {
        if (e.position) {
            equipesByPosition[e.position] = e;
        }
    });
    
    // Ajout des équipes sans position à la fin
    let withoutPositionCount = 0;
    const equipesWithoutPosition = sortedTable.filter(e => !e.position);
    
    for (let pos = 1; pos <= totalPos; pos++) {
        if (estPositionEnAttente(pos, poules_en_attente)) {
            s += buildAttenteRow(pos);
        } else {
            const e = equipesByPosition[pos];
            if (e) {
                const posClass = pos === 1 ? "gold" : pos === 2 ? "silver" : pos === 3 ? "bronze" : "standard";
                const resultatsHtml = formatDerniersResultats(e.resultats);
                s += `
                    <tr class="equipe-row">
                        <td class="text-center position-cell">
                            <div class="position-indicator ${posClass}">${pos}</div>
                        </td>
                        <td class="team-cell">
                            <div class="container_info">
                                <img src="${e.club_logo || '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png'}"
                                    alt="Logo équipe" class="club-logo">
                                <span class="team-name">${e.nom || ''}</span>
                            </div>
                        </td>
                        <td class="club-cell">${e.club_nom || ''}</td>
                        <td class="division-cell">${e.division || ''}</td>
                        <td class="form-cell">${e.matchs_joues || 0}</td>
                        <td class="stats-cell">
                            <div class="stats-container">
                                <div class="resultats-inline">${resultatsHtml}</div>
                                <div class="stats-details">
                                    <span class="buts-marques">BM: ${e.buts_marques || 0}</span>
                                    <span class="buts-encaisses">BE: ${e.buts_encaisses || 0}</span>
                                </div>
                            </div>
                        </td>
                    </tr>`;
            } else if (withoutPositionCount < equipesWithoutPosition.length) {
                // Affiche les équipes sans position à la fin
                const e = equipesWithoutPosition[withoutPositionCount++];
                const posClass = "standard";
                const resultatsHtml = formatDerniersResultats(e.resultats);
                s += `
                    <tr class="equipe-row">
                        <td class="text-center position-cell">
                            <div class="position-indicator ${posClass}">${pos}</div>
                        </td>
                        <td class="team-cell">
                            <div class="container_info">
                                <img src="${e.club_logo || '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png'}"
                                    alt="Logo équipe" class="club-logo">
                                <span class="team-name">${e.nom || ''} (non classée)</span>
                            </div>
                        </td>
                        <td class="club-cell">${e.club_nom || ''}</td>
                        <td class="division-cell">${e.division || ''}</td>
                        <td class="form-cell">${e.matchs_joues || 0}</td>
                        <td class="stats-cell">
                            <div class="stats-container">
                                <div class="resultats-inline">${resultatsHtml}</div>
                                <div class="stats-details">
                                    <span class="buts-marques">BM: ${e.buts_marques || 0}</span>
                                    <span class="buts-encaisses">BE: ${e.buts_encaisses || 0}</span>
                                </div>
                            </div>
                        </td>
                    </tr>`;
            }
        }
    }
    s += '</tbody></table>';
    return s;
}

    $('#toggleDisplayMode').on('change',function(){
        currentMode = this.checked ? 'general' : 'cup';
        charger();
    });

    charger();
});


