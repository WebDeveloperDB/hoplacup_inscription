<?php
/**
 * Page de Gestion des Logos - Back-office WordPress
 * Fichier: page-gestion-logos.php ou intégration dans votre plugin
 */

// Vérification des permissions
if (!current_user_can('hoplacup_administrateur')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<main id="gestion-logos-container" class="logos-container">
    <div class="logos-header">
        <h1>🎨 Gestion des Logos</h1>
        <button class="btn btn-primary" id="btn-add-logo">
            <span>➕</span> Ajouter un Logo
        </button>
    </div>

    <!-- Filtres -->
    <div class="filters">
        <label for="filter-type">Filtrer par type :</label>
        <select id="filter-type">
            <option value="">Tous les types</option>
            <option value="institutionnel">Institutionnel</option>
            <option value="sponsor">Sponsor</option>
        </select>
        
        <button class="btn btn-success" id="btn-refresh">
            <span>🔄</span> Actualiser
        </button>
    </div>

    <!-- Zone de chargement -->
    <div class="loading" id="loading">
        <div class="loading-spinner"></div>
        <p>Chargement en cours...</p>
    </div>

    <!-- Grille des logos -->
    <div class="logos-grid" id="logos-grid">
        <!-- Les logos seront insérés ici via AJAX -->
    </div>

    <!-- État vide -->
    <div class="empty-state" id="empty-state" style="display: none;">
        <h3>📋 Aucun logo trouvé</h3>
        <p>Commencez par ajouter votre premier logo en cliquant sur le bouton "Ajouter un Logo".</p>
    </div>
</main>

<script>
    // --- CONFIGURATION GLOBALE SWEETALERT2 ---
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        },
        customClass: {
            popup: 'swal2-toast-custom'
        }
    });

    // Configuration globale pour les modales
    Swal.mixin({
        customClass: {
            popup: 'swal2-popup-custom',
            confirmButton: 'swal2-confirm-custom',
            cancelButton: 'swal2-cancel-custom'
        },
        buttonsStyling: false
    });

    function showNotification(message, type = 'info') {
        const iconMap = {
            'success': '✅',
            'error': '❌',
            'warning': '⚠️',
            'info': 'ℹ️'
        };
        
        Toast.fire({
            icon: type,
            title: `${iconMap[type] || 'ℹ️'} ${message}`
        });
    }

    jQuery(document).ready(function($) {

        // Variables globales
        let isEditing = false;
        let currentLogoId = null;

        // Chargement initial des logos
        loadLogos();

        // Événements
        $('#btn-add-logo').on('click', () => openSwalForm('add'));
        $('#btn-refresh').on('click', loadLogos);
        $('#filter-type').on('change', loadLogos);

        /**
         * Chargement des logos via AJAX
         */
        function loadLogos() {
            showLoading(true);
            const filterType = $('#filter-type').val();

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_logos',
                    nonce: '<?php echo wp_create_nonce("logos_nonce"); ?>',
                    filter_type: filterType
                },
                success: function(response) {
                    showLoading(false);
                    if (response.success) {
                        displayLogos(response.data);
                    } else {
                        showNotification(response.data || 'Erreur lors du chargement', 'error');
                    }
                },
                error: function() {
                    showLoading(false);
                    showNotification('Erreur de connexion', 'error');
                }
            });
        }

        /**
         * Affichage des logos dans la grille
         */
        function displayLogos(logos) {
            const grid = $('#logos-grid');
            const emptyState = $('#empty-state');

            if (!logos || logos.length === 0) {
                grid.empty();
                emptyState.show();
                return;
            }

            emptyState.hide();

            let html = '';
            logos.forEach(function(logo, index) {
                const typeClass = `type-${logo.type}`;
                const imageUrl = logo.fichier.startsWith('http') ? logo.fichier : '<?php echo home_url(); ?>/' + logo.fichier;
                
                // Gestion du lien - si présent, on entoure l'image d'un lien
                const imageHtml = logo.lien 
                    ? `<a href="${logo.lien}" target="_blank" rel="noopener noreferrer" title="Visiter ${logo.nom}">
                        <img src="${imageUrl}" alt="${logo.nom}" class="logo-preview logo-clickable"
                                onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE4MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjJmNGY2Ii8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iI2E1YTlhMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlIG5vbiBkaXNwb25pYmxlPC90ZXh0Pjwvc3ZnPg=='">
                    </a>`
                    : `<img src="${imageUrl}" alt="${logo.nom}" class="logo-preview"
                        onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjE4MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjJmNGY2Ii8+PHRleHQgeD0iNTAlIiB5PSI1MCUiIGZvbnQtZmFtaWx5PSJBcmlhbCwgc2Fucy1zZXJpZiIgZm9udC1zaXplPSIxNCIgZmlsbD0iI2E1YTlhMyIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZHk9Ii4zZW0iPkltYWdlIG5vbiBkaXNwb25pYmxlPC90ZXh0Pjwvc3ZnPg=='">`;

                html += `
                    <div class="logo-card" data-id="${logo.ID}" style="animation-delay: ${index * 0.1}s">
                        ${imageHtml}
                        <div class="logo-info">
                            <h4>${logo.nom}</h4>
                            <span class="logo-type ${typeClass}">${logo.type}</span>
                            ${logo.lien ? `<p><small>🔗 <a href="${logo.lien}" target="_blank" rel="noopener noreferrer">${logo.lien.length > 30 ? logo.lien.substring(0, 30) + '...' : logo.lien}</a></small></p>` : ''}
                            <p><small>📅 Ajouté le ${formatDate(logo.date_ajout)}</small></p>
                            ${logo.ordre_affichage > 0 ? `<p><small>🔢 Ordre: ${logo.ordre_affichage}</small></p>` : ''}
                        </div>
                        <div class="logo-actions">
                            <button class="btn btn-warning btn-edit" data-id="${logo.ID}">
                                <span>✏️</span> Modifier
                            </button>
                            ${!['1', '2', '3'].includes(logo.ID) ? `
                            <button class="btn btn-danger btn-delete" data-id="${logo.ID}">
                                <span>🗑️</span> Supprimer
                            </button>` : ''}
                        </div>
                    </div>
                `;
            });

            grid.html(html);

            // Attacher les événements aux nouveaux boutons
            $('.btn-edit').off('click').on('click', function() {
                const logoId = $(this).data('id');
                loadLogoForEdit(logoId);
            });

            $('.btn-delete').off('click').on('click', function() {
                const logoId = $(this).data('id');
                confirmDeleteLogo(logoId);
            });
        }

        /**
         * Ouvre une Swal pour ajouter ou modifier un logo
         * mode = 'add' ou 'edit'
         */
        function openSwalForm(mode, data = {}) {
            isEditing = (mode === 'edit');
            currentLogoId = isEditing ? data.ID : null;

            // Contenu HTML du formulaire Swal avec le champ lien caché par défaut
            const htmlForm = `
                <form id="swal-logo-form" enctype="multipart/form-data">
                    <input type="hidden" id="swal-logo-id" name="logo_id" value="${isEditing ? data.ID : ''}">
                    
                    <div class="swal-form-group">
                        <label for="swal-logo-nom" class="swal-form-label">Nom du Logo *</label>
                        <input type="text" id="swal-logo-nom" name="nom" required
                            class="swal-form-input"
                            value="${isEditing ? data.nom : ''}"
                            placeholder="Entrez le nom du logo">
                    </div>
                    
                    <div class="swal-form-group">
                        <label for="swal-logo-type" class="swal-form-label">Type *</label>
                        <select id="swal-logo-type" name="type" required class="swal-form-select">
                            <option value="">Sélectionner un type</option>
                            <option value="institutionnel" ${isEditing && data.type === 'institutionnel' ? 'selected' : ''}>
                                🏛️ Institutionnel
                            </option>
                            <option value="sponsor" ${isEditing && data.type === 'sponsor' ? 'selected' : ''}>
                                🤝 Sponsor
                            </option>
                        </select>
                    </div>
                    
                    <div class="swal-form-group" id="swal-logo-lien-group" style="display: none;">
                        <label for="swal-logo-lien" class="swal-form-label">Lien (optionnel)</label>
                        <input type="url" id="swal-logo-lien" name="lien"
                            class="swal-form-input"
                            value="${isEditing && data.lien ? data.lien : ''}"
                            placeholder="https://exemple.com">
                        <div class="swal-form-help">🔗 Si renseigné, cliquer sur le logo redirigera vers ce lien</div>
                    </div>
                    
                    <div class="swal-form-group">
                        <label for="swal-logo-fichier" class="swal-form-label">
                            Fichier Image ${isEditing ? '(laisser vide pour conserver l’image actuelle)' : '*'}
                        </label>
                        <input type="file" id="swal-logo-fichier" name="fichier" accept="image/*"
                            ${isEditing ? '' : 'required'}
                            class="swal-form-input">
                        <div class="swal-form-help">Formats acceptés : JPG, PNG, GIF, SVG (max 5MB)</div>
                    </div>
                    
                    ${isEditing && data.fichier
                        ? `<div class="swal-form-group">
                            <label class="swal-form-label">Image actuelle :</label>
                            <img src="${data.fichier.startsWith('http') ? data.fichier : '<?php echo home_url(); ?>/' + data.fichier}"
                                alt="Image actuelle" class="swal-current-image">
                        </div>`
                        : ''}
                    
                    <div class="swal-form-group">
                        <label for="swal-logo-ordre" class="swal-form-label">Ordre d'affichage</label>
                        <input type="number" id="swal-logo-ordre" name="ordre_affichage" min="0" 
                            value="${isEditing ? data.ordre_affichage : 0}"
                            class="swal-form-input"
                            placeholder="0 = pas d'ordre spécifique">
                        <div class="swal-form-help">Plus le nombre est petit, plus le logo apparaîtra en premier</div>
                    </div>
                </form>
            `;

            Swal.fire({
                title: isEditing ? '✏️ Modifier le Logo' : '➕ Ajouter un Logo',
                html: htmlForm,
                showCancelButton: true,
                confirmButtonText: isEditing ? '💾 Mettre à jour' : '➕ Ajouter',
                cancelButtonText: '❌ Annuler',
                focusConfirm: false,
                width: '600px',
                customClass: {
                    popup: 'swal2-popup-custom',
                    confirmButton: 'btn btn-primary',
                    cancelButton: 'btn btn-secondary'
                },
                buttonsStyling: false,
                didOpen: () => {
                    const selectType = Swal.getPopup().querySelector('#swal-logo-type');
                    const lienGroup  = Swal.getPopup().querySelector('#swal-logo-lien-group');

                    // Affichage initial si on édite et que c'est institutionnel
                    if (selectType.value === 'institutionnel') {
                        lienGroup.style.display = 'block';
                    }

                    // Au changement de sélection, on affiche ou cache
                    selectType.addEventListener('change', () => {
                        lienGroup.style.display = selectType.value === 'institutionnel' ? 'block' : 'none';
                    });
                },
                preConfirm: () => {
                    const nom     = $('#swal-logo-nom').val().trim();
                    const type    = $('#swal-logo-type').val();
                    const lien    = $('#swal-logo-lien').val().trim();
                    const ordre   = $('#swal-logo-ordre').val() || 0;
                    const fichier = $('#swal-logo-fichier')[0].files[0];

                    if (!nom) {
                        Swal.showValidationMessage('❌ Le nom du logo est requis.');
                        return false;
                    }
                    if (!type) {
                        Swal.showValidationMessage('❌ Le type du logo est requis.');
                        return false;
                    }
                    if (!isEditing && !fichier) {
                        Swal.showValidationMessage('❌ Le fichier image est requis.');
                        return false;
                    }
                    if (fichier && fichier.size > 5 * 1024 * 1024) {
                        Swal.showValidationMessage('❌ Le fichier ne doit pas dépasser 5 MB.');
                        return false;
                    }
                    if (type === 'institutionnel' && lien && !isValidUrl(lien)) {
                        Swal.showValidationMessage('❌ Le lien doit être une URL valide (ex: https://exemple.com).');
                        return false;
                    }

                    return {
                        nom: nom,
                        type: type,
                        lien: type === 'institutionnel' ? (lien || null) : null,
                        ordre_affichage: ordre,
                        fichier: fichier || null
                    };
                }
            }).then((result) => {
                if (result.isConfirmed && result.value) {
                    submitLogoForm(result.value);
                }
            });
        }




        function isValidUrl(string) {
            try {
                new URL(string);
                return true;
            } catch (_) {
                return false;
            }
        }


        /**
         * Charge les données d'un logo existant pour pré-remplir le Swal
         */
        function loadLogoForEdit(logoId) {
            Swal.fire({
                title: 'Chargement...',
                html: 'Récupération des données du logo...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading()
                }
            });

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_logo_by_id',
                    nonce: '<?php echo wp_create_nonce("logos_nonce"); ?>',
                    logo_id: logoId
                },
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        // Ouvre le Swal en mode édition avec les données reçues
                        openSwalForm('edit', response.data);
                    } else {
                        showNotification('Erreur lors du chargement du logo', 'error');
                    }
                },
                error: function() {
                    Swal.close();
                    showNotification('Erreur de connexion', 'error');
                }
            });
        }

        /**
         * Envoie les données (ajout ou mise à jour) au serveur via AJAX
         */
        function submitLogoForm(formValues) {
            const formData = new FormData();
            const actionName = isEditing ? 'update_logo' : 'add_logo';

            formData.append('action', actionName);
            formData.append('nonce', '<?php echo wp_create_nonce("logos_nonce"); ?>');

            if (isEditing) {
                formData.append('logo_id', currentLogoId);
            }
            formData.append('nom', formValues.nom);
            formData.append('type', formValues.type);
            formData.append('ordre_affichage', formValues.ordre_affichage);

            if (formValues.fichier) {
                formData.append('fichier', formValues.fichier);
            }

            formData.append('lien', formValues.lien || '');

            // Modal de progression
            Swal.fire({
                title: isEditing ? '💾 Mise à jour en cours...' : '➕ Ajout en cours...',
                html: `
                    <div style="text-align: center;">
                        <div class="loading-spinner" style="margin: 20px auto;"></div>
                        <p>Veuillez patienter pendant l'enregistrement...</p>
                    </div>
                `,
                allowOutsideClick: false,
                showConfirmButton: false,
                customClass: {
                    popup: 'swal2-popup-custom'
                }
            });

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        showNotification(response.data, 'success');
                        loadLogos();
                        
                        // Animation de succès
                        Swal.fire({
                            icon: 'success',
                            title: '🎉 Succès !',
                            text: response.data,
                            timer: 2000,
                            showConfirmButton: false,
                            customClass: {
                                popup: 'swal2-popup-custom'
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '❌ Erreur',
                            text: response.data || 'Erreur lors de l\'enregistrement',
                            customClass: {
                                popup: 'swal2-popup-custom',
                                confirmButton: 'btn btn-primary'
                            },
                            buttonsStyling: false
                        });
                    }
                },
                error: function() {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        title: '🔌 Erreur de connexion',
                        text: 'Impossible de contacter le serveur. Veuillez réessayer.',
                        customClass: {
                            popup: 'swal2-popup-custom',
                            confirmButton: 'btn btn-primary'
                        },
                        buttonsStyling: false
                    });
                }
            });
        }

        /**
         * Confirmation avant suppression d'un logo
         */
        function confirmDeleteLogo(logoId) {
            Swal.fire({
                title: '🗑️ Confirmer la suppression',
                html: `
                    <div style="text-align: center; padding: 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">⚠️</div>
                        <p style="font-size: 16px; color: #6e7c87;">Êtes-vous sûr de vouloir supprimer ce logo ?</p>
                        <p style="font-size: 14px; color: #ff5a5f; font-weight: 500;">Cette action est définitive et irréversible !</p>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '🗑️ Oui, supprimer',
                cancelButtonText: '❌ Annuler',
                reverseButtons: true,
                customClass: {
                    popup: 'swal2-popup-custom',
                    confirmButton: 'btn btn-danger',
                    cancelButton: 'btn btn-secondary'
                },
                buttonsStyling: false,
                focusCancel: true
            }).then((result) => {
                if (result.isConfirmed) {
                    deleteLogo(logoId);
                }
            });
        }

        /**
         * Supprime un logo via AJAX
         */
        function deleteLogo(logoId) {
            // Modal de progression pour la suppression
            Swal.fire({
                title: '🗑️ Suppression en cours...',
                html: `
                    <div style="text-align: center;">
                        <div class="loading-spinner" style="margin: 20px auto;"></div>
                        <p>Suppression du logo en cours...</p>
                    </div>
                `,
                allowOutsideClick: false,
                showConfirmButton: false,
                customClass: {
                    popup: 'swal2-popup-custom'
                }
            });

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'delete_logo',
                    nonce: '<?php echo wp_create_nonce("logos_nonce"); ?>',
                    logo_id: logoId
                },
                success: function(response) {
                    Swal.close();
                    if (response.success) {
                        showNotification('Logo supprimé avec succès', 'success');
                        loadLogos();
                        
                        // Animation de succès pour la suppression
                        Swal.fire({
                            icon: 'success',
                            title: '✅ Supprimé !',
                            text: 'Le logo a été supprimé avec succès.',
                            timer: 2000,
                            showConfirmButton: false,
                            customClass: {
                                popup: 'swal2-popup-custom'
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '❌ Erreur',
                            text: response.data || 'Erreur lors de la suppression',
                            customClass: {
                                popup: 'swal2-popup-custom',
                                confirmButton: 'btn btn-primary'
                            },
                            buttonsStyling: false
                        });
                    }
                },
                error: function() {
                    Swal.close();
                    Swal.fire({
                        icon: 'error',
                        title: '🔌 Erreur de connexion',
                        text: 'Impossible de contacter le serveur pour la suppression.',
                        customClass: {
                            popup: 'swal2-popup-custom',
                            confirmButton: 'btn btn-primary'
                        },
                        buttonsStyling: false
                    });
                }
            });
        }

        /**
         * Affiche ou masque l'écran de loading
         */
        function showLoading(show) {
            if (show) {
                $('#loading').show();
                $('#logos-grid').hide();
                $('#empty-state').hide();
            } else {
                $('#loading').hide();
                $('#logos-grid').show();
            }
        }

        /**
         * Formate une date au format français
         */
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('fr-FR', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        // Gestion des raccourcis clavier
        $(document).on('keydown', function(e) {
            // Ctrl/Cmd + N pour nouveau logo
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                $('#btn-add-logo').click();
            }
            // F5 pour actualiser
            if (e.key === 'F5') {
                e.preventDefault();
                loadLogos();
            }
        });

        // Effet de survol sur les cartes
        $(document).on('mouseenter', '.logo-card', function() {
            $(this).css('transform', 'translateY(-4px) scale(1.02)');
        }).on('mouseleave', '.logo-card', function() {
            $(this).css('transform', 'translateY(0) scale(1)');
        });

        // Message de bienvenue si c'est la première visite
        if (localStorage.getItem('logos_first_visit') !== 'false') {
            setTimeout(() => {
                Swal.fire({
                    title: '👋 Bienvenue !',
                    html: `
                        <div style="text-align: center; padding: 20px;">
                            <p style="margin-bottom: 15px;">Bienvenue dans la gestion des logos !</p>
                            <p style="color: #6e7c87; font-size: 14px;">
                                🖱️ <strong>Raccourcis utiles :</strong><br>
                                • <kbd>Ctrl + N</kbd> : Nouveau logo<br>
                                • <kbd>F5</kbd> : Actualiser la liste
                            </p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: '🚀 Commencer',
                    customClass: {
                        popup: 'swal2-popup-custom',
                        confirmButton: 'btn btn-primary'
                    },
                    buttonsStyling: false
                });
                localStorage.setItem('logos_first_visit', 'false');
            }, 1000);
        }
    });

    // Styles CSS additionnels pour les animations et améliorations
    const additionalStyles = `
        <style>
            .btn-secondary {
                background: var(--gray-medium);
                color: white;
                box-shadow: var(--shadow);
            }

            .btn-secondary:hover {
                background: var(--gray);
                box-shadow: var(--shadow-hover);
                transform: translateY(-1px);
            }

            kbd {
                background: var(--gray-light);
                border: 1px solid var(--border-color);
                border-radius: 4px;
                padding: 2px 6px;
                font-family: monospace;
                font-size: 12px;
                color: var(--gray-dark);
            }

            .swal2-toast-custom {
                font-family: var(--font-family) !important;
            }

            .logo-card {
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            }

            .logo-preview {
                transition: all 0.3s ease !important;
            }

            .logo-preview:hover {
                transform: scale(1.05);
            }

            /* Animation pour le chargement */
            .loading {
                background: white;
                border: 1px solid var(--border-color);
            }

            /* Amélioration des toasts */
            .swal2-toast .swal2-title {
                font-size: 14px !important;
                font-weight: 500 !important;
            }

            /* Responsive pour les petits écrans */
            @media (max-width: 480px) {
                .swal2-popup {
                    width: 95% !important;
                }
                
                .swal-form-group {
                    margin-bottom: var(--spacing-md);
                }
            }
        </style>
    `;

    // Injection des styles additionnels
    document.head.insertAdjacentHTML('beforeend', additionalStyles);
</script>
