// fonction pour ouvrir le modal et charger les données
async function ouvrirModalModification(participantId, type) {
    const modal = document.getElementById('modal-modifier-participant');
    const title = document.getElementById('modal-title');
    
    // afficher le type dans le titre
    const typeLabels = {
        'joueur': 'Joueur',
        'coach': 'Coach',
        'accompagnateur': 'Accompagnateur'
    };
    title.textContent = `Modifier le ${typeLabels[type] || 'participant'}`;
    
    try {
        // charger les données du participant via l'api rest
        const response = await fetch(`/wp-json/hoplacup/v3/participants/${participantId}`);
        
        if (!response.ok) {
            throw new Error('Erreur lors du chargement');
        }
        
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'Erreur de chargement');
        }
        
        const participant = result.participant;
        
        // stocker l'id et le type
        document.getElementById('participant-id').value = participant.id;
        document.getElementById('participant-type').value = participant.type_participant;
        
        // remplir les champs communs
        document.getElementById('edit-nom').value = participant.nom || '';
        document.getElementById('edit-prenom').value = participant.prenom || '';
        document.getElementById('edit-taille-tshirt').value = participant.taille_tshirt || '';
        document.getElementById('edit-regime').value = participant.regime_alimentaire || '';
        
        // afficher/masquer les champs selon le type
        const joueurFields = document.getElementById('joueur-fields');
        const adulteFields = document.getElementById('adulte-fields');
        
        if (type === 'joueur') {
            joueurFields.style.display = 'block';
            adulteFields.style.display = 'none';
            
            // remplir les champs joueur
            document.getElementById('edit-date-naissance').value = participant.date_naissance || '';
            document.getElementById('edit-genre').value = participant.genre || '';
            document.getElementById('edit-numero-licence').value = participant.numero_licence || '';
            document.getElementById('edit-allergies').value = participant.allergies || '';
            document.getElementById('edit-droit-image').value = participant.droit_image_url || '';
        } else {
            joueurFields.style.display = 'none';
            adulteFields.style.display = 'block';
            
            // remplir les champs adulte
            document.getElementById('edit-telephone').value = participant.telephone || '';
            document.getElementById('edit-email').value = participant.email || '';
        }
        
        // afficher le modal
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        
    } catch (error) {
        console.error('Erreur:', error);
        alert('Erreur lors du chargement des données du participant');
    }
}

// fonction pour fermer le modal
function fermerModalModification() {
    const modal = document.getElementById('modal-modifier-participant');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('form-modifier-participant').reset();
}

// ajouter les événements au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // ajouter les événements de clic sur tous les boutons "modifier"
    document.querySelectorAll('.btn-modifier').forEach(button => {
        button.addEventListener('click', function() {
            const participantId = this.getAttribute('data-participant-id');
            const type = this.getAttribute('data-type');
            ouvrirModalModification(participantId, type);
        });
    });
    
    // fermer le modal en cliquant sur l'overlay
    const modal = document.getElementById('modal-modifier-participant');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                fermerModalModification();
            }
        });
    }
    
    // gestionnaire de soumission du formulaire
    const form = document.getElementById('form-modifier-participant');
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const participantId = document.getElementById('participant-id').value;
            const submitBtn = e.target.querySelector('button[type="submit"]');
            
            // désactiver le bouton pendant l'envoi
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enregistrement...';
            
            try {
                // préparer les données
                const formData = {
                    nom: document.getElementById('edit-nom').value,
                    prenom: document.getElementById('edit-prenom').value,
                    taille_tshirt: document.getElementById('edit-taille-tshirt').value,
                    regime_alimentaire: document.getElementById('edit-regime').value
                };
                
                // ajouter les champs conditionnels selon le type
                const type = document.getElementById('participant-type').value;
                
                if (type === 'joueur') {
                    formData.date_naissance = document.getElementById('edit-date-naissance').value;
                    formData.genre = document.getElementById('edit-genre').value;
                    formData.numero_licence = document.getElementById('edit-numero-licence').value;
                    formData.allergies = document.getElementById('edit-allergies').value;
                    formData.droit_image_url = document.getElementById('edit-droit-image').value;
                } else {
                    formData.telephone = document.getElementById('edit-telephone').value;
                    formData.email = document.getElementById('edit-email').value;
                }
                
                // envoyer via l'api rest
                const response = await fetch(`/wp-json/hoplacup/v3/participants/update/${participantId}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (response.ok && result.success) {
                    alert('Participant modifié avec succès !');
                    fermerModalModification();
                    // recharger la page pour afficher les nouvelles données
                    window.location.reload();
                } else {
                    throw new Error(result.message || 'Erreur lors de la sauvegarde');
                }
                
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de la sauvegarde : ' + error.message);
            } finally {
                // réactiver le bouton
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fa-solid fa-save"></i> Enregistrer';
            }
        });
    }
});
document.addEventListener('DOMContentLoaded', () => {

    btn_supprimer=document.querySelectorAll(".btn-delete");
    btn_supprimer.forEach (btn=>{
        
        btn.addEventListener("click",async()=>{
            const participant_id=btn.dataset.id
            if (!confirm("Voulez-vous vraiment supprimer le participant?")) return;
            await delete_participant(participant_id)
            update_counts()
        })
    })
})

 function update_counts() {

    const sections = document.querySelectorAll('.participants-section');

    sections.forEach(section => {

        const span_h2 = section.querySelector('h2 span');
        if (!span_h2) return;

        const rows = section.querySelectorAll('tbody tr');
        span_h2.textContent = rows.length;
    });
}

async function delete_participant (id){
    try{
        const response = await fetch(`/wp-json/hoplacup/v3/participants/delete/${id}`,
        {
            method:'DELETE',
            headers:{
                'Content-Type':'application/json',
            }
        })
        const confirmation = await response.json();

        if(response.ok){
            alert (confirmation.message)
            window.location.reload();
        }else{
            console.error(confirmation);
            alert ("erreur lors de la suppression du participant");
        }
    }catch(err){
        console.error(err);
        alert("erreur réseau ou serveur");
    }

}

// ============================================
// FONCTIONS UPLOAD/DELETE PDF DROIT À L'IMAGE
// ============================================

/**
 * Upload le PDF droit à l'image
 */
async function uploadPdf() {
    const input = document.getElementById('input-pdf');
    const btn = document.getElementById('btn-upload');
    const feedback = document.getElementById('feedback-pdf');
    
    if (!input || !input.files.length) {
        feedback.textContent = 'Veuillez sélectionner un fichier PDF.';
        feedback.style.color = '#dc3545';
        return;
    }

    const file = input.files[0];
    
    if (file.type !== 'application/pdf') {
        feedback.textContent = 'Seuls les fichiers PDF sont acceptés.';
        feedback.style.color = '#dc3545';
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Envoi en cours...';
    feedback.textContent = '';

    const formData = new FormData();
    formData.append('pdf', file);

    try {
        const response = await fetch(`/wp-json/hoplacup/v3/equipes/${window.equipeId}/droit-image`, {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (response.ok && result.success) {
            feedback.textContent = 'Réussit !' + result.message;
            feedback.style.color = '#28a745';
            setTimeout(() => window.location.reload(), 1000);
        } else {
            throw new Error(result.message || 'Erreur lors de l\'upload');
        }
    } catch (error) {
        console.error('Erreur upload:', error);
        feedback.textContent = 'échec du téléchargement ' + error.message;
        feedback.style.color = '#dc3545';
        btn.disabled = false;
        btn.textContent = ' Téléverser le PDF';
    }
}

/**
 * Supprimer le PDF droit à l'image
 */
async function deletePdf() {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce document ?')) {
        return;
    }
    
    try {
        const response = await fetch(`/wp-json/hoplacup/v3/equipes/${window.equipeId}/droit-image`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        });

        const result = await response.json();

        if (response.ok && result.success) {
            alert('Document supprimé avec succès');
            window.location.reload();
        } else {
            throw new Error(result.message || 'Erreur lors de la suppression');
        }
    } catch (error) {
        console.error('Erreur suppression:', error);
        alert('Erreur: ' + error.message);
    }
}