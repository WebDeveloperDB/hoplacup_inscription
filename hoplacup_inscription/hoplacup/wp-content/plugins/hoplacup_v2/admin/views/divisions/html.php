<div class="container">
    <div class="header">
        <div>
            <h1>Gestion des Divisions</h1>
        </div>
    </div>

    <div class="main-content">
        <div class="content-area">
            <div class="stats-section">
                <div class="stat-card">
                    <div class="stat-number" id="total-divisions">0</div>
                    <div class="stat-label">Total des divisions</div>
                </div>
            </div>

            <div class="add-division-section">
                <h3 class="section-title">Ajouter une nouvelle division</h3>
                <form class="add-division-form" id="add-division-form">
                    <div class="form-group">
                        <label class="form-label" for="division-name">Nom de la division</label>
                        <input type="text" id="division-name" class="form-input" placeholder="Saisissez le nom de la division" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Ajouter
                    </button>
                </form>
            </div>

            <div class="loading-spinner" id="loading-spinner" style="display: none;">
                <div class="spinner"></div>
                <p>Chargement des divisions...</p>
            </div>

            <div id="divisions-container" style="display: none;">
                <table class="divisions-table" id="divisions-table">
                    <thead>
                        <tr>
                            <th width="15%">ID</th>
                            <th width="60%">Nom de la division</th>
                            <th width="25%">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="divisions-tbody"></tbody>
                </table>
            </div>

            <div class="empty-state" id="empty-state" style="display: none;">
                <i class="fas fa-list-ul"></i>
                <h3>Aucune division trouvée</h3>
                <p>Commencez par créer votre première division en utilisant le formulaire ci-dessus.</p>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
  let divisions = [];
  let editingDivisionId = null;

  loadDivisions();
  setupEventListeners();

  function setupEventListeners() {
    $('#add-division-form').on('submit', function(e) {
      e.preventDefault(); submitNewDivision();
    });

    $(document).on('click', '.btn-edit', function() {
      startEdit(parseInt($(this).data('id'), 10));
    });

    $(document).on('click', '.btn-save', function() {
      saveEdit(parseInt($(this).data('id'), 10));
    });

    $(document).on('click', '.btn-cancel', function() {
      cancelEdit(parseInt($(this).data('id'), 10));
    });

    $(document).on('click', '.btn-delete', function() {
      const id = parseInt($(this).data('id'), 10);
      confirmDeletion(id, $(this).data('name'));
    });

    $(document).on('keyup', '.edit-input', function(e) {
      const id = parseInt($(this).data('id'), 10);
      if (e.key === 'Enter') saveEdit(id);
      if (e.key === 'Escape') cancelEdit(id);
    });
  }

  function loadDivisions() {
    toggleLoading(true);
    $.post(ajaxurl, { action: 'get_all_divisions' })
      .done(function(res) {
        if (res.success && Array.isArray(res.data)) {
          // normaliser les IDs en nombres
          divisions = res.data.map(d => ({ ID: Number(d.ID), Division: d.Division }));
          render();
        } else {
          showToast(res.data || 'Erreur de chargement', 'error');
        }
      })
      .fail(() => showToast('Erreur de connexion', 'error'))
      .always(() => toggleLoading(false));
  }

  function render() {
    const tbody = $('#divisions-tbody').empty();
    if (!divisions.length) {
      $('#divisions-container').hide();
      return $('#empty-state').show();
    }

    $('#empty-state').hide();
    $('#divisions-container').show();

    divisions.forEach(d => {
      tbody.append(`
        <tr class="division-row" data-id="${d.ID}">
          <td>${d.ID}</td>
          <td>
            <span class="division-name" data-original="${d.Division}">${d.Division}</span>
            <input type="text" class="form-input edit-input" data-id="${d.ID}" value="${d.Division}" style="display:none;">
          </td>
          <td>
            <button class="btn btn-primary btn-edit" data-id="${d.ID}" title="Modifier"><i class="fas fa-edit"></i></button>
            <button class="btn btn-success btn-save" data-id="${d.ID}" title="Sauvegarder" style="display:none;"><i class="fas fa-check"></i></button>
            <button class="btn btn-secondary btn-cancel" data-id="${d.ID}" title="Annuler" style="display:none;"><i class="fas fa-times"></i></button>
            <button class="btn btn-danger btn-delete" data-id="${d.ID}" data-name="${d.Division}" title="Supprimer"><i class="fas fa-trash"></i></button>
          </td>
        </tr>
      `);
    });
    updateStats();
  }

  function submitNewDivision() {
    const name = $('#division-name').val().trim();
    if (!name) return Swal.fire('Attention', 'Veuillez saisir un nom.', 'warning');
    if (divisions.some(d => d.Division.toLowerCase() === name.toLowerCase())) {
      return Swal.fire('Erreur', 'Cette division existe déjà.', 'error');
    }
    $.post(ajaxurl, { action: 'add_division', division_name: name })
      .done(res => {
        if (res.success) {
          divisions.push({ ID: Number(res.data.ID), Division: res.data.Division });
          render();
          $('#division-name').val('');
          showToast('Division ajoutée', 'success');
        } else showToast(res.data || 'Erreur ajout', 'error');
      })
      .fail(() => showToast('Erreur de connexion', 'error'));
  }

  function startEdit(id) {
    if (editingDivisionId && editingDivisionId !== id) cancelEdit(editingDivisionId);
    editingDivisionId = id;
    const row = $(`.division-row[data-id="${id}"]`);
    row.addClass('edit-mode');
    row.find('.division-name').hide();
    row.find('.edit-input').show().focus().select();
    row.find('.btn-edit, .btn-delete').hide();
    row.find('.btn-save, .btn-cancel').show();
  }

  function saveEdit(id) {
    const idx = divisions.findIndex(d => d.ID === id);
    if (idx < 0) return showToast('Division introuvable', 'error');
    const row = $(`.division-row[data-id="${id}"]`);
    const input = row.find('.edit-input');
    const newName = input.val().trim();
    const orig = row.find('.division-name').attr('data-original');
    if (!newName) return Swal.fire('Attention', 'Le nom ne peut être vide.', 'warning');
    if (newName === orig) return cancelEdit(id);
    if (divisions.some(d => d.ID !== id && d.Division.toLowerCase() === newName.toLowerCase())) {
      return Swal.fire('Erreur', 'Cette division existe déjà.', 'error');
    }
    $.post(ajaxurl, { action: 'update_division', division_id: id, division_name: newName })
      .done(res => {
        if (res.success) {
          divisions[idx] = { ID: Number(res.data.ID), Division: res.data.Division };
          row.find('.division-name')
             .text(res.data.Division)
             .attr('data-original', res.data.Division);
          cancelEdit(id);
          showToast('Mise à jour réussie', 'success');
        } else showToast(res.data || 'Erreur mise à jour', 'error');
      })
      .fail(() => showToast('Erreur de connexion', 'error'));
  }

  function cancelEdit(id) {
    editingDivisionId = null;
    const row = $(`.division-row[data-id="${id}"]`);
    const orig = row.find('.division-name').attr('data-original');
    row.removeClass('edit-mode');
    row.find('.edit-input').val(orig).hide();
    row.find('.division-name').show();
    row.find('.btn-save, .btn-cancel').hide();
    row.find('.btn-edit, .btn-delete').show();
  }

  function confirmDeletion(id, name) {
    Swal.fire({
      title: 'Confirmer ?',
      text: `Supprimer "${name}" ?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Oui',
      cancelButtonText: 'Annuler'
    }).then(result => {
      if (result.isConfirmed) deleteDivision(id);
    });
  }

  function deleteDivision(id) {
    $.post(ajaxurl, { action: 'delete_division', division_id: id })
      .done(res => {
        if (res.success) {
          divisions = divisions.filter(d => d.ID !== id);
          render();
          showToast('Supprimée', 'success');
        } else showToast(res.data || 'Erreur suppression', 'error');
      })
      .fail(() => showToast('Erreur de connexion', 'error'));
  }

  function updateStats() {
    $('#total-divisions').text(divisions.length);
  }

  function toggleLoading(show) {
    if (show) {
      $('#loading-spinner').show();
      $('#divisions-container, #empty-state').hide();
    } else {
      $('#loading-spinner').hide();
    }
  }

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

});
</script>
