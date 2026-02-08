

function getInformations(phaseId) {
    window.location = '?page=hoplacup-v2-settings&view=tournois&subview=item&id=<?= $tournoi_id ?>&configstep=2&phaseId=' + phaseId;
}

function getTournoiIdFromURL() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id'); // retourne l'ID du tournoi
}

function confirmAction(event) {
    event.preventDefault();

    const tournoiId = getTournoiIdFromURL(); 

    // Vérifier si les matchs existent déjà
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=check_matches&tournoi_id=${tournoiId}`,
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.data.matchesExist) {
            // si les matchs existent déjà, rediriger vers la page de configuration des matchs sans pop-up
            console.log("Les matchs existent déjà.");
            window.location.href = `?page=hoplacup-v2-settings&view=tournois&subview=item&id=${tournoiId}&configstep=3`;
        } else {
            // si les matchs n'existent pas, afficher une pop-up de confirmation
            Swal.fire({
                title: 'Êtes-vous sûr ?',
                text: "Une fois que vous passez à l'étape 3, les matchs seront générés, vous ne pourrez plus modifier les phases et les poules pour ce tournoi. Cette action est irréversible !",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Oui, continuer !',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.getElementById('myForm');

                    // Créer un champ caché pour indiquer que la génération des matchs est demandée
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'matchesGeneration';
                    input.value = 'true';
                    form.appendChild(input);

                    form.submit(); 
                }
            });
        }
    })
    .catch(error => {
        console.error("Erreur lors de la vérification des matchs :", error);
    });
}

/**
 * Script pour gérer la timeline interactive du tournoi
 */

// Variables globales
let tournamentData = null;
let phasesData = [];
let selectedPhaseId = null;
let colors = ['#4285F4', '#DB4437', '#F4B400', '#0F9D58', '#9C27B0', '#3F51B5', '#009688'];

// Fonction principale d'initialisation
document.addEventListener('DOMContentLoaded', function() {
    // Récupérer l'ID du tournoi depuis l'URL
    const tournoi_id = getUrlParameter('id');
    if (!tournoi_id) {
        showSwalNotification('error', 'ID du tournoi non trouvé dans l\'URL.');
        return;
    }
    
    // Récupérer l'ID de la phase sélectionnée (si présent)
    selectedPhaseId = getUrlParameter('phaseId');
    
    // Charger les données du tournoi
    loadTournamentInfo(tournoi_id)
        .then(() => {
            // Après chargement des données du tournoi, charger les phases
            return loadPhases(tournoi_id);
        })
        .then(() => {
            // S'assurer qu'une phase est sélectionnée
            ensurePhaseSelection();
            
            // Initialiser les filtres de la liste des équipes
            initializeTeamListFilters();
            
            // Initialiser les écouteurs d'événements pour l'ajout de phase
            initAddPhaseEvent(tournoi_id);
        })
        .catch(error => {
            console.error("Erreur lors de l'initialisation:", error);
            showSwalNotification('error', 'Erreur lors du chargement des données.');
        });

    // Initialiser la modal de poule dès le chargement
    initPouleModal();
});

// Nouvelle fonction pour s'assurer qu'une phase est sélectionnée
function ensurePhaseSelection() {
    // Vérifier si selectedPhaseId est valide
    if (selectedPhaseId && phasesData.find(phase => parseInt(phase.ID) === parseInt(selectedPhaseId))) {
        selectPhase(selectedPhaseId);
    } else {
        // Sélectionner la première phase si aucune n'est spécifiée ou si l'ID n'est pas valide
        if (phasesData.length > 0) {
            const firstPhaseId = phasesData[0].ID;
            selectPhase(firstPhaseId);
        }
    }
}

/**
 * Charge les informations du tournoi via AJAX
 * @returns {Promise} Promesse résolue avec les données du tournoi
 */
function loadTournamentInfo(tournoi_id) {
    return new Promise((resolve, reject) => {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_tournoi',
                tournoi_id: tournoi_id
            },
            success: function(response) {
                if (response.success) {
                    tournamentData = response.data;
                    
                    // Mettre à jour les dates du tournoi dans l'interface
                    document.getElementById('Date_debut_tournoi').textContent = formatDate(tournamentData.Date_debut);
                    document.getElementById('Date_fin_tournoi').textContent = formatDate(tournamentData.Date_fin);
                    
                    // Générer les graduations de la timeline
                    generateTimelineGraduations(tournamentData.Date_debut, tournamentData.Date_fin);
                    
                    // Afficher la barre de progression (date actuelle)
                    renderCurrentDateProgress(tournamentData.Date_debut, tournamentData.Date_fin);
                    
                    resolve(tournamentData);
                } else {
                    showSwalNotification('error', 'Erreur lors du chargement des informations du tournoi.');
                    reject('Erreur données tournoi');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                showSwalNotification('error', 'Erreur de connexion.');
                reject(error);
            }
        });
    });
}

/**
 * Charge les phases du tournoi via AJAX
 * @returns {Promise} Promesse résolue avec les données des phases
 */
function loadPhases(tournoi_id) {
    return new Promise((resolve, reject) => {
        jQuery.ajax({ 
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_phases',
                tournoi_id: tournoi_id
            },
            success: function(response) {
                if (response.success) {
                    phasesData = response.data.phases;
                    renderPhases(response.data.phases, selectedPhaseId);
                    resolve(phasesData);
                } else {
                    showSwalNotification('error', response.data || 'Erreur lors du chargement des phases.');
                    reject('Erreur données phases');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX error:', error);
                showSwalNotification('error', 'Erreur de connexion.');
                reject(error);
            }
        });
    });
}


/**
 * Génère les graduations de la timeline
 */
function generateTimelineGraduations(start_date, end_date) {
    const start_ts = new Date(start_date).getTime();
    const end_ts = new Date(end_date).getTime();
    const duration = end_ts - start_ts;
    
    // Calculer un intervalle adapté à la durée du tournoi
    const total_days = duration / (1000 * 60 * 60 * 24);
    let interval_days;
    
    if (total_days <= 1) {
        interval_days = 1/24; // 1 heure
    } else if (total_days <= 7) {
        interval_days = 1; // 1 jour
    } else if (total_days <= 30) {
        interval_days = 7; // 1 semaine
    } else {
        interval_days = Math.ceil(total_days / 10); // Diviser en ~10 segments
    }
    
    const graduations_container = document.querySelector('.timeline-graduations');
    graduations_container.innerHTML = '';
    
    // Créer les graduations
    for (let current_ts = start_ts; current_ts <= end_ts; current_ts += interval_days * 24 * 60 * 60 * 1000) {
        const percentage = ((current_ts - start_ts) / duration) * 100;
        
        const graduation = document.createElement('div');
        graduation.className = 'graduation';
        graduation.style.left = `${percentage}%`;
        
        // Format différent selon la durée du tournoi
        let dateFormat = 'd/m';
        if (total_days <= 1) {
            dateFormat = 'H:i';
        }
        
        graduation.innerHTML = `
            <span class="graduation-label">${formatDateByType(new Date(current_ts), dateFormat)}</span>
            <div class="graduation-tick"></div>
        `;
        
        graduations_container.appendChild(graduation);
    }
}

/**
 * Affiche la date actuelle sur la timeline
 */
function renderCurrentDateProgress(start_date, end_date) {
    const start_ts = new Date(start_date).getTime();
    const end_ts = new Date(end_date).getTime();
    const now_ts = new Date().getTime();
    const duration = end_ts - start_ts;
    
    // Vérifier si la date actuelle est dans la plage du tournoi
    if (now_ts < start_ts || now_ts > end_ts) {
        return; // Ne pas afficher la progression si en dehors des dates du tournoi
    }
    
    const percentage = ((now_ts - start_ts) / duration) * 100;
    
    // Créer ou mettre à jour la barre de progression
    let progressBar = document.querySelector('.timeline-now');
    if (!progressBar) {
        progressBar = document.createElement('div');
        progressBar.className = 'timeline-now';
        document.querySelector('.timeline-container').appendChild(progressBar);
    }
    
    progressBar.style.left = `${percentage}%`;
    progressBar.innerHTML = `
        <div class="now-indicator"></div>
        <span class="now-label">Maintenant</span>
    `;
}

/**
 * Affiche les phases sur la timeline de manière dynamique
 */
function renderPhases(phases, selected_phase_id) {
    const timeline_bar = document.querySelector('.timeline-bar');
    const legend_items = document.querySelector('.legend-items');
    
    // Vider les conteneurs de manière optimisée
    while (timeline_bar.firstChild) {
        timeline_bar.removeChild(timeline_bar.firstChild);
    }
    
    while (legend_items.firstChild) {
        legend_items.removeChild(legend_items.firstChild);
    }
    
    // Si aucune phase, afficher un message
    if (!phases || phases.length === 0) {
        const noPhases = document.createElement('div');
        noPhases.className = 'no-phases';
        noPhases.textContent = 'Aucune phase n\'a été créée pour ce tournoi.';
        timeline_bar.appendChild(noPhases);
        return;
    }
    
    // Créer un fragment pour optimiser les performances DOM
    const timelineFragment = document.createDocumentFragment();
    const legendFragment = document.createDocumentFragment();
    
    // Récupérer les timestamps de début et de fin du tournoi
    const tournament_start_ts = new Date(tournamentData.Date_debut).getTime();
    const tournament_end_ts = new Date(tournamentData.Date_fin).getTime();
    const tournament_duration = tournament_end_ts - tournament_start_ts;
    
    // Convertir l'ID sélectionné en nombre pour les comparaisons
    const selectedPhaseIdNum = selected_phase_id ? parseInt(selected_phase_id) : null;
    
    // Afficher chaque phase sur la timeline
    phases.forEach((phase, index) => {
        const color = colors[index % colors.length];
        const phase_start_ts = new Date(phase.Date_debut).getTime();
        const phase_end_ts = new Date(phase.Date_fin).getTime();
        
        // Calculer la position et largeur
        const start_percentage = ((phase_start_ts - tournament_start_ts) / tournament_duration) * 100;
        const end_percentage = ((phase_end_ts - tournament_start_ts) / tournament_duration) * 100;
        const phase_width = end_percentage - start_percentage;
        
        // Déterminer si la phase est active ou sélectionnée
        const phaseIdNum = parseInt(phase.ID);
        const now = new Date().getTime();
        const is_active = (now >= phase_start_ts && now <= phase_end_ts);
        const is_selected = (selectedPhaseIdNum && phaseIdNum === selectedPhaseIdNum);
        
        // Créer l'élément de phase dans la timeline
        const phaseElement = document.createElement('div');
        phaseElement.className = `timeline-phase${is_active ? ' active' : ''}${is_selected ? ' selected' : ''}`;
        phaseElement.style.left = `${start_percentage}%`;
        phaseElement.style.width = `${phase_width}%`;
        phaseElement.style.backgroundColor = color;
        phaseElement.dataset.id = phase.ID;
        phaseElement.dataset.start = formatDateTime(phase.Date_debut);
        phaseElement.dataset.end = formatDateTime(phase.Date_fin);
        
        phaseElement.innerHTML = `
            <div class="phase-content">
                <div class="phase-name">${phase.Nom}</div>
                <div class="phase-dates">
                    ${formatDateTime(phase.Date_debut)} - ${formatDateTime(phase.Date_fin)}
                </div>
            </div>
        `;
        
        // Utiliser une fonction fléchée pour éviter les problèmes de portée avec l'index
        phaseElement.addEventListener('click', (e) => {
            e.preventDefault();
            selectPhase(phase.ID);
        });
        
        timelineFragment.appendChild(phaseElement);
        
        // Créer l'élément dans la légende
        const legendItemContainer = document.createElement('div');
        legendItemContainer.className = `legend-item-container${is_selected ? ' selected' : ''}`;
        
        const legendItem = document.createElement('div');
        legendItem.className = 'legend-item';
        legendItem.dataset.id = phase.ID;
        legendItem.innerHTML = `
            <span class="legend-color" style="background-color: ${color}"></span>
            <div class="legend-info">
                <span class="legend-name">${phase.Nom}</span>
                <span class="legend-dates">${formatDateShort(phase.Date_debut)} - ${formatDateShort(phase.Date_fin)}</span>
            </div>
        `;
        
        // Ajouter l'événement click
        legendItem.addEventListener('click', (e) => {
            e.preventDefault();
            selectPhase(phase.ID);
        });
        
        legendItemContainer.appendChild(legendItem);
        
        // Ajouter le bouton de suppression sauf pour la première phase
        if (index !== 0) {
            const deleteBtn = document.createElement('button');
            deleteBtn.type = 'button';
            deleteBtn.className = 'action-btn button-delete';
            deleteBtn.title = 'Supprimer la phase';
            deleteBtn.setAttribute('aria-label', 'Supprimer la phase');
            deleteBtn.innerHTML = '<i class="fa-solid fa-trash delete-btn"></i>';
            
            // Utiliser une fonction fléchée pour l'événement delete
            deleteBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                deletePhase(phase.ID, getUrlParameter('id'));
            });
            
            legendItemContainer.appendChild(deleteBtn);
        }
        
        legendFragment.appendChild(legendItemContainer);
        
        // Si c'est la phase sélectionnée, afficher ses détails
        if (is_selected) {
            renderSelectedPhaseDetails(phase, color);
        }
    });
    
    // Insérer tous les éléments d'un coup dans le DOM pour une meilleure performance
    timeline_bar.appendChild(timelineFragment);
    legend_items.appendChild(legendFragment);
}

function showPoulesLoader() {
const container = document.querySelector('.container-phase');
if (!container) return;
// Vider le container et afficher le loader
container.innerHTML = '';
const loader = document.createElement('div');
loader.className = 'loader-poules';
container.appendChild(loader);
}

function hidePoulesLoader() {
const container = document.querySelector('.container-phase');
if (!container) return;
const loader = container.querySelector('.loader-poules');
if (loader) loader.remove();
}

// Sélectionner une phase sans recharger la page
function selectPhase(phaseId) {
    if (!phaseId) return;
    
    selectedPhaseId = phaseId;
    
    // Mettre à jour l'URL sans rechargement
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('phaseId', phaseId);
    window.history.pushState({phaseId: phaseId}, '', currentUrl);

    const selectedPhase = phasesData.find(phase => parseInt(phase.ID) === parseInt(phaseId));
    if (!selectedPhase) {
        console.error("Phase non trouvée:", phaseId);
        return;
    }

    const index = phasesData.findIndex(phase => parseInt(phase.ID) === parseInt(phaseId));
    const color = colors[index % colors.length];

    // Retirer les classes précédentes
    document.querySelectorAll('.timeline-phase.selected, .legend-item-container.selected').forEach(el => {
        el.classList.remove('selected');
    });

    // Ajouter les classes pour les éléments sélectionnés
    document.querySelectorAll(`.timeline-phase[data-id="${phaseId}"]`).forEach(el => {
        el.classList.add('selected');
    });

    document.querySelectorAll(`.legend-item-container .legend-item[data-id="${phaseId}"]`).forEach(el => {
        el.closest('.legend-item-container').classList.add('selected');
    });

    renderSelectedPhaseDetails(selectedPhase, color);
    
    // Charger les données associées à la phase sélectionnée
    loadPoulesForPhase(phaseId);
    loadTeamsForPhase(phaseId);
}

// Charger les poules associées à une phase via AJAX
function loadPoulesForPhase(phaseId) {
    if (!phaseId) return Promise.reject('ID de phase manquant');
    
    const tournoiId = getUrlParameter('id');
    if (!tournoiId) return Promise.reject('ID de tournoi manquant');
    
    return new Promise((resolve, reject) => {
        jQuery.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'get_poules_for_phase_ajax',
                phase_id: phaseId,
                tournoi_id: tournoiId
            },
            success: function(response) {
                if (response.success) {
                    renderPoules(response.data);
                    resolve(response.data);
                } else {
                    showSwalNotification('error', response.data || 'Erreur lors du chargement des poules.');
                    reject('Erreur données poules');
                }
            },
            error: function(xhr, status, error) {
                showSwalNotification('error', 'Erreur de connexion.');
                reject(error);
            }
        });
    });
}

// Afficher les poules dans l'interface
function renderPoules(data) {
    const phaseId       = getUrlParameter('phaseId');
    const container     = document.querySelector('.container-phase');
    const isFirstPhase  = data.isFirstPhase;
    const isPlayoff     = data.phaseType === 'playoff';

    let html = `
        <div class="phase-header">
            <h3>Configuration des poules de la ${ data.phaseName }</h3>
            <div style="display:flex; align-items: center; gap: 10px;">
                <form id="add-poule-form" class="add-poule-form" data-poule-type-phase="${ isPlayoff ? 'playoff' : 'poule' }">
                    <input type="text" name="nomPoule" placeholder="${ isPlayoff ? "Titre du match": "Nom de la poule"}" required />
                    <input type="hidden" name="phaseId" value="${ phaseId }">
                    <button type="submit" class="button button-primary">
                        ${ isPlayoff ? '+ Match' : '+ Poule' }
                    </button>
                </form>
                <form id="add-classement-match-form" style="display:inline;">
                    <input type="hidden" name="phaseId" value="${ phaseId }">
                    <input type="hidden" name="playoff" value="1">
                    <button type="submit" class="button button-primary">+ Matchs de classement</button>
                </form>
            </div>
        </div>
        <div class="poule-container poules-wrapper">
    `;

    if ( data.poules && data.poules.length > 0 ) {
        data.poules.forEach(poule => {
            html += `
                <div class="poule" data-id="${ poule.id_poule }">
                    <div class="container-poule-action">
                        <input type="text" name="nomPoule" 
                            value="${ poule.nom_poule }" 
                            class="NomPoule" readonly>
                        <button class="action-btn edit-poule-button" 
                                data-poule-nom="${ poule.nom_poule }" 
                                data-poule-id="${ poule.id_poule }" 
                                data-poule-type="${ poule.type_poule }" 
                                title="Modifier" aria-label="Modifier">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
            `;

            html += `
                    <button type="button" class="action-btn delete-poule" 
                            title="Supprimer la poule"
                            aria-label="Supprimer la poule" 
                            data-poule-id="${ poule.id_poule }">
                        <i class="fa-solid fa-trash"></i>
                    </button>
            `;

            html += `</div><div class="drop-zone" data-id="${ poule.id_poule }">`;

            if ( isFirstPhase ) {
                if ( poule.equipes && poule.equipes.length > 0 ) {
                    poule.equipes.forEach(equipe => {
                        // Ici on sait que chaque "equipe" est un objet { equipe_id, equipe_nom }
                        const equipeId  = equipe.equipe_id;
                        const equipeNom = equipe.equipe_nom;

                        html += `
                            <div class="equipe" 
                                data-equipe-id="${ equipeId }"
                                data-id-poule-origin="${ poule.id_poule }"
                                data-phase-id="${ phaseId }"
                                data-position-equipe="0">
                                ${ equipeNom }
                            </div>
                        `;
                    });
                } else {
                    html += `<p>Aucune équipe</p>`;
                }
            } else {
                // (partie transferts, inchangée ou à adapter si besoin)
                if ( poule.transferts && poule.transferts.length > 0 ) {
                    poule.transferts.forEach(transfert => {
                        let origineType = '';
                        origineType = transfert.poule_type_origin ? transfert.poule_type_origin.toLowerCase() : '';
                        const isClassementOrMatch = (origineType === 'match' || origineType === 'classement');

                        const classement = isClassementOrMatch
                            // si Match ou Classement → V ou P
                            ? (transfert.classement_origin == 1 ? 'V' : 'P')
                            // sinon → 1er, 2ème…
                            : (transfert.classement_origin == 1
                                ? '1er'
                                : `${transfert.classement_origin}ème`);

                        const equipeId = transfert.equipe_id || '';
                        html += `
                            <div class="equipe" 
                                data-position-equipe="${ transfert.classement_origin }"
                                data-id-poule-destination="${ poule.id_poule }"
                                data-id-poule-origin="${ transfert.id_poule_origin }"
                                data-phase-id="${ phaseId }"
                                data-equipe-id="${ equipeId }">
                                ${ transfert.poule_nom_origin } - ${ classement }
                            </div>
                        `;
                    });
                } else {
                    html += `<p>Glissez une équipe ici</p>`;
                }
            }

            html += `</div></div>`;
        });
    } else {
        html += `<p>Aucune poule n'a été créée pour cette phase.</p>`;
    }

    html += `</div>`; // fin de poules-wrapper
    container.innerHTML = html;

    initPoulesEvents();
    initDragAndDrop();
}


function openEditPouleDialog({ id, name, type }) {
// Extraction du numéro si type "Classement" (ex: "Match (3)")
let numero = '', baseName = name;
const match = name.match(/\(([^)]+)\)$/);
if (match && type === 'Classement') {
    numero = match[1];
    baseName = name.replace(/\s?\([^)]+\)$/, '').trim();
}

// Échappement de baseName et numero pour éviter les injections
const escapeHtml = str => str.replace(/[&<>"']/g, s => (
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[s]
));

const safeName = escapeHtml(baseName);
const safeNumero = escapeHtml(numero);

const title = type === 'Classement'
    ? 'Modifier le nom du match'
    : 'Modifier le nom de la poule';

const html = `
    <style>${editDialogStyles}</style>
    <div class="edit-dialog-container">
    <form class="edit-dialog-form">
        <div class="edit-dialog-field">
        <label class="edit-dialog-label" for="swal-input-name">
            ${(type === 'Classement' || type === 'Match')? 'Nom du match' : 'Nom de la poule'}
        </label>
        <input 
            id="swal-input-name" 
            class="edit-dialog-input" 
            value="${safeName}" 
            placeholder="${type === 'Classement' ? 'Titre du match' : 'Nom de la poule'}"
        >
        </div>

        ${(type === 'Classement' && numero) ? `
        <div class="edit-dialog-field">
            <label class="edit-dialog-label" for="swal-input-num">
            Numéro du match (non modifiable)
            </label>
            <input 
            id="swal-input-num" 
            class="edit-dialog-input" 
            value="${safeNumero}" 
            disabled
            >
        </div>
        ` : ''}
    </form>
    </div>
`;

Swal.fire({
    title: title,
    html: html,
    customClass: {
    popup: 'edit-dialog-popup',
    title: 'edit-dialog-title',
    confirmButton: 'edit-dialog-confirm',
    cancelButton: 'edit-dialog-cancel',
    actions: 'edit-dialog-actions'
    },
    showCancelButton: true,
    confirmButtonText: 'Enregistrer',
    cancelButtonText: 'Annuler',
    buttonsStyling: false,
    focusConfirm: false,
    showClass: {
    popup: 'animate__animated animate__fadeIn animate__faster'
    },
    hideClass: {
    popup: 'animate__animated animate__fadeOut animate__faster'
    },
    didOpen: () => {
    document.getElementById('swal-input-name').focus();
    },
    preConfirm: () => {
    const newName = document.getElementById('swal-input-name').value.trim();
    if (!newName) {
        Swal.showValidationMessage('Le nom ne peut pas être vide');
        return false;
    }
    const newNum = (type === 'Classement' && numero)
        ? document.getElementById('swal-input-num').value.trim()
        : '';
    return { newName, newNum };
    }
}).then(result => {
    if (result.isConfirmed && result.value) {
    const { newName, newNum } = result.value;
    updatePouleName(id, newName, type, newNum);
    }
});
}




function updatePouleName(pouleId, pouleName, pouleType, numPoule) {
jQuery.post(ajaxurl, {
    action:     'modifier_poule_ajax',
    poule_id:   pouleId,
    nom_poule:  pouleName,
    type_poule: pouleType,
    num_poule:  numPoule
}, response => {
    if (response.success) {
    showSwalNotification('success', response.data);
    loadPoulesForPhase(getUrlParameter('phaseId'));
    } else {
    showSwalNotification('error', response.data);
    }
}).fail(() => {
    showSwalNotification('error', 'Erreur de connexion.');
});
}


// Initialisation de la modal de modification de poule
function initPouleModal() {
const container = document.querySelector('.container-phase');
if (!container) return;

container.querySelectorAll('.edit-poule-button').forEach(button => {
    button.addEventListener('click', function () {
    const id = this.dataset.pouleId;
    const nom = this.dataset.pouleNom;
    const type = this.dataset.pouleType;
    openEditPouleDialog(id, nom, type);
    });
});
}

function initPoulesEvents() {
const container = document.querySelector('.container-phase');
if (!container) return;

container.addEventListener('click', function (event) {
    // --- Modifier une poule ---
    const editBtn = event.target.closest('.edit-poule-button');
    if (editBtn) {
    const pouleId = editBtn.dataset.pouleId;
    const pouleName = editBtn.dataset.pouleNom;
    const pouleType = editBtn.dataset.pouleType;
    const isPlayoff = editBtn.dataset.pouleTypePhase === 'playoff';

    openEditPouleDialog({
        id: pouleId,
        name: pouleName,
        type: pouleType,
        isPlayoff: isPlayoff
    });
    return;
    }

    // --- Supprimer une poule ---
    const delBtn = event.target.closest('.delete-poule');
    if (delBtn) {
    event.preventDefault();
    event.stopPropagation();
    deletePoule(delBtn.dataset.pouleId);
    return;
    }
});

// Formulaire "Ajouter une poule"
const addForm = container.querySelector('#add-poule-form');
if (addForm) {
    const isPlayoff = addForm.dataset.pouleTypePhase === 'playoff';
    addForm.addEventListener('submit', function (e) {
    e.preventDefault();
    const phaseId = this.phaseId.value;
    const pouleName = this.nomPoule.value.trim();
    const type = isPlayoff ? 'Match' : null;
    console.log(type);
    if (!pouleName) return;
    addPoule(phaseId, pouleName, type);
    });
}

// Formulaire "Ajouter matchs de classement"
const clForm = container.querySelector('#add-classement-match-form');
if (clForm) {
    clForm.addEventListener('submit', function (e) {
    e.preventDefault();
    const phaseId = this.phaseId.value;
    addClassementMatch(phaseId);
    });
}
}




function addPoule(phaseId, pouleName, type = null) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action:   'add_poule_ajax',
            phaseId:  phaseId,
            nomPoule: pouleName,
            type:     type
        },
        success: function(response) {
            if (response.success) {
                loadPoulesForPhase(phaseId);
                showSwalNotification('success', 'Poule ajoutée avec succès.');
            } else {
                showSwalNotification('error', response.data || 'Erreur lors de l\'ajout.');
            }
        },
        error: function(xhr, status, error) {
            showSwalNotification('error', 'Erreur de connexion.');
        }
    });
}


// Ajouter des matchs de classement
function addClassementMatch(phaseId) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'add_classement_match_ajax',
            phaseId: phaseId,
            playoff: 1
        },
        success: function(response) {
            if (response.success) {
                loadPoulesForPhase(phaseId);
                showSwalNotification('success', 'Matchs de classement ajoutés.');


                const checkbox = document.querySelector(`#playoff-checkbox`);
                if (checkbox && !checkbox.checked) {
                checkbox.checked = true;
                }

                updatePhaseType(phaseId, { checked: true });
            } else {
                showSwalNotification('error', response.data || 'Erreur lors de l\'ajout.');
            }
        },
        error: function(xhr, status, error) {
            showSwalNotification('error', 'Erreur de connexion.');
        }
    });
}

// Supprimer une poule
function deletePoule(pouleId) {
    Swal.fire({
        title: 'Êtes-vous sûr ?',
        text: 'Voulez-vous vraiment supprimer cette poule ?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'delete_poule_ajax',
                    poule_id: pouleId
                },
                success: function(response) {
                    if (response.success) {
                        loadPoulesForPhase(getUrlParameter('phaseId'));
                        showSwalNotification('success', 'Poule supprimée avec succès.');
                    } else {
                        showSwalNotification('error', response.data || 'Erreur lors de la suppression.');
                    }
                },
                error: function(xhr, status, error) {
                    showSwalNotification('error', 'Erreur de connexion.');
                }
            });
        }
    });
}


/**
 * Affiche les détails de la phase sélectionnée
 */
function renderSelectedPhaseDetails(phase, color) {
const selectedPhaseDetails = document.createElement('div');
selectedPhaseDetails.className = 'selected-phase-details';
selectedPhaseDetails.style.borderLeftColor = color;

// Helper pour formater un timestamp en 'YYYY-MM-DDTHH:mm' en heure locale
function toLocalInputValue(ts) {
    const dt = new Date(ts);
    const pad = n => n.toString().padStart(2, '0');
    const year    = dt.getFullYear();
    const month   = pad(dt.getMonth() + 1);
    const day     = pad(dt.getDate());
    const hours   = pad(dt.getHours());
    const minutes = pad(dt.getMinutes());
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Timestamps de début et fin de la phase courante
const phaseStartTs = new Date(phase.Date_debut).getTime();
const phaseEndTs   = new Date(phase.Date_fin.replace(' ', 'T')).getTime();
// Timestamps début et fin du tournoi global
const tournoiStartTs = new Date(tournamentData.Date_debut).getTime();
const tournoiEndTs   = new Date(tournamentData.Date_fin.replace(' ', 'T')).getTime();

// Détection dernière phase
const isLastPhase = phaseEndTs === tournoiEndTs;

// Index et comptage des phases
const idx         = phasesData.findIndex(p => parseInt(p.ID) === parseInt(phase.ID));
const lastIdx     = phasesData.length - 1;
const beforeCount = idx;
const afterCount  = lastIdx - idx;

// Bornes de l'input datetime-local
const minTs = phaseStartTs + 30 * 60 * 1000; // début +30min
const maxTs = tournoiEndTs - afterCount * 30 * 60 * 1000; // fin tournoi -30min*phases restantes

const minDatetime = toLocalInputValue(minTs);
const maxDatetime = toLocalInputValue(maxTs);
const currentEnd  = toLocalInputValue(phaseEndTs);

selectedPhaseDetails.innerHTML = `
    <div class="phase-header">
    <h3 id="phase-name-display">${phase.Nom}</h3>
    <button id="edit-phase-button" class="button button-primary button-phase" aria-label="Modifier la phase">
        <i class="fa-solid fa-pen-to-square"></i> Modifier
    </button>
    <div class="container-checkbox">
        <label class="custom-checkbox">
            <input type="checkbox" id="is_aller_retour-checkbox-${phase.ID}" 
                ${phase.is_aller_retour == 1 ? 'checked' : ''} 
                onchange="updatePhaseAllerRetourMatch(${phase.ID}, this)">
            <span class="checkmark"></span>
            <span class="label-text">Match aller retour</span>
        </label>

        <label class="custom-checkbox" style="margin-left:10px;">
            <input type="checkbox" id="playoff-checkbox" ${phase.Type==='playoff'?'checked':''} onchange="updatePhaseType(${phase.ID}, this)">
            <span class="checkmark"></span>
            <span class="label-text">Playoff</span>
        </label>
    </div>
    </div>

    <div class="phase-info">
    <div class="phase-info-item">
        <i class="fas fa-calendar-day"></i>
        <span>Début : ${formatDateTime(phase.Date_debut)}</span>
    </div>
    <div class="phase-info-item">
        <i class="fas fa-calendar-check"></i>
        <form id="dateFinForm">
        ${ isLastPhase
            ? `<span>Fin : ${formatDateTime(phase.Date_fin)}</span>`
            : `<span>
                Fin :
                <input type="hidden" name="phase_id" value="${phase.ID}">
                <input
                type="datetime-local"
                id="phase_fin"
                value="${currentEnd}"
                min="${minDatetime}"
                max="${maxDatetime}"
                step="900"
                onchange="submitDateFinForm(${phase.ID}, this.value)">
            </span>`
        }
        </form>
    </div>
    <div class="phase-info-item">
        <i class="fas fa-clock"></i>
        <span>Durée : ${Math.ceil((phaseEndTs - phaseStartTs)/(1000*60*60*24))} jours</span>
    </div>
    <div class="phase-info-item">
        <i class="fas fa-eye"></i>
        <form id="affichageAvantForm">
        <input type="hidden" name="phase_id" value="${phase.ID}">
        <label for="afficher_avant_minutes">Afficher :</label>
        <select id="afficher_avant_minutes" onchange="updatePhaseAfficherAvant(${phase.ID}, this.value)">
            <option value="" ${!phase.Afficher_avant_minutes?'selected':''}>à l’instant</option>
            ${[15,30,45,60].map(m=>`
            <option value="${m}" ${parseInt(phase.Afficher_avant_minutes)===m?'selected':''}>
                -${m} min
            </option>
            `).join('')}
        </select>
        </form>
    </div>
    </div>
`;

// Insertion avant la liste des phases
const legend = document.querySelector('.timeline-legend');
const existing = legend.querySelector('.selected-phase-details');
if (existing) existing.remove();
legend.prepend(selectedPhaseDetails);

// Événement pour ouvrir la modale de modification du nom
document.getElementById('edit-phase-button')
    .addEventListener('click', () => openEditPhaseNameDialog(phase.ID, phase.Nom));
}




/**
 * Gère la soumission du formulaire pour la date de fin
 */
function submitDateFinForm(phaseId, newEndDate) {
    updatePhaseEndDate(phaseId, newEndDate);
}

/**
 * Ouvre la boîte de dialogue pour modifier le nom d'une phase
 */
function openEditPhaseNameDialog(phaseId, currentName) {
    Swal.fire({
        title: 'Modifier le nom de la phase',
        input: 'text',
        inputValue: currentName,
        showCancelButton: true,
        confirmButtonText: 'Enregistrer',
        cancelButtonText: 'Annuler',
        inputValidator: (value) => {
            if (!value) {
                return 'Veuillez entrer un nom pour la phase';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            updatePhaseName(phaseId, result.value);
        }
    });
}

/**
 * Met à jour le nom d'une phase
 */
function updatePhaseName(phaseId, newName) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'update_phase_name_ajax',
            phase_id: phaseId,
            nom_phase: newName
        },
        success: function(response) {
            if (response.success) {
                // Mise à jour du nom dans l'interface
                document.getElementById('phase-name-display').textContent = newName;
                
                // Mettre à jour les données locales
                phasesData = phasesData.map(phase => {
                    if (parseInt(phase.ID) === parseInt(phaseId)) {
                        return { ...phase, Nom: newName };
                    }
                    return phase;
                });
                
                // Recharger les phases pour mettre à jour l'affichage
                renderPhases(phasesData, phaseId);
                
                showSwalNotification('success', 'Nom de la phase mis à jour.');
            } else {
                showSwalNotification('error', response.data || 'Erreur lors de la mise à jour du nom.');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            showSwalNotification('error', 'Erreur de connexion.');
        }
    });
}

/**
 * Met à jour la date de fin d'une phase
 */
function updatePhaseEndDate(phaseId, newEndDate) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'update_phase_end_date_ajax',
            phase_id: phaseId,
            phase_fin: newEndDate,
            tournoi_id: getUrlParameter('id')
        },
        success: function(response) {
            if (response.success) {
                // Recharger les phases pour mettre à jour l'affichage avec les nouvelles dates
                loadPhases(getUrlParameter('id'));
                showSwalNotification('success', 'Date de fin mise à jour et phases suivantes redistribuées.');
            } else {
                showSwalNotification('error', response.data || 'Erreur lors de la mise à jour de la date.');
                // Recharger les phases pour rétablir les dates d'origine
                loadPhases(getUrlParameter('id'));
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            showSwalNotification('error', 'Erreur de connexion.');
            // Recharger les phases pour rétablir les dates d'origine
            loadPhases(getUrlParameter('id'));
        }
    });
}

/**
 * Met à jour le paramètre "Afficher avant minutes" d'une phase
 */
function updatePhaseAfficherAvant(phaseId, minutes) {
    if (!phaseId) return;
    
    // Mettre à jour l'interface immédiatement pour donner un retour visuel
    const selectElement = document.getElementById('afficher_avant_minutes');
    if (selectElement) {
        selectElement.disabled = true;
    }
    
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'update_phase_afficher_avant_ajax',
            phase_id: phaseId,
            afficher_avant_minutes: minutes
        },
        success: function(response) {
            if (response.success) {
                showSwalNotification('success', 'Paramètre d\'affichage mis à jour.');
                
                // Mettre à jour les données locales
                phasesData = phasesData.map(phase => {
                    if (parseInt(phase.ID) === parseInt(phaseId)) {
                        return { ...phase, Afficher_avant_minutes: minutes };
                    }
                    return phase;
                });
            } else {
                showSwalNotification('error', response.data || 'Erreur lors de la mise à jour du paramètre.');
                
                // Restaurer la valeur précédente
                if (selectElement) {
                    const phase = phasesData.find(p => parseInt(p.ID) === parseInt(phaseId));
                    if (phase) {
                        selectElement.value = phase.Afficher_avant_minutes || '';
                    }
                }
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            showSwalNotification('error', 'Erreur de connexion.');
            
            // Restaurer la valeur précédente
            if (selectElement) {
                const phase = phasesData.find(p => parseInt(p.ID) === parseInt(phaseId));
                if (phase) {
                    selectElement.value = phase.Afficher_avant_minutes || '';
                }
            }
        },
        complete: function() {
            if (selectElement) {
                selectElement.disabled = false;
            }
        }
    });
}

function updatePhaseAllerRetourMatch(phaseId, checkbox) {
    var isAllerRetour = checkbox.checked ? 1 : 0;

    jQuery.ajax({
        url: ajaxurl, 
        method: 'POST',
        data: {
            action: 'modifier_is_aller_retour',
            phase_id: phaseId,
            is_aller_retour: isAllerRetour
        },
        success: function(response) {
            if (response.success) {
                loadPhases(getUrlParameter('id'));
                loadPoulesForPhase(phaseId);
            } else {
                showSwalNotification('error', response.data);
                // On annule le clic si erreur
                checkbox.checked = !checkbox.checked;
            }
        },
        error: function(xhr, status, error) {
            showSwalNotification('error', 'Erreur de connexion.');
            checkbox.checked = !checkbox.checked;
        }
    });
}


/**
 * Met à jour le type de phase (playoff ou non) en AJAX
 */
function updatePhaseType(phaseId, checkboxElem) {
jQuery.ajax({
    url:  ajaxurl,
    type: 'POST',
    data: {
    action:      'update_phase_type_ajax',
    phase_id:    phaseId,
    phase_type:  checkboxElem.checked ? 'playoff' : ''
    },
    success(response) {
    if (response.success) {
        // On recharge la liste des phases pour refléter le changement
        loadPhases(getUrlParameter('id'));
        loadPoulesForPhase(phaseId);
    } else {
        showSwalNotification('error', response.data);
        // On annule le clic si erreur
        checkboxElem.checked = !checkboxElem.checked;
    }
    },
    error() {
    showSwalNotification('error', 'Erreur de connexion.');
    checkboxElem.checked = !checkboxElem.checked;
    }
});
}


/**
 * Supprime une phase
 */
function deletePhase(phaseId, tournoiId) {
    Swal.fire({
        title: 'Êtes-vous sûr?',
        text: 'Voulez-vous vraiment supprimer cette phase?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'delete_phase_ajax',
                    phase_id: phaseId,
                    tournoi_id: tournoiId
                },
                success: function(response) {
                    if (response.success) {
                        showSwalNotification('success', 'Phase supprimée avec succès.');
                        
                        // Si la phase supprimée était sélectionnée, sélectionner la première phase
                        if (parseInt(selectedPhaseId) === parseInt(phaseId)) {
                            selectedPhaseId = null;
                            ensurePhaseSelection();
                        }
                        loadPhases(tournoiId);
                    } else {
                        showSwalNotification('error', response.data || 'Erreur lors de la suppression de la phase.');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error:', error);
                    showSwalNotification('error', 'Erreur de connexion.');
                }
            });
        }
    });
}

/**
 * Initialise l'événement d'ajout de phase
 */
function initAddPhaseEvent(tournoi_id) {
    // On utilise le bouton existant dans le HTML plutôt que de le créer dynamiquement
    const addPhaseButton = document.querySelector('.add-phase-button');
    if (addPhaseButton) {
        // Remplacer le comportement par défaut du formulaire
        const addPhaseForm = addPhaseButton.closest('form');
        if (addPhaseForm) {
            addPhaseForm.addEventListener('submit', function(e) {
                e.preventDefault();
                addNewPhase(tournoi_id);
            });
        }
    }
}

/**
 * Ajoute une nouvelle phase au tournoi
 */
function addNewPhase(tournoi_id) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
            action: 'add_phase_ajax',
            tournoi_id: tournoi_id
        },
        beforeSend: function() {
            // Désactiver le bouton d'ajout pour éviter les clics multiples
            document.querySelector('.add-phase-button').disabled = true;
        },
        success: function(response) {
            if (response.success) {
                showSwalNotification('success', 'Nouvelle phase ajoutée avec succès.');
                
                // Recharger les données des phases et sélectionner la nouvelle phase
                loadPhases(tournoi_id).then(() => {
                    const last = phasesData[phasesData.length - 1]; 
                    if (last) {
                        selectedPhaseId = last.ID;
                        selectPhase(selectedPhaseId);
                    }
                });

            } else {
                showSwalNotification('error', response.data || 'Erreur lors de l\'ajout de la phase.');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            showSwalNotification('error', 'Erreur de connexion.');
        },
        complete: function() {
            // Réactiver le bouton d'ajout
            document.querySelector('.add-phase-button').disabled = false;
        }
    });
}

/**
 * Affiche une notification avec SweetAlert
 */
function showSwalNotification(type, message) {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });
    
    Toast.fire({
        icon: type,
        title: message
    });
}

/**
 * Récupère la valeur d'un paramètre dans l'URL
 */
function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

/**
 * Formate une date pour l'affichage
 */
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR');
}

/**
 * Formate une date et heure pour l'affichage
 */
function formatDateTime(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR') + ' ' + date.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'});
}

/**
 * Formate une date courte pour l'affichage
 */
function formatDateShort(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR');
}

/**
 * Formate une date selon un type spécifique
 */
function formatDateByType(date, type) {
    if (!date) return '';
    
    if (type === 'd/m') {
        return `${date.getDate()}/${date.getMonth() + 1}`;
    } else if (type === 'H:i') {
        return `${date.getHours()}:${String(date.getMinutes()).padStart(2, '0')}`;
    } else {
        return date.toLocaleDateString('fr-FR');
    }
}

// Exécution périodique pour mettre à jour l'indicateur de date actuelle
setInterval(function() {
    if (tournamentData) {
        renderCurrentDateProgress(tournamentData.Date_debut, tournamentData.Date_fin);
    }
}, 60000); // Mise à jour toutes les minutes

/**
 * Initialise le système de drag and drop pour les équipes
 */
function initDragAndDrop() {
    // Rendre les équipes draggables
    document.querySelectorAll('.equipe').forEach(equipe => {
        makeDraggable(equipe);
    });
    
    // Initialiser les zones de drop
    initDropZones();
    
    // Rendre la liste des équipes également droppable
    initTeamListDroppable();
}

/**
 * Rend un élément draggable
 * @param {HTMLElement} element - Élément à rendre draggable
 */
function makeDraggable(element) {
    jQuery(element).draggable({
        revert: 'invalid',
        zIndex: 100,
        cursor: 'move',
        opacity: 0.7,
        helper: 'original',
        containment: 'document',
        start: function(event, ui) {
            jQuery(this).addClass('dragging');
            // Ajouter une classe pour identifier le type d'équipe
            const isFirstPhase = jQuery(this).data('id-poule-origin') === 0 || 
                                jQuery(this).data('id-poule-origin') === '0' ||
                                !jQuery(this).data('id-poule-origin');
            jQuery(this).addClass(isFirstPhase ? 'first-phase-team' : 'subsequent-phase-team');
        },
        stop: function(event, ui) {
            jQuery(this).removeClass('dragging first-phase-team subsequent-phase-team');
        }
    });
}

/**
 * Initialise les zones de drop
 */
function initDropZones() {
    jQuery(".drop-zone").droppable({
        accept: ".equipe",
        hoverClass: "drop-hover",
        drop: function(event, ui) {
            handleTeamDrop(ui.draggable, jQuery(this));
        }
    });
}

/**
 * Gère le drop d'une équipe dans une poule
 * @param {jQuery} $draggedItem - L'équipe qui a été droppée
 * @param {jQuery} $dropZone - La zone de drop (poule)
 */
function handleTeamDrop($draggedItem, $dropZone) {
    const pouleDestinationId = $dropZone.data("id");
    
    // Récupérer les données de l'équipe droppée avec gestion robuste
    const equipeId = getTeamAttribute($draggedItem, 'equipe-id');
    const pouleOriginIdRaw = getTeamAttribute($draggedItem, 'id-poule-origin');
    const pouleOriginId = (pouleOriginIdRaw === null || pouleOriginIdRaw === undefined) ? 0 : parseInt(pouleOriginIdRaw, 10);
    const classementOriginRaw = getTeamAttribute($draggedItem, 'position-equipe');
    const classementOrigin = (classementOriginRaw === null || classementOriginRaw === undefined) ? 0 : parseInt(classementOriginRaw, 10);
    const phaseId = getTeamAttribute($draggedItem, 'phase-id');

    // Déterminer si on est en première phase (équipe venant de la liste)
    const isFirstPhase = (pouleOriginId === 0 || isNaN(pouleOriginId));

    console.log('Drop Data:', {
        pouleDestinationId,
        equipeId,
        pouleOriginId,
        classementOrigin,
        phaseId,
        isFirstPhase,
        elementAttributes: getElementDebugInfo($draggedItem)
    });

    // Validation des données
    if (!pouleDestinationId) {
        showSwalNotification('warning', 'ID de la poule de destination manquant');
        $draggedItem.animate({opacity: 1}, 300);
        return;
    }

    if (!phaseId) {
        showSwalNotification('warning', 'ID de la phase manquant');
        $draggedItem.animate({opacity: 1}, 300);
        return;
    }

    // Différencier le traitement selon le type d'opération
    if (isFirstPhase) {
        // Pour la première phase, utiliser l'action spécialisée avec equipe_id
        handleFirstPhaseDrop($draggedItem, $dropZone, equipeId, pouleDestinationId, phaseId);
    } else {
        // Pour les phases suivantes, utiliser l'action unifiée sans equipe_id
        handleSubsequentPhaseDrop($draggedItem, $dropZone, pouleOriginId, classementOrigin, pouleDestinationId, phaseId);
    }
}

/**
 * Gère le drop pour la première phase (avec equipe_id)
 */
function handleFirstPhaseDrop($draggedItem, $dropZone, equipeId, pouleDestinationId, phaseId) {
    if (!equipeId || equipeId === 0) {
        showSwalNotification('warning', 'ID de l\'équipe manquant pour l\'inscription en première phase');
        $draggedItem.animate({opacity: 1}, 300);
        return;
    }

    const ajaxData = {
        action: 'ajax_poule_equipe_add_update',
        equipe_id: equipeId,
        poule_destination_id: pouleDestinationId,
        tournois_id: getUrlParameter('id')
    };

    console.log('First Phase AJAX Data:', ajaxData);

    jQuery.ajax({
        url: ajaxurl,
        method: 'POST',
        data: ajaxData,
        beforeSend: function() {
            showLoading($dropZone);
            $draggedItem.css('opacity', '0.5');
        },
        success: function(response) {
            hideLoading($dropZone);
            if (response.success) {
                showSwalNotification('success', 'Équipe transférée');
                handleSuccessfulFirstPhaseDrop($draggedItem, $dropZone, pouleDestinationId);
                loadTeamsForPhase(getUrlParameter('phaseId'));
            } else {
                $draggedItem.css('opacity', '1');
                const errorMessage = response.data && response.data.message 
                    ? response.data.message 
                    : 'Erreur lors du trannsfert ';
                showSwalNotification('error', errorMessage);
                reloadCurrentState();
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            hideLoading($dropZone);
            $draggedItem.css('opacity', '1');
            showSwalNotification('error', 'Erreur de connexion');
            console.error('Error during first phase drop:', textStatus, errorThrown);
            reloadCurrentState();
        }
    });
}

/**
 * Gère le drop pour les phases suivantes (sans equipe_id)
 */
function handleSubsequentPhaseDrop($draggedItem, $dropZone, pouleOriginId, classementOrigin, pouleDestinationId, phaseId) {
    const ajaxData = {
        action: 'ajax_transfer_placeholder_unified',
        tournois_id: getUrlParameter('id'),
        poule_destination_id: pouleDestinationId,
        poule_origin_id: pouleOriginId,
        classement_origin: classementOrigin
    };

    console.log('Subsequent Phase AJAX Data:', ajaxData);

    jQuery.ajax({
        url: ajaxurl,
        method: 'POST',
        data: ajaxData,
        beforeSend: function() {
            showLoading($dropZone);
            $draggedItem.css('opacity', '0.5');
        },
        success: function(response) {
            hideLoading($dropZone);
            if (response.success) {
                showSwalNotification('success', 'Transfert enregistré avec succès');
                // Pour les phases suivantes, on recharge généralement l'état
                reloadCurrentState();
            } else {
                $draggedItem.css('opacity', '1');
                const errorMessage = response.data && response.data.message 
                    ? response.data.message 
                    : 'Erreur lors du transfert';
                showSwalNotification('error', errorMessage);
                reloadCurrentState();
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            hideLoading($dropZone);
            $draggedItem.css('opacity', '1');
            showSwalNotification('error', 'Erreur de connexion');
            console.error('Error during transfer:', textStatus, errorThrown);
            reloadCurrentState();
        }
    });
}

/**
 * Gère le succès d'un drop en première phase
 */
function handleSuccessfulFirstPhaseDrop($draggedItem, $dropZone, pouleDestinationId) {
    // Déplacer l'équipe visuellement
    enterPoule($draggedItem, $dropZone);
    // Mettre à jour les attributs pour les futurs drags
    $draggedItem.attr('data-id-poule-origin', pouleDestinationId);
    // Marquer que l'équipe est maintenant assignée
    $draggedItem.addClass('assigned-team');
}

/**
 * Récupère un attribut d'équipe de manière robuste
 * @param {jQuery} $element - Élément jQuery
 * @param {string} attributeName - Nom de l'attribut (sans data-)
 * @returns {*} - Valeur de l'attribut ou null
 */
function getTeamAttribute($element, attributeName) {
    const value = $element.data(attributeName) || $element.attr('data-' + attributeName);
    
    // Convertir en nombre si c'est un ID ou une position
    if (attributeName.includes('id') || attributeName.includes('position')) {
        const numValue = parseInt(value, 10);
        return isNaN(numValue) ? null : numValue;
    }
    
    return value;
}

/**
 * Récupère les informations de debug d'un élément
 * @param {jQuery} $element - Élément jQuery
 * @returns {Object} - Informations de debug
 */
function getElementDebugInfo($element) {
    return {
        'data-equipe-id': $element.data('equipe-id'),
        'data-id-poule-origin': $element.data('id-poule-origin'),
        'data-position-equipe': $element.data('position-equipe'),
        'data-phase-id': $element.data('phase-id'),
        'attr-equipe-id': $element.attr('data-equipe-id'),
        'attr-id-poule-origin': $element.attr('data-id-poule-origin'),
        'attr-position-equipe': $element.attr('data-position-equipe'),
        'attr-phase-id': $element.attr('data-phase-id'),
        'className': $element.attr('class'),
        'text': $element.text().trim()
    };
}

/**
 * Initialise la liste des équipes comme zone droppable
 */
function initTeamListDroppable() {
    jQuery(".team-list").droppable({
        accept: ".equipe",
        hoverClass: "team-list-hover",
        drop: function(event, ui) {
            handleTeamReturnToList(ui.draggable, jQuery(this));
        }
    });
}

/**
 * Gère le retour d'une équipe dans la liste
 * @param {jQuery} $draggedItem - L'équipe qui retourne dans la liste
 * @param {jQuery} $teamList - La liste des équipes
 */
function handleTeamReturnToList($draggedItem, $teamList) {
    const pouleOriginId = getTeamAttribute($draggedItem, 'id-poule-origin') || 0;
    const classementOrigin = getTeamAttribute($draggedItem, 'position-equipe') || 0;
    const equipeId = getTeamAttribute($draggedItem, 'equipe-id') || null;
    
    console.log('Return to list - Data:', {
        pouleOriginId,
        classementOrigin,
        equipeId,
        elementInfo: getElementDebugInfo($draggedItem)
    });
    
    // Déterminer si c'est une équipe de première phase
    const isFirstPhase = (pouleOriginId > 0 && equipeId > 0);
    
    if (isFirstPhase) {
        // Pour la première phase, utiliser l'action de retrait spécialisée
        handleFirstPhaseRemoval($draggedItem, $teamList, pouleOriginId, classementOrigin, equipeId);
    } else {
        // Pour les phases suivantes, utiliser l'action unifiée
        handleSubsequentPhaseRemoval($draggedItem, $teamList, pouleOriginId, classementOrigin);
    }
}

/**
 * Gère le retrait d'une équipe en première phase
 */
function handleFirstPhaseRemoval($draggedItem, $teamList, pouleOriginId, classementOrigin, equipeId) {
    jQuery.ajax({
        url: ajaxurl,
        method: 'POST',
        data: {
            action: 'ajax_poule_equipe_remove',
            equipe_id: equipeId,
            tournoi_id: getUrlParameter('id')
        },
        beforeSend: function() {
            showLoading($teamList);
            $draggedItem.css('opacity', '0.5');
        },
        success: function(response) {
            hideLoading($teamList);
            if (response.success) {
                returnToTeamList($draggedItem, $teamList);
                showSwalNotification('success', 'Équipe retirée avec succès');
                loadPoulesForPhase(getUrlParameter('phaseId'));
                loadTeamsForPhase(getUrlParameter('phaseId'));
            } else {
                $draggedItem.css('opacity', '1');
                const errorMessage = response.data && response.data.message
                    ? response.data.message
                    : 'Erreur lors du retrait de l\'équipe';
                showSwalNotification('error', errorMessage);
                loadPoulesForPhase(getUrlParameter('phaseId'));
            }
        },
        error: function() {
            hideLoading($teamList);
            $draggedItem.css('opacity', '1');
            showSwalNotification('error', 'Erreur de connexion');
            loadPoulesForPhase(getUrlParameter('phaseId'));
        }
    });
}


/**
 * Gère le retrait pour les phases suivantes
 */
function handleSubsequentPhaseRemoval($draggedItem, $teamList, pouleOriginId, classementOrigin) {
    jQuery.ajax({
        url: ajaxurl,
        method: 'POST',
        data: {
            action: 'ajax_reset_placeholder_unified',
            poule_origin_id: pouleOriginId,
            classement_origin: classementOrigin,
            tournois_id: getUrlParameter('id')
        },
        beforeSend: function() {
            showLoading($teamList);
            $draggedItem.css('opacity', '0.5');
        },
        success: function(response) {
            hideLoading($teamList);
            if (response.success) {
                returnToTeamList($draggedItem, $teamList);
                showSwalNotification('success', 'Transfert supprimé avec succès');
                loadPoulesForPhase(getUrlParameter('phaseId'));
                loadTeamsForPhase(getUrlParameter('phaseId'));
            } else {
                $draggedItem.css('opacity', '1');
                const errorMessage = response.data && response.data.message 
                    ? response.data.message 
                    : 'Erreur lors de la suppression du transfert';
                showSwalNotification('error', errorMessage);
                loadPoulesForPhase(getUrlParameter('phaseId'));
            }
        },
        error: function() {
            hideLoading($teamList);
            $draggedItem.css('opacity', '1');
            showSwalNotification('error', 'Erreur de connexion');
            loadPoulesForPhase(getUrlParameter('phaseId'));
        }
    });
}

/**
 * Gère l'entrée d'une équipe dans une poule (gestion visuelle)
 * @param {jQuery} $item - Élément équipe
 * @param {jQuery} $dropzone - Zone de drop (poule)
 */
function enterPoule($item, $dropzone) {
    // Récupérer la zone de drop d'origine
    var $sourceDropzone = $item.closest('.drop-zone');
    
    // Supprimer le message "Glissez une équipe ici" s'il existe
    $dropzone.find('p.placeholder-text').remove();
    
    // Déplacer l'équipe dans la nouvelle zone de drop avec animation
    $item.animate({opacity: 1}, 300).appendTo($dropzone).css({
        top: 0,
        left: 0,
        position: 'relative'
    });
    
    // Rendre l'équipe à nouveau draggable
    makeDraggable($item[0]);
    
    // Si la zone d'origine n'a plus d'équipes, ajouter le message
    if ($sourceDropzone.length > 0 && $sourceDropzone.children('.equipe').length === 0) {
        $sourceDropzone.append('<p class="placeholder-text">Glissez une équipe ici</p>');
    }
    
    // Animation de confirmation
    $dropzone.addClass('drop-success');
    setTimeout(() => {
        $dropzone.removeClass('drop-success');
    }, 1000);
}

/**
 * Gère le retour d'une équipe dans la liste des équipes (gestion visuelle)
 * @param {jQuery} $item - Élément équipe
 * @param {jQuery} $teamlist - Liste des équipes
 */
function returnToTeamList($item, $teamlist) {
    // Récupérer la zone de drop d'origine
    var $dropzone = $item.closest('.drop-zone');
    
    // Déplacer l'équipe dans la liste des équipes avec animation
    $item.animate({opacity: 1}, 300).appendTo($teamlist).css({
        top: 0,
        left: 0,
        position: 'relative'
    });
    
    // Rendre l'équipe à nouveau draggable
    makeDraggable($item[0]);
    
    // Réinitialiser les attributs pour marquer qu'elle n'est plus dans une poule
    $item.attr('data-id-poule-origin', '0');
    
    // Supprimer la classe assigned-team si elle existe
    $item.removeClass('assigned-team');
    
    // Si la zone d'origine n'a plus d'équipes, ajouter le message
    if ($dropzone.length > 0 && $dropzone.children('.equipe').length === 0) {
        $dropzone.append('<p class="placeholder-text">Glissez une équipe ici</p>');
    }
}

/**
 * Recharge l'état actuel (poules et équipes)
 */
function reloadCurrentState() {
    const phaseId = getUrlParameter('phaseId');
    if (phaseId) {
        loadPoulesForPhase(phaseId);
        loadTeamsForPhase(phaseId);
    }
}

/**
 * Affiche un indicateur de chargement
 * @param {jQuery} $element - Élément sur lequel afficher le chargement
 */
function showLoading($element) {
    if ($element.find('.loading-overlay').length === 0) {
        $element.append('<div class="loading-overlay"><div class="spinner"></div></div>');
    }
    $element.find('.loading-overlay').show();
}

/**
 * Masque l'indicateur de chargement
 * @param {jQuery} $element - Élément sur lequel masquer le chargement
 */
function hideLoading($element) {
    $element.find('.loading-overlay').hide();
}

/**
 * Charger les équipes pour une phase spécifique
 * @param {number} phaseId - ID de la phase
 */
function loadTeamsForPhase(phaseId) {
    const tournoi_id = getUrlParameter('id');
    if (!tournoi_id || !phaseId) {
        console.error('ID du tournoi ou de la phase manquant');
        return;
    }
    
    // Afficher un indicateur de chargement
    const teamListContainer = document.querySelector('.team-list');
    if (teamListContainer) {
        teamListContainer.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Chargement des équipes...</div>';
    }
    
    // Récupérer les valeurs des filtres actuels
    const phaseFilter = document.getElementById('phase') ? document.getElementById('phase').value : 0;
    const pouleFilter = document.getElementById('poule') ? document.getElementById('poule').value : 0;
    const classementFilter = document.getElementById('classement') ? document.getElementById('classement').value : 0;
    
    // Construire les données pour la requête AJAX
    const data = {
        action: 'get_teams_for_phase_ajax',
        tournoi_id: tournoi_id,
        phase_id: phaseId,
        phase_filter: phaseFilter,
        poule_filter: pouleFilter,
        classement_filter: classementFilter,
        page_num: getUrlParameter('page_num') || 1
    };
    
    // Effectuer la requête AJAX
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: data,
        success: function(response) {
            if (response.success) {
                // Mettre à jour le contenu de la liste des équipes
                const listeDesEquipes = document.querySelector('.liste-des-equipes');
                if (listeDesEquipes) {
                    listeDesEquipes.innerHTML = response.data.html;
                    
                    // Initialiser les événements pour les filtres
                    initializeTeamListFilters();
                    
                    // Initialiser la pagination
                    initPaginationEvents();
                    
                    // Réinitialiser le drag and drop pour toutes les équipes
                    setTimeout(() => {
                        initDragAndDrop();
                    }, 100);
                }
            } else {
                const teamListContainer = document.querySelector('.team-list');
                if (teamListContainer) {
                    teamListContainer.innerHTML = '<p class="error-message">Erreur lors du chargement des équipes</p>';
                }
                console.error('Erreur lors du chargement des équipes:', response.data);
            }
        },
        error: function(xhr, status, error) {
            const teamListContainer = document.querySelector('.team-list');
            if (teamListContainer) {
                teamListContainer.innerHTML = '<p class="error-message">Erreur de connexion au serveur</p>';
            }
            console.error('Erreur AJAX:', error);
        }
    });
}

// Réinitialiser le drag and drop quand le contenu change
function reinitializeDragAndDrop() {
    // Détruire les anciens draggables/droppables
    jQuery('.equipe').draggable('destroy');
    jQuery('.drop-zone').droppable('destroy');
    jQuery('.team-list').droppable('destroy');
    
    // Réinitialiser
    setTimeout(() => {
        initDragAndDrop();
    }, 100);
}
/**
 * Initialise les filtres de la liste des équipes
 */
function initializeTeamListFilters() {
    // Écouteurs pour les changements de filtre (phase, poule et classement)
    const phaseSelect = document.getElementById('phase');
    const pouleSelect = document.getElementById('poule');
    const classementSelect = document.getElementById('classement');
    
    if (phaseSelect) {
        phaseSelect.addEventListener('change', function() {
            filterTeamList();
        });
    }
    
    if (pouleSelect) {
        pouleSelect.addEventListener('change', function() {
            filterTeamList();
        });
    }
    
    if (classementSelect) {
        classementSelect.addEventListener('change', function() {
            filterTeamList();
        });
    }
}

/**
 * Filtrer la liste des équipes sans rechargement de page
 */
function filterTeamList() {
    const phaseId = getUrlParameter('phaseId');
    const tournoi_id = getUrlParameter('id');
    const phaseFilter = document.getElementById('phase') ? document.getElementById('phase').value : 0;
    const pouleFilter = document.getElementById('poule') ? document.getElementById('poule').value : 0;
    const classementFilter = document.getElementById('classement') ? document.getElementById('classement').value : 0;
    
    // Mettre à jour l'URL avec les filtres sans recharger la page
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set('phase', phaseFilter);
    currentUrl.searchParams.set('poule', pouleFilter);
    currentUrl.searchParams.set('classement', classementFilter);
    currentUrl.searchParams.set('page_num', 1); // Réinitialiser à la première page
    window.history.pushState({}, '', currentUrl);
    
    // Construire les données pour la requête AJAX
    const data = {
        action: 'get_teams_for_phase_ajax',
        tournoi_id: tournoi_id,
        phase_id: phaseId,
        phase_filter: phaseFilter,
        poule_filter: pouleFilter,
        classement_filter: classementFilter,
        page_num: 1
    };
    
    // Afficher un indicateur de chargement
    const teamListContainer = document.querySelector('.team-list');
    if (teamListContainer) {
        teamListContainer.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Chargement des équipes...</div>';
    }
    
    // Effectuer la requête AJAX
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        data: data,
        success: function(response) {
            if (response.success) {
                // Mettre à jour le contenu de la liste des équipes
                const listeDesEquipes = document.querySelector('.liste-des-equipes');
                if (listeDesEquipes) {
                    listeDesEquipes.innerHTML = response.data.html;
                    
                    // Réinitialiser les événements pour les nouveaux filtres
                    initializeTeamListFilters();
                    
                    // Initialiser la pagination
                    initPaginationEvents();
                    
                    // Initialiser le drag and drop pour les nouvelles équipes
                    document.querySelectorAll('.team-list .equipe').forEach(equipe => {
                        makeDraggable(equipe);
                    });
                    
                    // Rendre la liste des équipes droppable
                    initTeamListDroppable();
                }
            } else {
                const teamListContainer = document.querySelector('.team-list');
                if (teamListContainer) {
                    teamListContainer.innerHTML = '<p class="error-message">Erreur lors du filtrage des équipes</p>';
                }
                console.error('Erreur lors du filtrage des équipes:', response.data);
            }
        },
        error: function(xhr, status, error) {
            const teamListContainer = document.querySelector('.team-list');
            if (teamListContainer) {
                teamListContainer.innerHTML = '<p class="error-message">Erreur de connexion au serveur</p>';
            }
            console.error('Erreur AJAX:', error);
        }
    });
}

/**
 * Initialiser les événements de pagination
 */
function initPaginationEvents() {
    const paginationLinks = document.querySelectorAll('.pagination .page-link');
    
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Récupérer le numéro de page à partir de l'attribut data
            const pageNum = this.getAttribute('data-page');
            
            // Mettre à jour l'URL sans recharger la page
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('page_num', pageNum);
            window.history.pushState({}, '', currentUrl);
            
            // Charger les équipes pour la page sélectionnée
            const phaseId = getUrlParameter('phaseId');
            const tournoi_id = getUrlParameter('id');
            const phaseFilter = document.getElementById('phase') ? document.getElementById('phase').value : 0;
            const pouleFilter = document.getElementById('poule') ? document.getElementById('poule').value : 0;
            const classementFilter = document.getElementById('classement') ? document.getElementById('classement').value : 0;
            
            // Afficher un indicateur de chargement
            const teamListContainer = document.querySelector('.team-list');
            if (teamListContainer) {
                teamListContainer.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Chargement des équipes...</div>';
            }
            
            // Construire les données pour la requête AJAX
            const data = {
                action: 'get_teams_for_phase_ajax',
                tournoi_id: tournoi_id,
                phase_id: phaseId,
                phase_filter: phaseFilter,
                poule_filter: pouleFilter,
                classement_filter: classementFilter,
                page_num: pageNum
            };
            
            // Effectuer la requête AJAX
            jQuery.ajax({
                url: ajaxurl,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        // Mettre à jour le contenu de la liste des équipes
                        const listeDesEquipes = document.querySelector('.liste-des-equipes');
                        if (listeDesEquipes) {
                            listeDesEquipes.innerHTML = response.data.html;
                            
                            // Réinitialiser les événements pour les nouveaux filtres
                            initializeTeamListFilters();
                            
                            // Réinitialiser les événements de pagination
                            initPaginationEvents();
                            
                            // Initialiser le drag and drop pour les nouvelles équipes
                            document.querySelectorAll('.team-list .equipe').forEach(equipe => {
                                makeDraggable(equipe);
                            });
                            
                            // Rendre la liste des équipes droppable
                            initTeamListDroppable();
                        }
                    } else {
                        const teamListContainer = document.querySelector('.team-list');
                        if (teamListContainer) {
                            teamListContainer.innerHTML = '<p class="error-message">Erreur lors du changement de page</p>';
                        }
                        console.error('Erreur lors du changement de page:', response.data);
                    }
                },
                error: function(xhr, status, error) {
                    const teamListContainer = document.querySelector('.team-list');
                    if (teamListContainer) {
                        teamListContainer.innerHTML = '<p class="error-message">Erreur de connexion au serveur</p>';
                    }
                    console.error('Erreur AJAX:', error);
                }
            });
        });
    });
}

/**
 * Initialise le comportement de défilement pour rendre les éléments fixés (sticky)
 * lors du défilement de la page
 */
function initStickyElements() {
    // Éléments à observer
    const teamList = document.querySelector('.liste-des-equipes');
    
    if (!teamList) {
        return; // Sortir si l'élément n'existe pas
    }
    
    // Ajouter une classe pour le positionnement sticky
    teamList.classList.add('sticky-list');
    
    // Observer le défilement de la page
    window.addEventListener('scroll', function() {
        const teamListRect = teamList.getBoundingClientRect();
        const headerHeight = 32; // Hauteur de la barre d'admin WordPress
        
        // Vérifier si la liste d'équipes doit être fixée
        if (teamListRect.top <= headerHeight) {
            teamList.classList.add('scrolled');
        } else {
            teamList.classList.remove('scrolled');
        }
    });
}

/**
 * Améliore l'expérience utilisateur pour le drag & drop
 */
function enhanceDragAndDrop() {
    // Ajouter des indicateurs visuels pendant le drag & drop
    const originalInitDragAndDrop = initDragAndDrop;
    
    // Ne pas remplacer la fonction originale, mais l'étendre
    window.initDragAndDrop = function() {
        // Appeler la fonction originale d'abord
        originalInitDragAndDrop();
        
        // Améliorer l'expérience utilisateur
        const dropZones = document.querySelectorAll('.drop-zone');
        
        dropZones.forEach(zone => {
            // Ajouter une animation lors du survol avec une équipe
            zone.addEventListener('dragenter', function() {
                this.style.transform = 'scale(1.02)';
            });
            
            zone.addEventListener('dragleave', function() {
                this.style.transform = 'scale(1)';
            });
            
            zone.addEventListener('drop', function() {
                this.style.transform = 'scale(1)';
                // Animation de confirmation
                this.style.transition = 'background-color 0.5s';
                const originalBackground = this.style.backgroundColor;
                this.style.backgroundColor = 'rgba(46, 204, 113, 0.2)'; // Vert clair momentané
                
                setTimeout(() => {
                    this.style.backgroundColor = originalBackground;
                    setTimeout(() => {
                        this.style.transition = '';
                    }, 500);
                }, 500);
            });
        });
    };
}

/**
 * Initialise toutes les améliorations d'interface utilisateur
 */
function initUIEnhancements() {
    // Initialiser le comportement sticky pour les éléments appropriés
    initStickyElements();
    
    // Améliorer le drag & drop
    enhanceDragAndDrop();
    
    // Ajouter des retours visuels lors du clic sur les boutons
    document.querySelectorAll('.button').forEach(button => {
        button.addEventListener('click', function() {
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });
    
    // Améliorer les messages de confirmation
    const originalShowSwalNotification = window.showSwalNotification;
    if (typeof window.showSwalNotification === 'function') {
        window.showSwalNotification = function(type, message) {
            // Si Swal (SweetAlert) est disponible, utiliser une notification améliorée
            if (typeof Swal !== 'undefined') {
                const options = {
                    title: type === 'success' ? 'Succès!' : (type === 'error' ? 'Erreur' : 'Attention'),
                    text: message,
                    icon: type,
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                };
                
                Swal.fire(options);
            } else {
                // Sinon, utiliser la fonction originale
                originalShowSwalNotification(type, message);
            }
        };
    }
}

// Exécuter les améliorations UI une fois le DOM chargé
document.addEventListener('DOMContentLoaded', function() {
    initUIEnhancements();
    
    // Observer les changements d'interface pour réinitialiser si nécessaire
    // (pour les éléments chargés dynamiquement)
    const observer = new MutationObserver(function(mutations) {
        // Ne pas réinitialiser à chaque mutation, vérifier s'il y a des changements pertinents
        let shouldReinit = false;
        
        mutations.forEach(function(mutation) {
            if (mutation.type === 'childList' && 
                (mutation.target.classList.contains('container-phase') || 
                mutation.target.classList.contains('liste-des-equipes'))) {
                shouldReinit = true;
            }
        });
        
        if (shouldReinit) {
            initUIEnhancements();
        }
    });
    
    // Commencer à observer les changements dans le conteneur principal
    const container = document.querySelector('.container-phase');
    if (container) {
        observer.observe(container, { childList: true, subtree: true });
    }
});

// CSS externalisé pour styliser la boîte de dialogue
const editDialogStyles = `
.edit-dialog-container {
    padding: 0.5rem;
}
.edit-dialog-form {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    margin-top: 1rem;
}
.edit-dialog-field {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.edit-dialog-label {
    font-weight: 500;
    font-size: 0.95rem;
    color: #374151;
    text-align: left;
}
.edit-dialog-input {
    padding: 0.75rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    font-size: 1rem;
    width: 100%;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.edit-dialog-input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
}
.edit-dialog-input:disabled {
    background-color: #f3f4f6;
    color: #6b7280;
}
.edit-dialog-popup {
    border-radius: 0.5rem;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.03);
    padding-bottom: 1.5rem;
    border: none;
}
.edit-dialog-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #1f2937;
    padding: 1.25rem 1.5rem 0.75rem;
}
.edit-dialog-actions {
    padding: 1rem 1.5rem 0;
    gap: 0.75rem;
}
.edit-dialog-confirm, .edit-dialog-cancel {
    padding: 0.625rem 1.25rem;
    font-weight: 500;
    border-radius: 0.375rem;
    transition: all 0.2s;
    border: none;
}
.edit-dialog-confirm {
    background-color: #3b82f6;
    color: white;
}
.edit-dialog-confirm:hover {
    background-color: #2563eb;
}
.edit-dialog-cancel {
    background-color: #f3f4f6;
    color: #4b5563;
}
.edit-dialog-cancel:hover {
    background-color: #e5e7eb;
}
`;

jQuery(document).ready(function ($){
    var tournoiId = getParameterByName('id', window.location.href);
    $('.step-item a').on('click', function(e) {
        var urlCible   = $(this).attr('href');
        var configstep = parseInt(getParameterByName('configstep', urlCible), 10) || 0;
        // Pour la génération des matchs, on utilisera toujours phaseId = 0 (toutes les phases)
        var phaseId    = 0;


        // Si on est à partir de l'étape 3 (configstep > 2), on fait vérif date puis génération/check matchs
        if (configstep > 2) {
            e.preventDefault();
            
            checkMatchesPuisAction(urlCible, phaseId);
        }

        // Si configstep <= 1, navigation normale
    });

    /**
     * Fonction pour appeler ajax_check_matches et gérer la suite (rediriger ou créer les matchs).
     *
     * @param {string} urlCible  – L’URL vers laquelle on veut finalement rediriger.
     * @param {number} phaseId   – 0 pour générer sur toutes les phases.
     */
    function checkMatchesPuisAction(urlCible, phaseId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_check_matches',
                tournoi_id: tournoiId,
                phase_id: phaseId // =0 → compte tous les matchs du tournoi
            },
            success: function(responseMatch) {
                if (responseMatch.success) {
                    var count = parseInt(responseMatch.data.matchesCount, 10);
                    if (count > 0) {
                        // Il y a déjà des matchs → on redirige immédiatement
                        window.location.href = urlCible;
                    } else {
                        // Aucun match → on affiche la modal simplifiée
                        Swal.fire({
                            icon: 'warning',
                            title: 'Aucun match trouvé',
                            html: ''
                            + 'Aucun match n’a encore été créé pour le tournoi.<br>'
                            + 'Vous devez d’abord configurer le tournoi avant de créer les matchs.<br>'
                            + '<strong>Cette action est irréversible.</strong><br>'
                            + 'Voulez-vous créer les matchs&nbsp;?',
                            showCancelButton: true,
                            confirmButtonText: 'Oui, créer les matchs',
                            cancelButtonText: 'Annuler'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // L’utilisateur a confirmé → on appelle l’AJAX de génération
                                createMatchesPuisRedirige(urlCible, phaseId);
                            }
                            // Sinon on ne fait rien (on reste sur la page)
                        });
                    }
                } else {
                    // Erreur côté serveur : on affiche une alerte
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: responseMatch.data.message || 'Impossible de vérifier les matchs.',
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Une erreur est survenue lors de la vérification des matchs.',
                });
            }
        });
    }

    /**
     * Fonction pour appeler ajax_generate_phase_matches (sur toutes les phases),
     * puis rediriger sur urlCible quand c’est réussi.
     *
     * @param {string} urlCible  – L’URL de redirection finale.
     * @param {number} phaseId   – 0 pour générer sur toutes les phases.
     */
    function createMatchesPuisRedirige(urlCible, phaseId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ajax_generate_phase_matches',
                tournoi_id: tournoiId,
                phase_id: phaseId
            },
            success: function(responseGen) {
                if (responseGen.success) {
                    // Les matchs ont été créés → on affiche un succès puis on redirige
                    Swal.fire({
                        icon: 'success',
                        title: 'Matchs créés',
                        html: responseGen.data.message.replace(/\n/g, '<br>'),
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = urlCible;
                    });
                } else {
                    // Erreur lors de la génération
                    Swal.fire({
                        icon: 'error',
                        title: 'Erreur',
                        text: responseGen.data.message || 'Impossible de créer les matchs.',
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur',
                    text: 'Une erreur est survenue lors de la création des matchs.',
                });
            }
        });
    }
});

// Fonction utilitaire pour extraire un paramètre de l’URL (déjà présente chez vous)
function getParameterByName(name, url) {
    if (!url) url = window.location.href;
    name = name.replace(/[\[\]]/g, '\\$&');
    var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
        results = regex.exec(url);
    if (!results) return null;
    if (!results[2]) return '';
    return decodeURIComponent(results[2].replace(/\+/g, ' '));
}
