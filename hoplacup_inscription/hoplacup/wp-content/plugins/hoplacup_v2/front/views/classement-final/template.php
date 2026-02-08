<main class="container">
  <div class="classement-container container-medium">
    <h1 class="classement-title" id="classement-title">
      <?= CLASSEMENT_FINAL ?>
    </h1>
    <div id="classement-content" class="loading"></div>
  </div>
</main>

<script>

jQuery(function($){
  const tournoiId   = <?php echo json_encode($tournoi_id); ?>;
  const initialMode = '<?php echo esc_js($mode); ?>'; // 'cup' ou 'general'

  function chargerClassement(){
    $('#classement-content').addClass('loading');
    $.post(ajaxurl, {
      action: 'ajax_get_classement_tournoi',
      tournoi_id: tournoiId,
      display_mode: initialMode
    })
    .done(res => res.success && render(res.data))
    .always(() => $('#classement-content').removeClass('loading'));
  }

  // Vérifie si une position générale est en attente
  function estPositionEnAttente(positionGen, poules_en_attente) {
    if (!poules_en_attente || !poules_en_attente.length) return false;
    return poules_en_attente.some(plage => {
      const [debut, fin] = plage.split('-').map(Number);
      return positionGen >= debut && positionGen <= fin;
    });
  }

  // Vérifie si, parmi les positions 1-3, aucune n'est en attente
  function verifierPodiumGeneral(generalTable, poules_en_attente) {
    const top3 = generalTable.filter(e => [1,2,3].includes(e.position));
    return top3.every(e => !estPositionEnAttente(e.position, poules_en_attente));
  }

  function verifierPodiumCup(cupTable, generalTable, poules_en_attente) {
    const top3Cup = cupTable.filter(e => [1,2,3].includes(e.position_cup));
    return top3Cup.every(team => {
      const gen = generalTable.find(g => g.id === team.id);
      return gen && !estPositionEnAttente(gen.position, poules_en_attente);
    });
  }

  function buildPodiumFrom(list, defaultLogo, mode) {
    // Ne garder que les trois premiers de la coupe, et trier selon position_cup
          let podiumTeams = list
        .filter(e => [1, 2, 3].includes(e.position))
        .sort((a, b) => a.position - b.position);

    if (mode === 'cup') {
      podiumTeams = list
        .filter(e => [1, 2, 3].includes(e.position_cup))
        .sort((a, b) => a.position_cup - b.position_cup);
    }


    if (!podiumTeams.length) {
      return '<div class="podium-not-available"><p>Podium non disponible.</p></div>';
    }

    let html = '<div class="podium-container">';
    podiumTeams.forEach(e => {
      const pos = e.position_cup ?? e.position;
      const cls = pos === 1 ? 'first'
                : pos === 2 ? 'second'
                            : 'third';
      const logo = e.club_logo || defaultLogo;

      html += `
        <div class="podium-item ${cls}">
          <div class="medal">
            <img src="${logo}"
                alt="Logo équipe" class="club-logo">
          </div>
          <div class="position-number">${pos}</div>
          <div class="team-name">${e.nom}</div>
          <div class="podium-base"></div>
        </div>`;
    });
    html += '</div>';

    return html;
  }

  // Ligne "En attente du match de classement" améliorée
  function buildAttenteRow(cupPosition) {
    return `
      <tr class="equipe-row equipe-attente">
        <td class="text-center position-cell">
          <div class="position-indicator pending">${cupPosition}</div>
        </td>
        <td class="team-cell" colspan="5">
          <div class="container_info attente-match">
            <div class="pending-icon"></div>
            <span class="team-name"><?= ABG_EN_ATTENTE ?></span>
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

  // Construire la table générale (mode "general")
  function buildGeneralTable(generalTable, poules_en_attente) {
    if (!generalTable.length) {
      return '<div class="no-data-message"><p>Aucune donnée de classement disponible pour le moment.</p></div>';
    }
    const totalPos = Math.max(generalTable.length, ...generalTable.map(e => e.position));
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
    for (let pos = 1; pos <= totalPos; pos++) {
      if (estPositionEnAttente(pos, poules_en_attente)) {
        s += buildAttenteRow(pos);
      } else {
        const e = generalTable.find(x => x.position === pos);
        if (e) {
          const posClass = pos===1?"gold":pos===2?"silver":pos===3?"bronze":"standard";
          const resultatsHtml = formatDerniersResultats(e.resultats);
          s += `
            <tr class="equipe-row">
              <td class="text-center position-cell">
                <div class="position-indicator ${posClass}">${pos}</div>
              </td>
              <td class="team-cell">
                <div class="container_info">
                  <img src="${e.club_logo||'/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png'}"
                       alt="Logo équipe" class="club-logo">
                  <span class="team-name">${e.nom}</span>
                </div>
              </td>
              <td class="club-cell">${e.club_nom}</td>
              <td class="division-cell">${e.division}</td>
              <td class="form-cell">${e.matchs_joues}</td>
              <td class="stats-cell">
                <div class="stats-container">
                  <div class="resultats-inline">${resultatsHtml}</div>
                  <div class="stats-details">
                    <span class="buts-marques"><?= ABG_BUTS_MARQUES ?>: ${e.buts_marques}</span>
                    <span class="buts-encaisses"><?= ABG_BUTS_ENCAISSES ?>: ${e.buts_encaisses}</span>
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

  // Construire une section Cup
  function buildCupSection(cupTable, title, cssClass, logo, poules_en_attente, generalTable){
    if (!cupTable.length) {
      return `
        <section class="cup-section ${cssClass}">
          <h2 class="${cssClass}">
            <img src="${logo}" alt="Mascotte ${title.toLowerCase()}" class="club-logo2">
            ${title}
          </h2>
          <p class="no-teams-message">Aucune équipe disponible pour cette cup.</p>
        </section>`;
    }

    // Positions en attente pour cette cup
    const positionsEnAttente = extrairePositionsAttenteCup(cupTable, generalTable, poules_en_attente);
    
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

    // Podium Cup
    const showCupPodium = verifierPodiumCup(cupTable, generalTable, poules_en_attente);
    const podiumHtml = showCupPodium
      ? buildPodiumFrom(cupTable, logo, 'cup')
      : `<div class="podium-pending">
          <div class="pulse-icon"></div>
          <p>Podium en attente des matches de classement</p>
         </div>`;

    let s = `
      <section class="cup-section ${cssClass}">
        <h2 class="${cssClass}">
          <img src="${logo}" alt="Mascotte ${title.toLowerCase()}" class="club-logo2">
          ${title}
        </h2>
        ${banniereAttente}
        ${podiumHtml}
        <table class="classement-general-table remaining-teams ${cssClass}-table">
          <thead>
            <tr>
              <th width="5%"><?= ABG_POSITION ?></th>
              <th width="30%"><?= EQUIPE ?></th>
              <th width="15%"><?= CLUB ?></th>
              <th width="10%"><?= DIVISION ?></th>
              <th width="10%"><?= MATCHS ?></th>
              <th width="30%"><?= PERFORMANCE ?></th>
            </tr>
          </thead>
          <tbody>`;

    cupTable
      .sort((a,b) => a.position - b.position)
      .forEach(team => {
        const cupPos = team.position_cup;
        const gen = generalTable.find(e => e.id === team.id);
        const posGen = gen ? gen.position : null;

        if (posGen !== null && estPositionEnAttente(posGen, poules_en_attente)) {
          s += buildAttenteRow(cupPos);
        } else {
          const posClass = cupPos===1?"gold":cupPos===2?"silver":cupPos===3?"bronze":"standard";
          const resultatsHtml = formatDerniersResultats(gen?.resultats);
          const logoToUse = team.club_logo || logo;
          s += `
            <tr class="equipe-row ${cssClass}-row">
              <td class="text-center position-cell">
                <div class="position-indicator ${posClass}">${cupPos}</div>
              </td>
              <td class="team-cell">
                <div class="container_info">
                  <img src="${logoToUse}" alt="Logo équipe" class="club-logo">
                  <div class="team-info">
                    <span class="team-name">${team.nom}</span>
                  </div>
                </div>
              </td>
              <td class="club-cell">${team.club_nom}</td>
              <td class="division-cell">${team.division}</td>
              <td class="form-cell">${gen ? gen.matchs_joues : 0}</td>
              <td class="stats-cell">
                <div class="stats-container">
                  <div class="resultats-inline">${resultatsHtml}</div>
                  <div class="stats-details">
                    <span class="buts-marques"><?= ABG_BUTS_MARQUES ?>: ${gen?.buts_marques||0}</span>
                    <span class="buts-encaisses"><?= ABG_BUTS_ENCAISSES ?>: ${gen?.buts_encaisses||0}</span>
                  </div>
                </div>
              </td>
            </tr>`;
        }
      });

    s += `
          </tbody>
        </table>
      </section>`;
    return s;
  }

  function extraireMatchesEnAttente(data) {
    return data.poules_en_attente || [];
  }

  // Render modifié avec le message de tournoi non finalisé
  function render(data){
    const isCup = data.display_mode === 'cup';
    const poules_en_attente = extraireMatchesEnAttente(data);
    const general = data.classement_final || [];

    let html = '';

    // Affichage du message quand le tournoi n'est pas finalisé
    if (!data.tournoi_finalise) {
      html += `
        <div class="classement-non-finalise">
          <div class="message-attente">
            <h3><?= MATCHS_CLASSEMENT_NON_DEBUTES ?></h3>
            <p><?= PATIENTEZ ?></p>
          </div>
        </div>`;
      
      // On n'affiche PAS le contenu en dessous si le tournoi n'est pas finalisé
      $('#classement-content').html(html);
      return;
    }

    if (isCup) {
      html += buildCupSection(data.classement_hopla_table||[],   'Hopla Cup',   'hopla',   '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png',   poules_en_attente, general);
      html += buildCupSection(data.classement_castor_table||[], 'Castor Cup',  'castor',  '/wp-content/plugins/hoplacup/images/mascotte-castor-nobg.png', poules_en_attente, general);
      html += buildCupSection(data.classement_hamster_table||[], 'Hamster Cup','hamster','/wp-content/plugins/hoplacup/images/mascotte-hamster-nobg.png', poules_en_attente, general);
    } else {
      // podium général au-dessus
      if (verifierPodiumGeneral(general, poules_en_attente)) {
        html += buildPodiumFrom(general, '/wp-content/plugins/hoplacup/images/mascotte-hopla-nobg.png');
      } else {
        html += `
          <div class="podium-pending">
            <div class="pulse-icon"></div>
            <p>Podium en attente des matches de classement</p>
          </div>`;
      }
      
      // classement général
      html += buildGeneralTable(general, poules_en_attente);
    }

    // footer
    html += `
      <div class="classement-footer">
        <div class="stats-legend">
          <div class="legend-item"><span class="legend-bullet victoire"><?= ABG_VICTOIRES ?></span> <?= VICTOIRES ?></div>
          <div class="legend-item"><span class="legend-bullet defaite"><?= ABG_DEFAITES ?></span> <?= DEFAITES ?></div>
          <div class="legend-item"><span class="legend-bullet nul"><?= ABG_NULS ?></span> <?= NULS ?></div>
          <div class="legend-item"><span class="legend-bullet"><?= ABG_BUTS_MARQUES ?></span> <?= BUTS_MARQUES ?></div>
          <div class="legend-item"><span class="legend-bullet"><?= ABG_BUTS_ENCAISSES ?></span> <?= BUTS_ENCAISSES ?></div>
        </div>
      </div>`;
    $('#classement-content').html(html);
  }

  chargerClassement();
});
</script>