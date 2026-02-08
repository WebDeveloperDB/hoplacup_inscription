<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<div class="container">
    <header class="header">
        <div>
            <h1>Documentation HoplaCup</h1>
        </div>
    </header>

    <div class="main-content">
        <nav class="sidebar">
            <h2>Documentation</h2>
            <div class="nav-buttons">
                <button class="nav-button" data-content="prereglage">📋 Pré-réglage</button>
                <button class="nav-button active" data-content="utilisation">🎯 Guide d'étapes</button>
                <button class="nav-button" data-content="fichiers-pdf">📄 Fichiers PDF</button>
            </div>
        </nav>

        <main class="content-area">
            <!-- Section Guide d'étapes -->
            <section id="utilisation" class="content-section active">
                <h1 class="section-title">Guide des étapes du tournoi</h1>
                
                <div class="step config">
                    <div class="step-phase">Configuration</div>
                    <div class="step-title">
                        <span class="step-number">1</span>
                        Paramétrage du tournoi
                    </div>
                    <div class="step-content">
                        <p><strong>À faire :</strong></p>
                        <p>Création du tournoi et définition des paramètres généraux.</p>
                        <div class="important-note">
                            <div class="important-note-content">
                                Cette étape est essentielle pour établir les bases de votre tournoi : nom, dates, règles de points, etc.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="step config">
                    <div class="step-phase">Configuration</div>
                    <div class="step-title">
                        <span class="step-number">2</span>
                        Configuration du tournoi
                    </div>
                    <div class="step-content">
                        <p><strong>À faire :</strong></p>
                        <p>Définition des phases et configuration des transferts entre les phases.</p>
                        <p>Dans cette étape, vous organisez la strukture complète de votre tournoi en définissant les différentes phases (poules, éliminatoires, finale) et en configurant comment les équipes passeront d'une phase à l'autre.</p>
                    </div>
                </div>

                <div class="step config">
                    <div class="step-phase">Configuration</div>
                    <div class="step-title">
                        <span class="step-number">3</span>
                        Planification des matchs
                    </div>
                    <div class="step-content">
                        <p><strong>À faire :</strong></p>
                        <p>Planification des matchs créés lors de l'étape précédente.</p>
                        <p>Une fois les matchs générés automatiquement, vous devez les programmer dans le temps en leur assignant des créneaux horaires et des terrains spécifiques.</p>
                    </div>
                </div>

                <div class="step management">
                    <div class="step-phase">Gestion</div>
                    <div class="step-title">
                        <span class="step-number">4</span>
                        Gestion du tournoi
                    </div>
                    <div class="step-content">
                        <p><strong>À faire :</strong></p>
                        <p>Saisie des résultats des matchs, validation des résultats des poules.</p>
                        <p>C'est l'étape active pendant le déroulement du tournoi où vous saisissez les scores en temps réel et validez les résultats de chaque poule pour permettre les transferts vers les phases suivantes.</p>
                    </div>
                </div>

                <div class="step management">
                    <div class="step-phase">Gestion</div>
                    <div class="step-title">
                        <span class="step-number">5</span>
                        Visualisation des classements
                    </div>
                    <div class="step-content">
                        <p><strong>À faire :</strong></p>
                        <p>Visualisation des classements, des poules, des play-offs et du classement final.</p>
                        <p>Cette dernière étape vous permet de consulter tous les résultats : classements par poule, tableau des éliminatoires, et classement général final du tournoi.</p>
                    </div>
                </div>

                <div class="legend-section">
                    <h3>Processus complet</h3>
                    <p>Les étapes sont organisées en deux phases principales pour une gestion optimale de votre tournoi</p>

                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="legend-color config"></div>
                            <span class="legend-text">Configuration (Étapes 1-3)</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color management"></div>
                            <span class="legend-text">Gestion (Étapes 4-5)</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Section Pré-réglage -->
            <section id="prereglage" class="content-section">
                <h1 class="section-title">Configuration préalable</h1>
                
                <p style="text-align: center; margin-bottom: var(--spacing-xl); color: var(--gray); font-size: 1.1rem;">
                    Avant de commencer à configurer votre tournoi, assurez-vous de bien ajuster les paramètres de base.
                </p>

                <div class="config-item">
                    <h3>📎 Modification des Permaliens</h3>
                    <p>Les permaliens définissent l'URL des pages liées à votre tournoi :</p>
                    <div class="config-path">
                        Réglages → Permaliens → Structure des permaliens → Numérique
                    </div>
                </div>

                <div class="config-item">
                    <h3>🕒 Configuration du fuseau horaire</h3>
                    <p>Les réglages de temps doivent être correctement configurés :</p>
                    <div class="config-path">
                        Réglages → Général → Fuseau horaire → Paris
                    </div>
                </div>

                <div class="config-item">
                    <h3>📅 Format de date</h3>
                    <p>Définir le format d'affichage des dates :</p>
                    <div class="config-path">
                        Réglages → Général → Format de date → d/m/Y
                    </div>
                </div>

                <div class="config-item">
                    <h3>⏰ Format d'heure</h3>
                    <p>Définir le format d'affichage des heures :</p>
                    <div class="config-path">
                        Réglages → Général → Format d'heure → H:i
                    </div>
                </div>
            </section>

            <!-- Section Fichiers PDF -->
            <section id="fichiers-pdf" class="content-section">
                <h1 class="section-title">Fichiers PDF</h1>

                <div class="step">
                    <div class="pdf-list" id="pdf-list">
                        <!-- Les fichiers PDF seront ajoutés ici dynamiquement -->
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div class="danger-zone">
        <h3>⚠️ Zone dangereuse</h3>
        <p>Cette action supprimera définitivement toutes les données du plugin. Cette opération est irréversible.</p>
        <button id="delete-database" class="btn btn-danger">
            🗑️ Supprimer la base de données
        </button>
        <div id="delete-database-message"></div>
    </div>
</div>
<script>
   $(function() {
    // Liste brute des PDF initiaux (ajoutez-y vos 3 fichiers)
    const projectPDFs = [
        {
            name: 'Guide d\'utilisation : créer un tournoi',
            url: "<?= plugin_dir_url(__FILE__) . 'doc/Creer_un_tournoi.pdf'?>",
            description: 'Étapes pour créer un tournoi'
        },
        {
            name: 'HoplaCup : saisie des scores',
            url: "<?= plugin_dir_url(__FILE__) . 'doc/Hopla_Cup_2025_fiche saisie.pdf'?>",
            description: 'Mode d\'emploi pour entrer les résultats'
        },
        {
            name: 'Préalable à la création d\'un tournoi',
            url: "<?= plugin_dir_url(__FILE__) . 'doc/Prealable_création_de_tournoi.pdf'?>",
            description: 'Checklist avant de lancer un tournoi'
        },
        {
            name: 'Documentation des rôles et permissions',
            url: "<?= plugin_dir_url(__FILE__) . 'doc/Documentation_rôles_HoplaCup.pdf'?>",
            description: 'Configurer et gérer les rôles et permissions de HoplaCup V2'
        }
    ];

    // Navigation entre les sections
    $('.nav-button').on('click', function() {
        const target = $(this).data('content');
        $('.nav-button').removeClass('active');
        $(this).addClass('active');
        $('.content-section').removeClass('active');
        $(`#${target}`).addClass('active');
    });

    // Initialisation de la liste des PDFs
    function initializePDFList() {
        const $list = $('#pdf-list').empty();
        for (const pdf of projectPDFs) {
            $list.append(createPDFItem(pdf));
        }
        attachPDFEvents();
        updateEmptyState();
    }

    // Création d'un élément PDF sans catégorie
    function createPDFItem(pdf) {
        return `
        <div class="config-item">
          <div class="pdf-info">
            <div class="pdf-details">
              <h3 class="pdf-title">${pdf.name}</h3>
              <p class="pdf-description">${pdf.description}</p>
            </div>
          </div>
          <div class="pdf-actions">
            <a href="${pdf.url}" target="_blank" class="btn btn-secondary pdf-view-btn">👁️ Voir</a>
            <a href="${pdf.url}" download class="btn btn-primary pdf-download-btn">📥 Télécharger</a>
          </div>
        </div>`;
    }

    // Événements sur les boutons supprimer
    function attachPDFEvents() {
        $('.pdf-delete-btn').off().on('click', function() {
            const name = $(this).data('name');
            if (confirm(`Supprimer définitivement "${name}" ?`)) {
                $(this).closest('.pdf-item').fadeOut(200, function() {
                    $(this).remove();
                    updateEmptyState();
                });
            }
        });
    }

    // Affiche un message si la liste est vide
    function updateEmptyState() {
        $('#pdf-empty-state').toggle( $('#pdf-list .pdf-item').length === 0 );
    }

    // Gestion de l'upload simple (sans catégorie)
    $('#pdf-file').on('change', function() {
        const f = this.files[0];
        if (!f || f.type !== 'application/pdf') {
            alert('Veuillez sélectionner un PDF valide.');
            $(this).val('');
            return;
        }
        $('.pdf-drop-zone p').text(`Fichier sélectionné : ${f.name}`);
        $('.pdf-file-info').text(`Taille : ${(f.size/1024/1024).toFixed(2)} MB`);
    });

    $('.pdf-drop-zone')
      .on('click', () => $('#pdf-file').click())
      .on('dragover', e => { e.preventDefault(); })
      .on('drop', e => {
        e.preventDefault();
        const dt = e.originalEvent.dataTransfer.files;
        if (dt[0] && dt[0].type === 'application/pdf') {
          $('#pdf-file')[0].files = dt;
          $('#pdf-file').trigger('change');
        } else {
          alert('Déposez un fichier PDF valide.');
        }
      });

    $('#upload-pdf').on('click', function() {
        const name = $('#pdf-name').val().trim();
        const file = $('#pdf-file')[0].files[0];
        if (!name) {
            alert('Nom du document requis.');
            return $('#pdf-name').focus();
        }
        if (!file) {
            return alert('Sélectionnez d’abord un fichier PDF.');
        }
        const newPDF = {
            name,
            url: URL.createObjectURL(file),
            size: (file.size/1024/1024).toFixed(2) + ' MB',
            date: new Date().toLocaleDateString('fr-FR'),
            description: $('#pdf-description').val().trim() || 'Pas de description'
        };
        // Ajout en tête de liste
        $('#pdf-list').prepend(createPDFItem(newPDF));
        attachPDFEvents();
        updateEmptyState();
        // Réinitialisation
        $('#pdf-name, #pdf-description').val('');
        $('#pdf-file').val('');
        $('.pdf-drop-zone p').text('Cliquez pour sélectionner un fichier PDF ou glissez-déposez');
        $('.pdf-file-info').text('Formats acceptés : PDF (max 10 MB)');
        alert(`Le fichier "${name}" a bien été ajouté !`);
    });

// Gestion de la suppression de base de données avec SweetAlert2
        $('#delete-database').on('click', function() {
            Swal.fire({
                title: '⚠️ Attention !',
                html: `
                    <p>Êtes-vous absolument sûr de vouloir supprimer la base de données ?</p>
                    <br>
                    <strong style="color: #dc3545;">Cette action est définitive et irréversible !</strong>
                    <br><br>
                    <p>Toutes les données suivantes seront perdues :</p>
                    <ul style="text-align: left; margin: 10px 0;">
                        <li>• Tous les tournois</li>
                        <li>• Toutes les équipes</li>
                        <li>• Tous les matchs et résultats</li>
                        <li>• Tous les classements</li>
                    </ul>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '🗑️ Oui, supprimer !',
                cancelButtonText: '❌ Annuler',
                focusCancel: true,
                customClass: {
                    confirmButton: 'btn btn-danger',
                    cancelButton: 'btn btn-secondary'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Deuxième confirmation
                    Swal.fire({
                        title: 'Dernière chance !',
                        text: 'Tapez "SUPPRIMER" pour confirmer la suppression définitive',
                        input: 'text',
                        inputPlaceholder: 'Tapez SUPPRIMER',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '🗑️ Confirmer la suppression',
                        cancelButtonText: '❌ Annuler',
                        inputValidator: (value) => {
                            if (value !== 'SUPPRIMER') {
                                return 'Vous devez taper exactement "SUPPRIMER" pour confirmer';
                            }
                        }
                    }).then((confirmResult) => {
                        if (confirmResult.isConfirmed) {
                            performDatabaseDeletion();
                        }
                    });
                }
            });
        });

        function performDatabaseDeletion() {
            // Afficher le loader
            Swal.fire({
                title: 'Suppression en cours...',
                html: 'Veuillez patienter pendant la suppression de la base de données.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php',
                method: 'POST',
                data: {
                    action: 'hopla_cup_delete_tables',
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: '✅ Suppression réussie !',
                            text: response.data.message,
                            icon: 'success',
                            confirmButtonColor: '#28a745',
                            confirmButtonText: 'OK'
                        });
                    } else {
                        Swal.fire({
                            title: '❌ Erreur !',
                            text: response.data.message,
                            icon: 'error',
                            confirmButtonColor: '#dc3545',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        title: '❌ Erreur !',
                        text: 'Une erreur s\'est produite lors de la suppression. Veuillez réessayer.',
                        icon: 'error',
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    // Démarrage
    initializePDFList();
});
</script>
