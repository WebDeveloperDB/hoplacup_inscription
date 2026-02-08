<?php
if (!current_user_can('hoplacup_administrateur')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}
?>
<div class="container">
<div class="header">
    <h1>Gestion des clubs</h1>
    <div>
        <button id="openCreateClubModal" type="button" class="btn btn-primary" title="Créer un club"><i class="fa-regular fa-square-plus"></i> Créer un club</button>
        <button id="openCreateTeamModal" class="btn btn-primary"><i class="fa-regular fa-square-plus"></i> Ajouter une équipe</button>
    </div>
</div>

<div class="club-filter">
    <div class="filter-item">
        <label for="filter-name">Nom du club :</label>
        <div class="filter-field">
            <input type="text" id="filter-name" placeholder="Filtrer par nom...">
            <button type="button" class="reset-button" onclick="resetField('filter-name')"><i class="fa-solid fa-trash"></i></button>
        </div>
    </div>

    <div class="filter-item">
        <label for="filter-city">Ville :</label>
        <div class="filter-field">
            <input type="text" id="filter-city" placeholder="Filtrer par ville...">
            <button type="button" class="reset-button" onclick="resetField('filter-city')"><i class="fa-solid fa-trash"></i></button>
        </div>
    </div>

    <div class="filter-item">
        <label for="filter-country">Pays :</label>
        <div class="filter-field">
            <input type="text" id="filter-country" placeholder="Filtrer par pays...">
            <button type="button" class="reset-button" onclick="resetField('filter-country')"><i class="fa-solid fa-trash"></i></button>
        </div>
    </div>
</div>

<div class="wrap">
    <div class="clubs-list" id="clubs-container">
        <!-- Les clubs seront chargés dynamiquement ici -->
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    window.allClubs = [];
    window.allDivisions = [];

    loadClubs();
    loadDivisions();

    function showToast(message, type = 'success') {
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
        Toast.fire({ icon: type, title: message });
    }

    function loadClubs() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'get_clubs' },
            success: function(response) {
                if (response.success) {
                    window.allClubs = response.data.clubs;
                    displayClubs(window.allClubs);
                } else {
                    showToast('Impossible de charger les clubs', 'error');
                }
            },
            error: function() {
                showToast('Erreur de connexion', 'error');
            }
        });
    }

    function loadDivisions() {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'get_all_divisions' },
            success: function(response) {
                window.allDivisions = response.success ? response.data : [];
            },
            error: function() {
                window.allDivisions = [];
            }
        });
    }

    function displayClubs(clubs) {
        const container = $('#clubs-container');
        container.empty();

        if (clubs.length === 0) {
            container.html('<p>Aucun club trouvé.</p>');
            return;
        }

        const clubsHtml = clubs.map(club => {
            const logoUrl = club.Logo || 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
            return `
                <div class="club-link" data-club-id="${club.ID}">
                    <div class="club-item">
                        <div class="club-info">
                            <div class="club-name">${escapeHtml(club.Nom)}</div>
                            <div class="club-logo">
                                <img src="${logoUrl}" alt="Image du club" class="club-image" />
                            </div>
                        </div>
                        <div class="club-actions">
                            <button class="btn btn-sm btn-edit" data-club-id="${club.ID}" data-action="edit" title="Modifier">
                                <i class="fa-solid fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-delete" data-club-id="${club.ID}" data-action="delete" title="Supprimer">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        container.html(clubsHtml);
    }

    function filterClubs() {
        const nameFilter = $('#filter-name').val().toLowerCase();
        const cityFilter = $('#filter-city').val().toLowerCase();
        const countryFilter = $('#filter-country').val().toLowerCase();

        const filteredClubs = window.allClubs.filter(club => {
            return (!nameFilter || club.Nom.toLowerCase().includes(nameFilter)) &&
                   (!cityFilter || (club.Ville && club.Ville.toLowerCase().includes(cityFilter))) &&
                   (!countryFilter || (club.Pays && club.Pays.toLowerCase().includes(countryFilter)));
        });

        displayClubs(filteredClubs);
    }

    $('#filter-name, #filter-city, #filter-country').on('input keypress', function(e) {
        if (e.type === 'input' || e.which === 13) {
            if (e.which === 13) e.preventDefault();
            filterClubs();
        }
    });

    window.resetField = function(fieldId) {
        $('#' + fieldId).val('').trigger('input');
    };

    // Fonction pour créer la zone de drop améliorée
    function createLogoDropZone(inputId, currentLogoUrl = null) {
    const previewHtml = currentLogoUrl ? 
        `<img src="${currentLogoUrl}" alt="Logo actuel" style="max-width: 80px; max-height: 80px; border-radius: 5px; margin-bottom: 10px;">
         <div style="font-size: 12px; color: #666; margin-bottom: 10px;">Logo actuel</div>` : '';
    return `
    <div class="logo-upload-container" style="border: 2px dashed #ddd; border-radius: 8px; padding: 12px; text-align: center; background: #fafafa; transition: all 0.3s ease; cursor: pointer;">
        <div class="logo-preview">
            ${previewHtml}
        </div>
        <div class="upload-icon" style="font-size: 48px; color: #ccc;">
            <i class="fa-solid fa-cloud-arrow-up"></i>
        </div>
        <div class="upload-text" style="margin-bottom: 15px;">
            <strong>Glissez-déposez votre logo ici</strong><br>
            <span style="color: #666; font-size: 14px;">ou cliquez pour sélectionner un fichier</span>
        </div>
        <input type="file" id="${inputId}" accept="image/*" style="display: none;">
        <button type="button" class="select-file-btn" style="background: #007cba; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; font-size: 14px;">
            Sélectionner un fichier
        </button>
        <div style="margin-top: 10px; font-size: 12px; color: #666;">
            Formats acceptés : .jpg, .jpeg, .png, .gif, .webp<br>
            Taille maximale : 2 Mo
        </div>
    </div>
    `;
}

// Attach drag&drop and file selection handlers
function initializeDropZone(wrapperId, inputId) {
    const wrapper = document.getElementById(wrapperId);
    if (!wrapper) return console.error(`Wrapper #${wrapperId} introuvable`);
    const container = wrapper.querySelector('.logo-upload-container');
    const input = document.getElementById(inputId);
    const selectBtn = container.querySelector('.select-file-btn');
    const previewContainer = container.querySelector('.logo-preview');

    // Highlight on drag over
    ['dragenter', 'dragover'].forEach(evt => {
        container.addEventListener(evt, e => {
            e.preventDefault(); e.stopPropagation();
            container.style.borderColor = '#007cba';
            container.style.backgroundColor = '#f0f8ff';
            container.style.transform = 'scale(1.02)';
        });
    });
    // Reset on drag leave / end
    ['dragleave', 'dragend', 'drop'].forEach(evt => {
        container.addEventListener(evt, e => {
            e.preventDefault(); e.stopPropagation();
            container.style.borderColor = '#ddd';
            container.style.backgroundColor = '#fafafa';
            container.style.transform = 'scale(1)';
        });
    });
    // Handle dropped files
    container.addEventListener('drop', e => {
        const files = e.dataTransfer.files;
        if (files.length) handleFileSelection(files[0], input, container);
    });
    // Click to open file dialog
    [container, selectBtn].forEach(el => {
        el.addEventListener('click', e => {
            e.stopPropagation();
            input.click();
        });
    });
    // File input change
    input.addEventListener('change', () => {
        if (input.files.length) handleFileSelection(input.files[0], input, container);
    });
}

// Handle selection, preview, validation
function handleFileSelection(file, input, container) {
    const allowed = ['image/jpeg','image/jpg','image/png','image/gif','image/webp'];
    if (!allowed.includes(file.type)) return showToast('Type non supporté. JPG, PNG, GIF, WEBP seulement.', 'error');
    if (file.size > 2 * 1024 * 1024) return showToast('Fichier trop volumineux (max 2 Mo).', 'error');

    const reader = new FileReader();
    reader.onload = e => {
        const preview = container.querySelector('.logo-preview');
        preview.innerHTML = `
            <img src="${e.target.result}" alt="Aperçu logo" style="max-width:100px;max-height:100px;border-radius:5px;margin-bottom:10px;border:2px solid #007cba;">
            <div style="font-size:12px;color:#007cba;font-weight:bold;">Nouveau logo sélectionné</div>
            <div style="font-size:11px;color:#666;">${file.name} (${(file.size/1024).toFixed(1)} Ko)</div>
        `;
        // Remove existing remove button if any
        const existing = preview.querySelector('.remove-file-btn');
        if (existing) existing.remove();
        // Add remove button
        const rm = document.createElement('button');
        rm.type = 'button';
        rm.className = 'remove-file-btn';
        rm.innerHTML = '<i class="fa-solid fa-times"></i> Supprimer';
        Object.assign(rm.style, {background:'#dc3545',color:'#fff',border:'none',padding:'4px 8px',borderRadius:'3px',cursor:'pointer',fontSize:'11px',marginTop:'5px'});
        rm.addEventListener('click', () => {
            input.value = '';
            preview.innerHTML = '';
        });
        preview.appendChild(rm);
        // Store file on input for submission
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        input.files = dataTransfer.files;
    };
    reader.readAsDataURL(file);
}

    // Fonction modifiée pour créer un club avec drop zone
    $('#openCreateClubModal').off('click').on('click', function() {
        Swal.fire({
            title: 'Créer un nouveau club',
            html: `
                <div style="text-align: center;">
                    <div style="margin-bottom: 15px; display: flex; flex-direction: column; align-items: center;">
                        <label for="swal-nomClub" style="display: block; margin-bottom: 5px;">Nom du club *</label>
                        <input type="text" id="swal-nomClub" class="swal2-input" maxlength="30" required style="margin: 0;text-align: center;">
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-direction: row;">
                        <div style="margin-bottom: 15px; flex: 1; margin-right: 10px;">
                            <label for="swal-villeClub" style="display: block; margin-bottom: 5px;">Ville</label>
                            <input type="text" id="swal-villeClub" class="swal2-input" maxlength="30" style="margin: 0; text-align: center;">
                        </div>
                        <div style="margin-bottom: 15px; flex: 1; margin-left: 10px;">
                            <label for="swal-paysClub" style="display: block; margin-bottom: 5px;">Pays</label>
                            <select id="swal-paysClub" class="swal2-select" style="margin: 0;">
                            <option value="">Sélectionner un pays</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 15px;">
                        <label for="swal-contactClub" style="display: block; margin-bottom: 5px;">Contacts</label>
                        <textarea id="swal-contactClub" class="swal2-textarea" maxlength="500" placeholder="Entrez plusieurs contacts ici, un par ligne..." style="margin: 0;text-align: center;"></textarea>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px;">Logo du club</label>
                        <div id="logo-create-container">
                            ${createLogoDropZone('swal-logoClub')}
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Créer',
            cancelButtonText: 'Annuler',
            width: 600,
            didOpen: function() {
                fetchCountries(document.getElementById('swal-paysClub'));
                initializeDropZone('logo-create-container', 'swal-logoClub');
            },
            preConfirm: function() {
                const nom = $('#swal-nomClub').val().trim();
                if (!nom) {
                    Swal.showValidationMessage('Le nom du club est requis');
                    return false;
                }

                const formData = new FormData();
                formData.append('action', 'create_club');
                formData.append('nomClub', nom);
                formData.append('villeClub', $('#swal-villeClub').val().trim());
                formData.append('paysClub', $('#swal-paysClub').val());
                formData.append('contactClub', $('#swal-contactClub').val().trim());
                
                const logoFile = document.getElementById('swal-logoClub').files[0];
                if (logoFile) formData.append('logoClub', logoFile);

                return $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                });
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                if (result.value.success) {
                    showToast('Club créé avec succès!');
                    loadClubs();
                } else {
                    showToast(result.value.data?.message || 'Erreur lors de la création', 'error');
                }
            }
        });
    });

    $('#openCreateTeamModal').on('click', function() {
        if (allClubs.length === 0) {
            showToast('Aucun club disponible. Créez d\'abord un club.', 'warning');
            return;
        }

        const clubOptions = allClubs.map(club => `<option value="${club.ID}">${escapeHtml(club.Nom)}</option>`).join('');
        const divisionOptions = '<option value="">Pas de division</option>' + 
            allDivisions.map(division => `<option value="${division.ID}">${escapeHtml(division.Division)}</option>`).join('');

        Swal.fire({
            title: 'Créer une nouvelle équipe',
            html: `
                <div style="text-align: left;">
                    <div style="margin-bottom: 15px;">
                        <label for="swal-nomEquipe" style="display: block; margin-bottom: 5px;">Nom de l'équipe *</label>
                        <input type="text" id="swal-nomEquipe" class="swal2-input" maxlength="30" required style="margin: 0;">
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label for="swal-clubId" style="display: block; margin-bottom: 5px;">Club *</label>
                        <select id="swal-clubId" class="swal2-select" required style="margin: 0;">
                            ${clubOptions}
                        </select>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label for="swal-divisionId" style="display: block; margin-bottom: 5px;">Division</label>
                        <select id="swal-divisionId" class="swal2-select" style="margin: 0;">
                            ${divisionOptions}
                        </select>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Créer',
            cancelButtonText: 'Annuler',
            preConfirm: function() {
                const nom = $('#swal-nomEquipe').val().trim();
                const clubId = $('#swal-clubId').val();
                
                if (!nom || !clubId) {
                    Swal.showValidationMessage('Le nom et le club sont requis');
                    return false;
                }

                return $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'create_equipe',
                        nomEquipe: nom,
                        clubId: clubId,
                        divisionId: $('#swal-divisionId').val() || 0
                    }
                });
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                if (result.value.success) {
                    showToast('Équipe créée avec succès!');
                } else {
                    showToast(result.value.data?.message || 'Erreur lors de la création', 'error');
                }
            }
        });
    });

    function editClub(clubId) {
        const club = window.allClubs.find(c => c.ID == clubId);
        if (!club) return;

        Swal.fire({
            title: 'Modifier le club',
            html: `
                <div style="text-align: center;">
                <div style="margin-bottom: 15px; display: flex; flex-direction: column; align-items: center;">
                    <label for="swal-edit-nomClub" style="display: block; margin-bottom: 5px;">Nom du club *</label>
                    <input type="text" id="swal-edit-nomClub" class="swal2-input" maxlength="30" value="${escapeHtml(club.Nom)}" style="margin: 0; text-align: center;">
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-direction: row; margin-bottom: 15px;">
                    <div style="flex: 1; margin-right: 10px;">
                        <label for="swal-edit-villeClub" style="display: block; margin-bottom: 5px;">Ville</label>
                        <input type="text" id="swal-edit-villeClub" class="swal2-input" maxlength="30" value="${escapeHtml(club.Ville || '')}" style="margin: 0; text-align: center;">
                    </div>
                    <div style="flex: 1; margin-left: 10px;">
                        <label for="swal-edit-paysClub" style="display: block; margin-bottom: 5px;">Pays</label>
                        <select id="swal-edit-paysClub" class="swal2-select" style="margin: 0;">
                            <option value="">Sélectionner un pays</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom: 15px;">
                    <label for="swal-edit-contactClub" style="display: block; margin-bottom: 5px;">Contacts</label>
                    <textarea id="swal-edit-contactClub" class="swal2-textarea" maxlength="500" placeholder="Entrez plusieurs contacts ici, un par ligne..." style="margin: 0; text-align: center;">${escapeHtml(club.Contact || '')}</textarea>
                </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px;">Logo du club</label>
                        <div id="logo-edit-container">
                            ${createLogoDropZone('swal-edit-logoClub', club.Logo)}
                        </div>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Modifier',
            cancelButtonText: 'Annuler',
            width: 600,
            didOpen: function() {
                fetchCountries(document.getElementById('swal-edit-paysClub'));
                setTimeout(() => $('#swal-edit-paysClub').val(club.Pays || ''), 100);
                initializeDropZone('logo-edit-container', 'swal-edit-logoClub');
            },
            preConfirm: function() {
                const nom = $('#swal-edit-nomClub').val().trim();
                if (!nom) {
                    Swal.showValidationMessage('Le nom du club est requis');
                    return false;
                }

                const formData = new FormData();
                formData.append('action', 'update_club');
                formData.append('id', clubId);
                formData.append('nomClub', nom);
                formData.append('villeClub', $('#swal-edit-villeClub').val().trim());
                formData.append('paysClub', $('#swal-edit-paysClub').val());
                formData.append('contactClub', $('#swal-edit-contactClub').val().trim());
                
                const logoFile = document.getElementById('swal-edit-logoClub').files[0];
                if (logoFile) formData.append('logoClub', logoFile);

                return $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false
                });
            }
        }).then(function(result) {
            if (result.isConfirmed) {
                if (result.value.success) {
                    showToast('Club modifié avec succès!');
                    loadClubs();
                } else {
                    showToast(result.value.data?.message || 'Erreur lors de la modification', 'error');
                }
            }
        });
    }

    function deleteClub(clubId) {
        const club = window.allClubs.find(c => c.ID == clubId);
        if (!club) return;

        Swal.fire({
            title: 'Confirmer la suppression',
            text: `Êtes-vous sûr de vouloir supprimer le club "${club.Nom}" ?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: { action: 'delete_club', id: clubId },
                    success: function(response) {
                        if (response.success) {
                            showToast('Club supprimé avec succès!');
                            loadClubs();
                            $('#teams-container').empty();
                        } else {
                            showToast(response.data?.message || 'Erreur lors de la suppression', 'error');
                        }
                    },
                    error: function() {
                        showToast('Erreur de connexion', 'error');
                    }
                });
            }
        });
    }

    $(document).on('click', '.club-actions .btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        const clubId = $(this).data('club-id');
        const action = $(this).data('action');
        
        if (action === 'edit') {
            editClub(clubId);
        } else if (action === 'delete') {
            deleteClub(clubId);
        }
    });

    $(document).on('click', '.club-link', function(e) {
        if ($(e.target).closest('.club-actions').length) return;
        
        const clubId = $(this).data('club-id');
        const club = window.allClubs.find(c => c.ID == clubId);
        openTeamsModal(clubId, club.Nom);
    });

    window.escapeHtml = function(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    };

    function fetchCountries(selectElement) {
        const countries = [
            { code: 'FR', name: 'France' }, { code: 'BE', name: 'Belgique' },
            { code: 'CH', name: 'Suisse' }, { code: 'DE', name: 'Allemagne' },
            { code: 'ES', name: 'Espagne' }, { code: 'IT', name: 'Italie' },
            { code: 'NL', name: 'Pays-Bas' }, { code: 'PT', name: 'Portugal' },
            { code: 'GB', name: 'Royaume-Uni' }, { code: 'LU', name: 'Luxembourg' },
            { code: 'AT', name: 'Autriche' }
        ];
        
        countries.forEach(country => {
            const option = document.createElement('option');
            option.value = country.code;
            option.textContent = country.name;
            selectElement.appendChild(option);
        });
    }

    if ($('#teams-container').length === 0) {
        $('.wrap').append('<div id="teams-container"></div>');
    }

    window.openTeamsModal = function(clubId, clubName) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'get_equipes', clubId: clubId },
            success: function(response) {
                if (response.success) {
                    showTeamsModal(clubId, clubName, response.data.equipes);
                } else {
                    showToast('Impossible de charger les équipes', 'error');
                }
            },
            error: function() {
                showToast('Erreur de connexion', 'error');
            }
        });
    };

    window.editTeamFromModal = function(teamId, clubId) {
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: { action: 'get_equipes', clubId: clubId },
            success: function(response) {
                if (response.success) {
                    const team = response.data.equipes.find(t => t.ID == teamId);
                    if (!team) {
                        showToast('Équipe non trouvée', 'error');
                        return;
                    }
                    
                    const clubName = allClubs.find(c => c.ID == clubId).Nom;
                    const divisionOptions = '<option value="">Pas de division</option>' +
                        allDivisions.map(division => {
                            const selected = division.ID == team.Divisions_id ? 'selected' : '';
                            return `<option value="${division.ID}" ${selected}>${escapeHtml(division.Division)}</option>`;
                        }).join('');

                    Swal.fire({
                        title: 'Modifier l\'équipe',
                        html: `
                            <div style="text-align: left;">
                                <div style="margin-bottom: 15px;">
                                    <label for="swal-nomEquipe" style="display: block; margin-bottom: 5px;">Nom de l'équipe *</label>
                                    <input type="text" id="swal-nomEquipe" class="swal2-input" maxlength="30" value="${escapeHtml(team.Nom)}" required style="margin: 0;">
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label for="swal-divisionId" style="display: block; margin-bottom: 5px;">Division</label>
                                    <select id="swal-divisionId" class="swal2-select" style="margin: 0;">
                                        ${divisionOptions}
                                    </select>
                                </div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Modifier',
                        cancelButtonText: 'Annuler',
                        preConfirm: function() {
                            const nom = $('#swal-nomEquipe').val().trim();
                            if (!nom) {
                                Swal.showValidationMessage('Le nom de l\'équipe est requis');
                                return false;
                            }

                            return $.ajax({
                                url: ajaxurl,
                                type: 'POST',
                                data: {
                                    action: 'update_equipe',
                                    id: teamId,
                                    nomEquipe: nom,
                                    clubId: clubId,
                                    divisionId: $('#swal-divisionId').val() || 0
                                }
                            });
                        }
                    }).then(function(result) {
                        if (result.isConfirmed && result.value?.success) {
                            showToast('Équipe modifiée avec succès!');
                            openTeamsModal(clubId, clubName);
                        } else if (result.isConfirmed) {
                            showToast(result.value?.data?.message || 'Erreur lors de la modification', 'error');
                        }
                    });
                } else {
                    showToast('Impossible de charger les données des équipes', 'error');
                }
            },
            error: function() {
                showToast('Erreur de connexion', 'error');
            }
        });
    };

    window.deleteTeamFromModal = function(teamId, clubId, clubName) {
        Swal.fire({
            title: 'Confirmer la suppression',
            text: 'Êtes-vous sûr de vouloir supprimer cette équipe ?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Oui, supprimer',
            cancelButtonText: 'Annuler'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: { action: 'delete_equipe', id: teamId },
                    success: function(response) {
                        if (response.success) {
                            showToast('Équipe supprimée avec succès!');
                            openTeamsModal(clubId, clubName);
                        } else {
                            showToast('Impossible de supprimer l\'équipe', 'error');
                        }
                    },
                    error: function() {
                        showToast('Erreur de connexion', 'error');
                    }
                });
            }
        });
    };

    window.showTeamsModal = function(clubId, clubName, teams) {
        let teamsHtml = '';
        
        if (teams.length === 0) {
            teamsHtml = '<p style="text-align: center; color: #666; margin: 20px 0;">Aucune équipe trouvée pour ce club.</p>';
        } else {
            teamsHtml = '<div class="teams-list" style="max-height: 300px; overflow-y: auto;">' +
                teams.map(team => {
                    const divisionName = team.Divisions_id && allDivisions.find(d => d.ID == team.Divisions_id) 
                        ? allDivisions.find(d => d.ID == team.Divisions_id).Division 
                        : 'Pas de division';
                    
                    return `
                        <div class="team-item" style="display: flex; justify-content: space-between; align-items: center; padding: 10px; border: 1px solid #ddd; margin-bottom: 5px; border-radius: 5px; background: #f9f9f9;">
                            <div class="team-info">
                                <strong>${escapeHtml(team.Nom)}</strong>
                                <br><small style="color: #666;">Division: ${escapeHtml(divisionName)}</small>
                            </div>
                            <div class="team-actions">
                                <button type="button" class="btn btn-sm btn-edit" onclick="editTeamFromModal(${team.ID}, ${clubId})" title="Modifier" style="margin-right: 5px;">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-delete" onclick="deleteTeamFromModal(${team.ID}, ${clubId}, '${escapeHtml(clubName)}')" title="Supprimer">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                }).join('') + '</div>';
        }
        
        Swal.fire({
            title: `Gestion des équipes - ${clubName}`,
            html: `
                <div style="text-align: left;">
                    <div style="margin-bottom: 15px; text-align: right;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="createTeamFromModal(${clubId}, '${escapeHtml(clubName)}')" style="background: var(--primary); color: white; border: none; padding: 8px 15px; border-radius: 3px; cursor: pointer;">
                            <i class="fa-regular fa-square-plus"></i> Ajouter une équipe
                        </button>
                    </div>
                    ${teamsHtml}
                </div>
            `,
            width: 600,
            showConfirmButton: false,
            showCancelButton: true,
            cancelButtonText: 'Fermer',
            customClass: { container: 'teams-modal-container' }
        });
    };

    window.createTeamFromModal = function(clubId, clubName) {
        const divisionOptions = '<option value="">Pas de division</option>' +
            allDivisions.map(division => `<option value="${division.ID}">${escapeHtml(division.Division)}</option>`).join('');

        Swal.fire({
            title: `Nouvelle équipe pour ${clubName}`,
            html: `
                <div style="text-align: left;">
                    <div style="margin-bottom: 15px;">
                        <label for="swal-nomEquipe" style="display: block; margin-bottom: 5px;">Nom de l'équipe *</label>
                        <input type="text" id="swal-nomEquipe" class="swal2-input" maxlength="30" required style="margin: 0;">
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label for="swal-divisionId" style="display: block; margin-bottom: 5px;">Division</label>
                        <select id="swal-divisionId" class="swal2-select" style="margin: 0;">
                            ${divisionOptions}
                        </select>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Créer',
            cancelButtonText: 'Annuler',
            preConfirm: function() {
                const nom = $('#swal-nomEquipe').val().trim();
                if (!nom) {
                    Swal.showValidationMessage('Le nom de l\'équipe est requis');
                    return false;
                }

                return $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'create_equipe',
                        nomEquipe: nom,
                        clubId: clubId,
                        divisionId: $('#swal-divisionId').val() || 0
                    }
                });
            }
        }).then(function(result) {
            if (result.isConfirmed && result.value?.success) {
                showToast('Équipe créée avec succès!');
                openTeamsModal(clubId, clubName);
            } else if (result.isConfirmed) {
                showToast(result.value?.data?.message || 'Erreur lors de la création', 'error');
            }
        });
    };
});

</script>