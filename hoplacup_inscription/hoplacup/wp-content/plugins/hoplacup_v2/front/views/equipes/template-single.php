<?php
$baselink = '';

function nettoyer_poule_nom($poule_nom) {
    if (preg_match('/^(.*?)\s*\(.*?\)$/', $poule_nom, $matches)) {
        // S'il y a un texte avant la parenthèse, on garde uniquement ce texte
        $texte_avant_parenthese = trim($matches[1]);
        if ($texte_avant_parenthese !== '') {
            return $texte_avant_parenthese;
        }
    }
    // Si pas de texte avant ou pas de parenthèse, on retourne tel quel
    return $poule_nom;
}

// Ajout de script JavaScript pour gérer le chargement
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Masquer l'indicateur de chargement une fois que la page est chargée
    const loadingIndicator = document.getElementById('loading-indicator');
    if (loadingIndicator) {
        loadingIndicator.style.display = 'none';
    }
});

window.addEventListener('beforeunload', function() {
    // Afficher l'indicateur de chargement lors de la navigation
    const loadingIndicator = document.getElementById('loading-indicator');
    if (loadingIndicator) {
        loadingIndicator.style.display = 'flex';
    }
});

// Fonction pour afficher l'indicateur de chargement
function showLoading() {
    const loadingIndicator = document.getElementById('loading-indicator');
    if (loadingIndicator) {
        loadingIndicator.style.display = 'flex';
    }
}

// Ajouter l'événement de clic pour tous les liens pertinents
document.addEventListener('DOMContentLoaded', function() {
    const links = document.querySelectorAll('a[href*="/home-division/"]');
    links.forEach(link => {
        link.addEventListener('click', showLoading);
    });
});
</script>

<!-- Indicateur de chargement -->
<div id="loading-indicator">
    <i class="fas fa-spinner"></i>
    <span>Chargement</span>
</div>

<main class="container">
    <!-- En-tête de la page -->
    <div class="playoffs-header">
        <h1 class="playoffs-title">
            <img src="<?= esc_url($equipe->Logo_Club) ?: 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg'; ?>"
                alt="Logo du club"
                style="max-width: 80px; vertical-align: middle; margin-right: 15px;">
            <?= htmlspecialchars($equipe->Nom_equipe) ?>
        </h1>
    </div>

    <?php if (!empty($grouped_matches)) : ?>
        <?php foreach ($grouped_matches as $poule_nom => $data) : ?>
            <?php
                $matches     = $data['matches'];
                $phase_nom   = $data['phase_nom'];
                $poule_id    = $data['poule_id'];
                $phase_id    = $data['phase_id'];
                $is_playoff  = false;
                
                // Détecter si c'est un playoff
                foreach ($matches as $m) {
                    if ($m->poule_type === 'Classement' || $m->phase_type === 'playoff') {
                        $is_playoff = true;
                        break;
                    }
                }

                // Nettoyage du nom de poule
                $poule_nom_clean = nettoyer_poule_nom($poule_nom);
            ?>

            <!-- Table des matchs pour cette poule -->
            <table class="matches-table">
                <!-- En-tête de poule -->
                <thead>
                    <tr>
                        <th colspan="7" class="match-header">
                            <div class="match-poule-name">
                                <?php if ($is_playoff) : ?>
                                    <a href="/home-division/playoffs/?id_tournoi=<?= $id_tournoi ?>&phase=<?= $phase_id ?>&poule=<?= $poule_id ?>" style="color: black;font-size: 1.2em;" onclick="showLoading()">
                                        <?= htmlspecialchars($phase_nom) ?> – <?= htmlspecialchars($poule_nom_clean) ?>
                                    </a>
                                <?php else : ?>
                                    <a href="/home-division/poules/?id_tournoi=<?= $id_tournoi ?>&poule=<?= $poule_id ?>" style="color: black;font-size: 1.2em;" onclick="showLoading()">
                                        <?= htmlspecialchars($phase_nom) ?> – <?= htmlspecialchars($poule_nom_clean) ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matches as $match) : ?>
                        <?php
                        $equipe1 = $match->Nom_Equipe1 ?: ($match->poule_origin_nom1 . ' ' . $match->classement_origin1 . ($match->classement_origin1 == 1 ? 'er' : 'ème'));
                        $equipe2 = $match->Nom_Equipe2 ?: ($match->poule_origin_nom2 . ' ' . $match->classement_origin2 . ($match->classement_origin2 == 1 ? 'er' : 'ème'));

                        $logo_club1 = !empty($match->Logo_Club1) ? esc_url($match->Logo_Club1) : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';
                        $logo_club2 = !empty($match->Logo_Club2) ? esc_url($match->Logo_Club2) : 'https://pbs.twimg.com/media/EXfWi8ZXQAAdHIa.jpg';

                        // Détection de la langue
                        $lang = hoplacup_get_current_lang();

                        // Traductions des jours selon la langue
                        $jours_traduits = [
                            'fr' => [
                                'Monday'    => 'Lundi',
                                'Tuesday'   => 'Mardi',
                                'Wednesday' => 'Mercredi',
                                'Thursday'  => 'Jeudi',
                                'Friday'    => 'Vendredi',
                                'Saturday'  => 'Samedi',
                                'Sunday'    => 'Dimanche'
                            ],
                            'en' => [
                                'Monday'    => 'Monday',
                                'Tuesday'   => 'Tuesday',
                                'Wednesday' => 'Wednesday',
                                'Thursday'  => 'Thursday',
                                'Friday'    => 'Friday',
                                'Saturday'  => 'Saturday',
                                'Sunday'    => 'Sunday'
                            ],
                            'de' => [
                                'Monday'    => 'Montag',
                                'Tuesday'   => 'Dienstag',
                                'Wednesday' => 'Mittwoch',
                                'Thursday'  => 'Donnerstag',
                                'Friday'    => 'Freitag',
                                'Saturday'  => 'Samstag',
                                'Sunday'    => 'Sonntag'
                            ]
                        ];

                        $jours_localises = $jours_traduits[$lang] ?? $jours_traduits['fr'];

                        // Formatage de la date et de l'heure
                        if (!empty($match->Horaire_depart)) {
                            $ts     = strtotime($match->Horaire_depart);
                            $jour_en = date('l', $ts); // Exemple : Monday
                            $jour   = $jours_localises[$jour_en] ?? $jour_en;
                            $date   = date('d-m', $ts);
                            $heure  = date('H:i', $ts);
                            $date_formatted = "$jour $date – $heure";
                        } else {
                            $date_formatted = ($lang === 'en') ? 'Date not set' : (($lang === 'de') ? 'Datum nicht festgelegt' : 'Date non définie');
                        }

                        $terrain = $match->Terrain ? htmlspecialchars($match->Terrain) : htmlspecialchars(TERRAIN_NON_DEFINI);

                        ?>

                        
                        <!-- Date et lieu du match -->
                        <tr>
                            <td colspan="7" class="match-header">
                                <div class="match-details">
                                    <span style="color: black;font-weight:bold;"><?= $date_formatted ?></span> • <span class="match-venue"><?= $terrain ?></span>
                                </div>
                            </td>
                        </tr>

                        <!-- Équipe 1 vs Équipe 2 -->
                        <tr class="equipe-info">
                            <!-- Logo Équipe 1 -->
                            <td class="logoEquipe">
                                <img src="<?= $logo_club1 ?>" alt="Logo <?= htmlspecialchars($equipe1) ?>">
                            </td>

                            <!-- Nom Équipe 1 -->
                            <td class="nomEquipe">
                                <a href="/home-division/equipes?id_tournoi=<?= $tournoi_id ?>&id_equipe=<?= $match->Id_eq1 ?>" onclick="showLoading()">
                                    <?= htmlspecialchars($equipe1) ?>
                                </a>
                            </td>

                            <!-- Score Équipe 1 -->
                            <td class="scoreEquipe"><?= isset($match->Score_e1) ? htmlspecialchars($match->Score_e1) : '' ?></td>
                            
                            <!-- Séparateur -->
                            <td class="separateur1">-</td>
                            
                            <!-- Score Équipe 2 -->
                            <td class="scoreEquipe"><?= isset($match->Score_e2) ? htmlspecialchars($match->Score_e2) : '' ?></td>

                            <!-- Nom Équipe 2 -->
                            <td class="nomEquipe">
                                <a href="/home-division/equipes?id_tournoi=<?= $tournoi_id ?>&id_equipe=<?= $match->Id_eq2 ?>" onclick="showLoading()">
                                    <?= htmlspecialchars($equipe2) ?>
                                </a>
                            </td>

                            <!-- Logo Équipe 2 -->
                            <td class="logoEquipe">
                                <img src="<?= $logo_club2 ?>" alt="Logo <?= htmlspecialchars($equipe2) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>
    <?php else: ?>
        <!-- Message si aucun match n'est planifié -->
        <div class="no-matches">
            <div class="no-matches-icon">
                <i class="fas fa-calendar-times"></i>
            </div>
            <div class="no-matches-text">
                Aucun match planifié pour cette équipe.
            </div>
        </div>
    <?php endif; ?>

    <!-- Section pour le classement si nécessaire -->
    <div class="section-spacer"></div>
</main>