
<div class="container">
    <div class="header">
        <div><h1>Gestion des Terrains</h1></div>
    </div>
    <div id="message-container"></div>
    <div class="main-content">
        <div class="content-area">
            <div class="stats-section">
                <div class="stat-card">
                    <div class="stat-number" id="total-terrains">0</div>
                    <div class="stat-label">Total des terrains</div>
                </div>
            </div>
            <div class="add-division-section">
                <h3 class="section-title">Ajouter un nouveau terrain</h3>
                <form class="add-division-form" id="add-terrain-form">
                    <div class="form-group">
                        <label class="form-label" for="terrain-name">Nom du terrain</label>
                        <input type="text" id="terrain-name" class="form-input" placeholder="Saisissez le nom du terrain" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </form>
            </div>
            <div class="loading-spinner" id="loading-spinner" style="display:none;">
                <div class="spinner"></div>
                <p>Chargement des terrains...</p>
            </div>
            <div id="terrains-container" style="display:none;">
                <table class="divisions-table" id="terrains-table">
                    <thead>
                        <tr>
                            <th width="15%">ID</th>
                            <th width="60%">Nom du terrain</th>
                            <th width="25%">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="terrains-tbody"></tbody>
                </table>
            </div>
            <div class="empty-state" id="empty-state" style="display:none;">
                <i class="fas fa-list-ul"></i>
                <h3>Aucun terrain trouvé</h3>
                <p>Commencez par créer votre premier terrain en utilisant le formulaire ci-dessus.</p>
            </div>
        </div>
    </div>
</div>
<script>
jQuery(document).ready(function($) {
    let terrains = [];
    let editingTerrainId = null;

    setupEventListeners();
    loadTerrains();

    function setupEventListeners() {
        $('#add-terrain-form').on('submit', function(e) {
            e.preventDefault();
            submitNewTerrain();
        });

        $(document)
            .on('click', '.btn-edit', function() {
                startEdit(parseInt($(this).data('id'), 10));
            })
            .on('click', '.btn-save', function() {
                saveEdit(parseInt($(this).data('id'), 10));
            })
            .on('click', '.btn-cancel', function() {
                cancelEdit(parseInt($(this).data('id'), 10));
            })
            .on('click', '.btn-delete', function() {
                const id   = parseInt($(this).data('id'), 10);
                const name = $(this).data('name');
                confirmDeletion(id, name);
            })
            .on('keyup', '.edit-input', function(e) {
                const id = parseInt($(this).data('id'), 10);
                if (e.key === 'Enter') saveEdit(id);
                if (e.key === 'Escape') cancelEdit(id);
            });
    }

    function loadTerrains() {
        toggleLoading(true);
        $.post(ajaxurl, { action: 'get_all_terrains' })
            .done(res => {
                if (res.success && Array.isArray(res.data)) {
                    terrains = res.data.map(d => ({ ID: Number(d.ID), Nom: d.Nom }));
                    render();
                } else {
                    showToast(res.data || 'Erreur de chargement', 'error');
                }
            })
            .fail(() => showToast('Erreur de connexion', 'error'))
            .always(() => toggleLoading(false));
    }

    function render() {
        const tbody = $('#terrains-tbody').empty();

        if (!terrains.length) {
            $('#terrains-container').hide();
            $('#empty-state').show();
        } else {
            $('#empty-state').hide();
            $('#terrains-container').show();

            terrains.forEach(d => {
                tbody.append(`
                    <tr class="division-row" data-id="${d.ID}">
                        <td>${d.ID}</td>
                        <td>
                            <span class="division-name" data-original="${d.Nom}">${d.Nom}</span>
                            <input type="text"
                                   class="form-input edit-input"
                                   data-id="${d.ID}"
                                   value="${d.Nom}"
                                   style="display:none;">
                        </td>
                        <td>
                            <button class="btn btn-primary btn-edit"
                                    data-id="${d.ID}"
                                    title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-success btn-save"
                                    data-id="${d.ID}"
                                    title="Sauvegarder"
                                    style="display:none;">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn btn-secondary btn-cancel"
                                    data-id="${d.ID}"
                                    title="Annuler"
                                    style="display:none;">
                                <i class="fas fa-times"></i>
                            </button>
                            <button class="btn btn-danger btn-delete"
                                    data-id="${d.ID}"
                                    data-name="${d.Nom}"
                                    title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `);
            });

            updateStats();
        }
    }

    function submitNewTerrain() {
        const name = $('#terrain-name').val().trim();
        if (!name) {
            return Swal.fire('Attention', 'Veuillez saisir un nom.', 'warning');
        }
        if (terrains.some(d => d.Nom.toLowerCase() === name.toLowerCase())) {
            return Swal.fire('Erreur', 'Ce terrain existe déjà.', 'error');
        }

        $.post(ajaxurl, { action: 'add_terrain', nomTerrain: name })
            .done(res => {
                if (res.success) {
                    terrains.push({ ID: Number(res.data.ID), Nom: res.data.Nom });
                    render();
                    $('#terrain-name').val('');
                    showToast('Terrain ajouté', 'success');
                } else {
                    showToast(res.data || 'Erreur ajout', 'error');
                }
            })
            .fail(() => showToast('Erreur de connexion', 'error'));
    }

    function startEdit(id) {
        if (editingTerrainId && editingTerrainId !== id) {
            cancelEdit(editingTerrainId);
        }
        editingTerrainId = id;

        const row = $(`.division-row[data-id="${id}"]`);
        row.addClass('edit-mode');
        row.find('.division-name').hide();
        row.find('.edit-input').show().focus().select();
        row.find('.btn-edit, .btn-delete').hide();
        row.find('.btn-save, .btn-cancel').show();
    }

    function saveEdit(id) {
        const idx = terrains.findIndex(d => d.ID === id);
        if (idx < 0) {
            return showToast('Terrain introuvable', 'error');
        }

        const row     = $(`.division-row[data-id="${id}"]`);
        const newName = row.find('.edit-input').val().trim();
        const orig    = row.find('.division-name').attr('data-original');

        if (!newName) {
            return Swal.fire('Attention', 'Le nom ne peut être vide.', 'warning');
        }
        if (newName === orig) {
            return cancelEdit(id);
        }
        if (terrains.some(d => d.ID !== id && d.Nom.toLowerCase() === newName.toLowerCase())) {
            return Swal.fire('Erreur', 'Ce terrain existe déjà.', 'error');
        }

        $.post(ajaxurl, { action: 'update_terrain', id: id, nomTerrain: newName })
            .done(res => {
                if (res.success) {
                    terrains[idx] = { ID: Number(res.data.ID), Nom: res.data.Nom };
                    row.find('.division-name')
                       .text(res.data.Nom)
                       .attr('data-original', res.data.Nom);
                    cancelEdit(id);
                    showToast('Mise à jour réussie', 'success');
                } else {
                    showToast(res.data || 'Erreur mise à jour', 'error');
                }
            })
            .fail(() => showToast('Erreur de connexion', 'error'));
    }

    function cancelEdit(id) {
        editingTerrainId = null;

        const row  = $(`.division-row[data-id="${id}"]`);
        const orig = row.find('.division-name').attr('data-original');

        row.removeClass('edit-mode');
        row.find('.edit-input').val(orig).hide();
        row.find('.division-name').show();
        row.find('.btn-save, .btn-cancel').hide();
        row.find('.btn-edit, .btn-delete').show();
    }

    function confirmDeletion(id, name) {
        Swal.fire({
            title:           'Confirmer ?',
            text:            `Supprimer "${name}" ?`,
            icon:            'warning',
            showCancelButton: true,
            confirmButtonText: 'Oui',
            cancelButtonText:  'Annuler'
        }).then(result => {
            if (result.isConfirmed) {
                deleteTerrain(id);
            }
        });
    }

    function deleteTerrain(id) {
        $.post(ajaxurl, { action: 'delete_terrain', id: id })
            .done(res => {
                if (res.success) {
                    terrains = terrains.filter(d => d.ID !== id);
                    render();
                    showToast('Supprimé', 'success');
                } else {
                    showToast(res.data || 'Erreur suppression', 'error');
                }
            })
            .fail(() => showToast('Erreur de connexion', 'error'));
    }

    function updateStats() {
        $('#total-terrains').text(terrains.length);
    }

    function toggleLoading(show) {
        if (show) {
            $('#loading-spinner').show();
            $('#terrains-container, #empty-state').hide();
        } else {
            $('#loading-spinner').hide();
        }
    }

    function showToast(message, type = 'success') {
        const Toast = Swal.mixin({
            toast:             true,
            position:          'top-end',
            showConfirmButton: false,
            timer:             3000,
            timerProgressBar:  true,
            didOpen:           (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });
        Toast.fire({ icon: type, title: message });
    }
});
</script>

