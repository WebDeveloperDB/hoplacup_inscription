<?php
$user_role = HoplaCup_Roles_Manager::get_user_hoplacup_role_type();
$is_gestionnaire = ($user_role === 'gestionnaire');

// Vérification des permissions avec la logique OR corrigée
if (!current_user_can('hoplacup_administrateur') && !current_user_can('hoplacup_gestionnaire')) {
    wp_die(__("Vous n'avez pas accès à cette page.", 'hoplacup'));
}
?>

<div class="wrap2">
    <div class="header">
        <h1 class="wp-heading-inline">Liste des Tournois</h1>
        <div>
            <?php if (!$is_gestionnaire) : ?>
                <button id="add-tournoi-btn" class="page-title-action">
                    Créer un tournoi
                </button>
            <?php endif;?>
            <button id="view-archived-tournois" class="page-title-action">
                Voir les archives
            </button>
        </div>
    </div>
    <hr class="wp-header-end">

    <!-- Actions en lot -->
    <div class="tablenav1 top">
        <div class="actions bulkactions">
            <select id="bulk-action-selector">
                <option value="-1">Actions groupées</option>
                <option value="delete">Supprimer</option>
                <option value="archive">Archiver</option>
            </select>
            <button id="bulk-action-btn" class="button action">Appliquer</button>
        </div>
    </div>

    <div class="table-wrapper">
        <table id="tournois-table" class="wp-list-table2 widefat fixed striped">
            <thead>
                <tr>
                    <td class="manage-column column-cb check-column">
                        <input id="cb-select-all" type="checkbox">
                    </td>
                    <th class="manage-column">ID</th>
                    <th class="manage-column">Nom</th>
                    <th class="manage-column">Équipes inscrites</th>
                    <th class="manage-column">Matchs prévus</th>
                    <th class="manage-column">Date début</th>
                    <th class="manage-column">Date fin</th>
                    <th class="manage-column">Statut</th>
                    <?php if ($user_role !== 'gestionnaire' ) : ?>
                    <th class="manage-column">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody id="tournois-tbody">
                <!-- Les tournois seront chargés ici via AJAX -->
            </tbody>
        </table>
    </div>

    <!-- Container pour les tournois archivés avec wrapper responsive -->
    <div id="archived-tournois-container" style="display: none; margin-top: 20px;">
        <h2>Tournois Archivés</h2>
        <div class="table-wrapper">
            <table id="archived-tournois-table" class="wp-list-table2 widefat fixed striped">
                <thead>
                    <tr>
                        <th class="manage-column">ID</th>
                        <th class="manage-column">Nom</th>
                        <th class="manage-column">Date début</th>
                        <th class="manage-column">Date fin</th>
                        <?php if ($user_role !== 'gestionnaire' ) : ?>
                        <th class="manage-column">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody id="archived-tournois-tbody">
                    <!-- Les tournois archivés seront chargés ici via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    const user_role = '<?php echo esc_js($user_role); ?>';
    // Charger les tournois au chargement de la page
    loadTournois();

    /**
     * Charger la liste des tournois
     */
    function loadTournois(archived = 0) {
        $.post(ajaxurl, {
            action: 'get_tournois',
            archived: archived
        })
        .done(function(response) {
            if (response.success) {
                const tbody = archived ? '#archived-tournois-tbody' : '#tournois-tbody';
                $(tbody).empty();
                
                if (response.data.tournois.length === 0) {
                    $(tbody).append('<tr><td colspan="' + (archived ? '5' : '8') + '" style="text-align: center;">Aucun tournoi trouvé</td></tr>');
                    return;
                }
                
                response.data.tournois.forEach(function(tournoi) {
                    if (archived) {
                        $(tbody).append(buildArchivedTournoiRow(tournoi));
                    } else {
                        $(tbody).append(buildTournoiRow(tournoi));
                    }
                });
            } else {
                showToast(response.data.message || response.data, 'error');
            }
        })
        .fail(function() {
            showToast('Erreur de communication avec le serveur', 'error');
        });
    }

    /**
     * Construire une ligne de tournoi
     */
    function buildTournoiRow(tournoi) {
        const publishedStatus = tournoi.Publie == 1 ? 
            '<span class="status-published"><span class="dashicons dashicons-yes-alt"></span> Publié</span>' : 
            '<span class="status-unpublished"><span class="dashicons dashicons-hidden"></span> Non publié</span>';
            
        const publishAction = tournoi.Publie == 1 ? 
            `<a href="#" class="unpublish-link" data-id="${tournoi.ID}">Dépublier</a>` :
            `<a href="#" class="publish-link" data-id="${tournoi.ID}">Publier</a>`;

        // Lien direct vers la page de tournoi
        let tournoiUrl = 'admin.php?page=hoplacup-v2-settings&view=tournois&subview=item&id=' + tournoi.ID;
        if (user_role === 'gestionnaire') {
            tournoiUrl += '&configstep=4';
        }

        return `
            <tr data-id="${tournoi.ID}">
                <th class="check-column" data-label="">
                    <input type="checkbox" name="tournoi[]" value="${tournoi.ID}">
                </th>
                <td data-label="ID">${tournoi.ID}</td>
                <td data-label="Nom"><strong><a href="${tournoiUrl}" class="tournoi-link">${tournoi.Nom}</a></strong></td>
                <td data-label="Équipes">${tournoi.nb_equipes}</td>
                <td data-label="Matchs">${tournoi.nb_matchs}</td>
                <td data-label="Début">${tournoi.Date_debut || '-'}</td>
                <td data-label="Fin">${tournoi.Date_fin || '-'}</td>
                <td data-label="Statut">${publishedStatus}</td>
                ` +
                `<?php if ($user_role !== 'gestionnaire') : ?>
                <td data-label="Actions">
                    <div class="action-links">
                        ${publishAction}
                        <span class="action-separator">|</span>
                        <a href="#" class="archive-link" data-id="${tournoi.ID}">Archiver</a>
                        <span class="action-separator">|</span>
                        <a href="#" class="delete-link" data-id="${tournoi.ID}">Supprimer</a>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
        `;
    }

    /**
     * Construire une ligne de tournoi archivé avec data-labels pour le responsive
     */
    function buildArchivedTournoiRow(tournoi) {
        // Lien direct vers la page de tournoi même archivé
        let tournoiUrl = 'admin.php?page=hoplacup-v2-settings&view=tournois&subview=item&id=' + tournoi.ID;
        tournoiUrl += '&configstep=4'; 
        tournoiUrl += '&archived=1'; // Indiquer que c'est un tournoi archivé

        return `
            <tr data-id="${tournoi.ID}">
                <td data-label="ID">${tournoi.ID}</td>
                <td data-label="Nom"><strong><a href="${tournoiUrl}" class="tournoi-link">${tournoi.Nom}</a></strong></td>
                <td data-label="Début">${tournoi.Date_debut || '-'}</td>
                <td data-label="Fin">${tournoi.Date_fin || '-'}</td>
                <?php if ($user_role !== 'gestionnaire') : ?>
                <td data-label="Actions">
                    <a href="#" class="unarchive-link" data-id="${tournoi.ID}">Désarchiver</a>
                </td>
                <?php endif; ?>
            </tr>
        `;
    }

    /**
     * Ajouter un nouveau tournoi - Redirection directe
     */
    $('#add-tournoi-btn').on('click', function() {
        $.post(ajaxurl, {
            action: 'add_tournoi'
        })
        .done(function(response) {
            if (response.success) {
                // Redirection directe vers la page du nouveau tournoi
                window.location.href = response.data.redirect_url;
            } else {
                showToast(response.data.message || response.data, 'error');
            }
        })
        .fail(function() {
            showToast('Erreur de communication avec le serveur', 'error');
        });
    });

    /**
     * Supprimer un tournoi
     */
    $(document).on('click', '.delete-link', function(e) {
        e.preventDefault();
        const tournoiId = $(this).data('id');
        
        Swal.fire({
            title: 'Êtes-vous sûr ?',
            text: 'Cette action supprimera le tournoi et toutes ses données associées !',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Oui, supprimer !',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(ajaxurl, {
                    action: 'delete_tournoi',
                    tournoi_id: tournoiId
                })
                .done(function(response) {
                    if (response.success) {
                        showToast('Supprimé !', 'success');
                        loadTournois();
                        // Si on est dans les archives, recharger aussi les archives
                        if ($('#archived-tournois-container').is(':visible')) {
                            loadTournois(1);
                        }
                    } else {
                        showToast(response.data.message || response.data, 'error');
                    }
                });
            }
        });
    });

    /**
 * Archiver un tournoi - avec vérification du statut de publication
 */
$(document).on('click', '.archive-link', function(e) {
    e.preventDefault();
    const tournoiId = $(this).data('id');
    
    // Récupérer le statut de publication du tournoi depuis la ligne du tableau
    const row = $(this).closest('tr');
    const statusCell = row.find('td:nth-child(8)'); // La colonne Statut
    const isPublished = statusCell.find('.dashicons-yes-alt').length > 0;
    
    // Vérifier si le tournoi est publié
    if (isPublished) {
        Swal.fire({
            title: 'Impossible d\'archiver',
            text: 'Vous devez d\'abord dépublier le tournoi avant de pouvoir l\'archiver.',
            icon: 'warning',
            confirmButtonText: 'Compris',
            confirmButtonColor: '#3085d6'
        });
        return;
    }
    
    // Si le tournoi n'est pas publié, procéder à l'archivage
    Swal.fire({
        title: 'Archiver le tournoi ?',
        text: 'Le tournoi sera déplacé vers les archives',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Archiver',
        cancelButtonText: 'Annuler'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post(ajaxurl, {
                action: 'archive_tournoi',
                tournoi_id: tournoiId
            })
            .done(function(response) {
                if (response.success) {
                    showToast('Archivé !', 'success');
                    loadTournois();
                    loadTournois(1); // Recharger les tournois archivés
                } else {
                    showToast(response.data.message || response.data, 'error');
                }
            });
        }
    });
});

    /**
     * Désarchiver un tournoi
     */
    $(document).on('click', '.unarchive-link', function(e) {
        e.preventDefault();
        const tournoiId = $(this).data('id');
        
        Swal.fire({
            title: 'Désarchiver le tournoi ?',
            text: 'Le tournoi sera remis dans la liste principale',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Désarchiver',
            cancelButtonText: 'Annuler'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post(ajaxurl, {
                    action: 'unarchive_tournoi',
                    tournoi_id: tournoiId
                })
                .done(function(response) {
                    if (response.success) {
                        showToast('Désarchivé !', 'success');
                        // Recharger les deux listes
                        loadTournois();
                        loadTournois(1);
                    } else {
                        showToast(response.data.message || response.data, 'error');
                    }
                });
            }
        });
    });

    /**
     * Publier/Dépublier un tournoi
     */
    $(document).on('click', '.publish-link, .unpublish-link', function(e) {
        e.preventDefault();
        const tournoiId = $(this).data('id');
        const isPublish = $(this).hasClass('publish-link');
        
        $.post(ajaxurl, {
            action: 'toggle_publish_tournoi',
            tournoi_id: tournoiId,
            publish: isPublish ? 1 : 0
        })
        .done(function(response) {
            if (response.success) {
                showToast( response.data.message, 'success');
                loadTournois();
            } else {
                showToast(response.data.message || response.data, 'error');
            }
        });
    });

    /**
     * Actions en lot
     */
    $('#bulk-action-btn').on('click', function() {
        const action = $('#bulk-action-selector').val();
        const selectedIds = [];
        
        $('input[name="tournoi[]"]:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (action === '-1') {
            showToast('Veuillez sélectionner une action', 'warning');
            return;
        }

        if (selectedIds.length === 0) {
            showToast('Veuillez sélectionner au moins un tournoi', 'warning');
            return;
        }

        if (action === 'delete') {
            Swal.fire({
                title: 'Supprimer les tournois sélectionnés ?',
                text: `${selectedIds.length} tournoi(s) seront supprimés définitivement !`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Oui, supprimer !',
                cancelButtonText: 'Annuler'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post(ajaxurl, {
                        action: 'bulk_delete_tournois',
                        tournoi_ids: selectedIds
                    })
                    .done(function(response) {
                        if (response.success) {
                            showToast('Supprimés !', 'success');
                            loadTournois();
                        } else {
                            showToast(response.data.message || response.data, 'error');
                        }
                    });
                }
            });
        }
    });

    /**
     * Sélectionner/Désélectionner tous les tournois
     */
    $('#cb-select-all').on('change', function() {
        $('input[name="tournoi[]"]').prop('checked', $(this).is(':checked'));
    });

    /**
     * Afficher/Masquer les tournois archivés
     */
    $('#view-archived-tournois').on('click', function(e) {
        e.preventDefault();
        const container = $('#archived-tournois-container');
        
        if (container.is(':visible')) {
            container.hide();
            $(this).text('Voir les tournois archivés');
        } else {
            container.show();
            $(this).text('Masquer les tournois archivés');
            loadTournois(1); // Charger les tournois archivés
        }
    });

    /**
     * Notifications Toast pour les actions rapides
     */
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
        
        Toast.fire({
            icon: type,
            title: message
        });
    }

    /**
     * Gestion des erreurs AJAX globales
     */
    $(document).ajaxError(function(event, xhr, settings, thrownError) {
        console.error('Erreur AJAX:', thrownError);
        showToast('Erreur de communication avec le serveur', 'error');
    });

    /**
     * Actualiser la liste des tournois
     */
    function refreshTournois() {
        showToast('Actualisation en cours...', 'info');
        loadTournois();
    }

    // Raccourci clavier pour actualiser (Ctrl+R ou F5)
    $(document).on('keydown', function(e) {
        if ((e.ctrlKey && e.key === 'r') || e.key === 'F5') {
            e.preventDefault();
            refreshTournois();
        }
    });

    /**
     * Filtres et recherche
     */
    $('#search-tournois').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('#tournois-tbody tr').each(function() {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(searchTerm));
        });
    });

    /**
     * Mode sombre/clair (toggle)
     */
    $('#theme-toggle').on('click', function() {
        $('body').toggleClass('dark-theme');
        localStorage.setItem('dark_theme', $('body').hasClass('dark-theme'));
    });

    // Restaurer le thème sauvegardé
    if (localStorage.getItem('dark_theme') === 'true') {
        $('body').addClass('dark-theme');
    }
});
</script>