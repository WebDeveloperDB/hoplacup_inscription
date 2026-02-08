function voirDetails(equipe_id) {
    window.location.href = '/inscription/equipes/details?id=' + equipe_id;
}

async function validate(equipe_id) {
    // Validate
    let equipe = equipes.find(e => Number(e.id) === equipe_id); // Modifier pour API
    let participant_equipe = equipe.participants;

    let joueurs = participant_equipe.filter(p => p.role === 'joueur');
    let coachs = participant_equipe.filter(p => p.role === 'coach');
    let accompagnateurs = participant_equipe.filter(p => p.role === 'accompagnateur');

    if (equipe.statut_inscription === "1") {
        alert("L'équipe est déjà validée.");
        return;
    }

    if (joueurs.length < 7 || joueurs.length > 15 || coachs.length < 1 || coachs.length > 2 || accompagnateurs.length > 2) {
        alert("L'équipe doit avoir entre 7 et 15 joueurs, entre 1 et 2 coachs et maximum 2 accompagnateurs pour être validée");
        return;
    }

    if (!equipe.nom_equipe || equipe.nom_equipe === '') {
        alert("Le nom de l'équipe est obligatoire pour valider l'équipe");
        return;
    }

    if (!equipe.niveau) {
        alert("La catégorie de l'équipe est obligatoire pour valider l'équipe");
        return;
    }

    if (!equipe.mode_transport || equipe.mode_transport === '') {
        alert("Le mode de transport de l'équipe est obligatoire pour valider l'équipe");
        return;
    }

    if (confirm("Êtes-vous sûr de vouloir valider cette équipe ?")) { // Peut être modifier et utiliser sweetalert..
        const request = await fetch(site_url + '/wp-json/hoplacup/v3/equipes/validate/' + equipe_id, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
            },
        })

        if (request.ok) {
            const equipe_status = document.getElementById('equipe_status_' + equipe_id);
            const equipe_footer = document.getElementById('equipe_footer_' + equipe_id);

            equipe_status.classList.remove('status-incomplete'); equipe_status.classList.add('status-validee'); equipe.statut_inscription = "1"; equipe_status.innerText = "Validée";
            equipe_footer.innerHTML = ""; equipe_footer.innerHTML = `<button class="btn btn-secondary" onclick="voirDetails(${equipe_id})">Voir détails</button>`
        } else {
            alert("Une erreur est survenue");
            return;
        }
        alert("L'équipe a été validée avec succès.");
    }
}