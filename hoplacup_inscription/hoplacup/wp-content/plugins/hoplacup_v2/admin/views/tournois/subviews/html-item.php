<?php
$user_role = HoplaCup_Roles_Manager::get_user_hoplacup_role_type();
$is_gestionnaire = ($user_role === 'gestionnaire');
$is_archived = isset($_GET['archived']) ? intval($_GET['archived']) : 0;
?>
<div class="wrap">
  <div class="page-header">
    <h1><i class="fa-solid fa-info-circle"></i> Guide des étapes du tournoi</h1>
  </div>

    <div class="container">
      <div class="timeline-container">
        <div class="timeline">
          <!-- Étape 1 -->
          <div class="timeline-step">
            <div class="step-circle config">1</div>
            <div class="step-content">
              <div class="step-title">Paramétrage du tournoi</div>

              <div class="step-details" id="details-1">
                <h4><i class="fa-solid fa-tasks"></i> À faire :</h4>
                <p>Création du tournoi et définition des paramètres généraux</p>
              </div>

              <div class="step-actions">
                <button class="action-btn toggle-details" onclick="toggleDetails(1)">
                  <i class="fa-solid fa-info-circle"></i>
                  Détails
                </button>
                <?php if ($is_gestionnaire || $is_archived): ?>
                  <a href="#" class="action-btn primary restricted-access" data-step="Paramétrage du tournoi">
                    <i class="fa-solid fa-play"></i>
                    Commencer
                  </a>
                <?php else: ?>
                  <a href="<?= esc_url( admin_url(
                          $this->settings_root
                          . '&view=tournois&subview=item&id=' . $tournoi_id
                          . '&configstep=1&club_id=0&division_id=0&pays_nom=0&ville_nom=0&pages=1'
                        ) ) ?>"
                    class="action-btn primary">
                    <i class="fa-solid fa-play"></i>
                    Commencer
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Étape 2 -->
          <div class="timeline-step">
            <div class="step-circle config">2</div>
            <div class="step-content">
              <div class="step-title">Configuration du tournoi</div>

              <div class="step-details" id="details-2">
                <h4><i class="fa-solid fa-tasks"></i> À faire :</h4>
                <p>Définition des phases et configuration des transferts entre les phases</p>
              </div>

              <div class="step-actions">
                <button class="action-btn toggle-details" onclick="toggleDetails(2)">
                  <i class="fa-solid fa-info-circle"></i>
                  Détails
                </button>
                <?php if ($is_gestionnaire || $is_archived): ?>
                  <a href="#" class="action-btn primary restricted-access" data-step="Configuration du tournoi">
                    <i class="fa-solid fa-sliders"></i>
                    Configurer
                  </a>
                <?php else: ?>
                  <a href="<?= esc_url( admin_url(
                          $this->settings_root
                          . '&view=tournois&subview=item&id=' . $tournoi_id
                          . '&configstep=2&phaseId=' . $phase_init_ID
                        ) ) ?>"
                    class="action-btn primary">
                    <i class="fa-solid fa-sliders"></i>
                    Configurer
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Étape 3 -->
          <div class="timeline-step">
            <div class="step-circle config">3</div>
            <div class="step-content">
              <div class="step-title">Planification des matchs</div>

              <div class="step-details" id="details-3">
                <h4><i class="fa-solid fa-tasks"></i> À faire :</h4>
                <p>Planification des matchs créés lors de l'étape précédente</p>
              </div>

              <div class="step-actions">
                <button class="action-btn toggle-details" onclick="toggleDetails(3)">
                  <i class="fa-solid fa-info-circle"></i>
                  Détails
                </button>
                <?php if ($is_gestionnaire || $is_archived): ?>
                  <a href="#" class="action-btn primary restricted-access" data-step="Planification des matchs">
                    <i class="fa-solid fa-calendar"></i>
                    Planifier
                  </a>
                <?php else: ?>
                  <a href="<?= esc_url( admin_url(
                          $this->settings_root
                          . '&view=tournois&subview=item&id=' . $tournoi_id
                          . '&configstep=3'
                        ) ) ?>"
                    class="action-btn primary">
                    <i class="fa-solid fa-calendar"></i>
                    Planifier
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Étape 4 -->
          <div class="timeline-step">
            <div class="step-circle management">4</div>
            <div class="step-content">
              <div class="step-title">Gestion du tournoi</div>

              <div class="step-details" id="details-4">
                <h4><i class="fa-solid fa-tasks"></i> À faire :</h4>
                <p>Saisie des résultats des matchs, validation des résultats des poules</p>
              </div>

              <div class="step-actions">
                <button class="action-btn toggle-details" onclick="toggleDetails(4)">
                  <i class="fa-solid fa-info-circle"></i>
                  Détails
                </button>
                <a href="<?= esc_url( admin_url(
                        $this->settings_root
                        . '&view=tournois&subview=item&id=' . $tournoi_id
                        . '&configstep=4' . ($is_archived ? '&archived=1' : '')
                      ) ) ?>"
                  class="action-btn primary">
                  <i class="fa-solid fa-play-circle"></i>
                  Gérer
                </a>
              </div>
            </div>
          </div>

          <!-- Étape 5 -->
          <div class="timeline-step">
            <div class="step-circle management">5</div>
            <div class="step-content">
              <div class="step-title">Visualisation des classements</div>

              <div class="step-details" id="details-5">
                <h4><i class="fa-solid fa-tasks"></i> À faire :</h4>
                <p>Visualisation des classements, des poules, des play-offs et du classement final</p>
              </div>

              <div class="step-actions">
                <button class="action-btn toggle-details" onclick="toggleDetails(5)">
                  <i class="fa-solid fa-info-circle"></i>
                  Détails
                </button>
                <a href="<?= esc_url( admin_url(
                        $this->settings_root
                        . '&view=tournois&subview=item&id=' . $tournoi_id
                        . '&configstep=5' . ($is_archived ? '&archived=1' : '')
                      ) ) ?>"
                  class="action-btn primary">
                  <i class="fa-solid fa-trophy"></i>
                  Classements
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>


    <!-- Section légende -->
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
  </div>
</div>

<script>
// Récupérer l'ID du tournoi depuis l'URL actuelle
var tournoiId = getParameterByName('id', window.location.href);

document.addEventListener('DOMContentLoaded', function() {
    // Gestionnaire pour les liens avec accès restreint
    document.querySelectorAll('.restricted-access').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const stepName = this.getAttribute('data-step');
            
            <?php
            // Déterminez dynamiquement le message selon le rôle
            $restriction_message = $is_gestionnaire
                ? "Cette section est réservée aux administrateurs du tournoi."
                : "Cette section est réservée aux tournois qui ne sont pas archivés.";
            ?>

            Swal.fire({
                title: 'Accès restreint',
                html: `
                    <div style="text-align: center; padding: 20px 0;">
                        <i class="fa-solid fa-lock" style="font-size: 48px; color: #ef4444; margin-bottom: 20px;"></i>
                        <p style="margin-bottom: 15px; font-size: 16px; color: #374151;">
                            Vous n'avez pas les permissions nécessaires pour accéder à l'étape <strong>"${stepName}"</strong>.
                        </p>
                        <p style="margin: 0; font-size: 14px; color: #6b7280;">
                            <?= addslashes($restriction_message) ?>
                        </p>
                    </div>
                `,
                icon: 'warning',
                confirmButtonText: 'Compris',
                confirmButtonColor: '#3b82f6',
                customClass: {
                    popup: 'swal-restricted-access-timeline',
                    title: 'swal-title-restricted',
                    htmlContainer: 'swal-content-restricted'
                },
                showClass: {
                    popup: 'animate__animated animate__fadeInDown'
                },
                hideClass: {
                    popup: 'animate__animated animate__fadeOutUp'
                }
            });
        });
    });
});

jQuery(document).ready(function ($) {
  // Gestionnaire de clic pour tous les boutons .action-btn.primary
  $('.action-btn.primary').on('click', function(e) {
    var urlCible   = $(this).attr('href');
    var configstep = parseInt(getParameterByName('configstep', urlCible), 10) || 0;
    // On ne récupère plus de phaseId depuis l'URL (on veut générer tous les matchs)
    var phaseId    = 0;

    // Si on est à l'étape 2, on ne fait que la vérification de la date
    if (configstep === 2) {
      e.preventDefault();
      $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
          action: 'check_DateTournoi',
          tournoi_id: tournoiId
        },
        success: function(responseDate) {
          if (responseDate.success) {
            window.location.href = urlCible;
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Dates non définies',
              text: 'Veuillez définir les dates du tournoi avant de continuer.',
            });
          }
        },
        error: function() {
          Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Une erreur est survenue lors de la vérification des dates.',
          });
        }
      });
      return;
    }

    // Si on est à partir de l'étape 3 (configstep > 2), on vérifie la date puis on traite les matchs
    if (configstep > 2) {
      e.preventDefault();
      $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: {
          action: 'check_DateTournoi',
          tournoi_id: tournoiId
        },
        success: function(responseDate) {
          if (responseDate.success) {
            checkMatchesPuisAction(urlCible, phaseId);
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Dates non définies',
              text: 'Veuillez définir les dates du tournoi avant de continuer.',
            });
          }
        },
        error: function() {
          Swal.fire({
            icon: 'error',
            title: 'Erreur',
            text: 'Une erreur est survenue lors de la vérification des dates.',
          });
        }
      });
      return;
    }

    // Si configstep <= 1, navigation normale
  });

  /**
   * Fonction pour appeler ajax_check_matches et gérer la suite
   * (rediriger ou afficher la modal pour créer les matchs).
   *
   * @param {string} urlCible – URL vers laquelle on veut finalement rediriger.
   * @param {number} phaseId  – 0 pour générer sur toutes les phases.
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
            window.location.href = urlCible;
          } else {
            // Aucun match → modal simplifiée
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
                createMatchesPuisRedirige(urlCible, phaseId);
              }
            });
          }
        } else {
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
   * @param {string} urlCible – URL de redirection finale.
   * @param {number} phaseId  – 0 pour générer sur toutes les phases.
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

// Fonction pour afficher/masquer les détails
function toggleDetails(stepNumber) {
  const details = document.getElementById(`details-${stepNumber}`);
  const button = event.target.closest('.toggle-details');

  if (details.classList.contains('show')) {
    details.classList.remove('show');
    button.innerHTML = '<i class="fa-solid fa-info-circle"></i> Détails';
  } else {
    document.querySelectorAll('.step-details').forEach(detail => {
      detail.classList.remove('show');
    });
    document.querySelectorAll('.toggle-details').forEach(btn => {
      btn.innerHTML = '<i class="fa-solid fa-info-circle"></i> Détails';
    });

    details.classList.add('show');
    button.innerHTML = '<i class="fa-solid fa-eye-slash"></i> Masquer';
  }
}

// Fonction utilitaire pour extraire un paramètre de l'URL
function getParameterByName(name, url) {
  if (!url) url = window.location.href;
  name = name.replace(/[\[\]]/g, '\\$&');
  var regex = new RegExp('[?&]' + name + '(=([^&#]*)|&|#|$)'),
      results = regex.exec(url);
  if (!results) return null;
  if (!results[2]) return '';
  return decodeURIComponent(results[2].replace(/\+/g, ' '));
}
</script>
