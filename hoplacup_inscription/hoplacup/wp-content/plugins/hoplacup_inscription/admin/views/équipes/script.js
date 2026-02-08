document.addEventListener('DOMContentLoaded', function() {
    const deleteButtons = document.querySelectorAll('.btn-supprimer-equipe');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            const equipeId = this.getAttribute('data-equipe-id');
            const equipeNom = this.getAttribute('data-equipe-nom');
            
            if (!equipeId) {
                console.error('ID équipe manquant');
                return;
            }
            
          
            const confirmation = confirm(
                `Voulez-vous vraiment supprimer l'équipe "${equipeNom}" ?\n\n` +
                `Cette action est irréversible et supprimera :\n` +
                `• L'équipe\n` +
                `• Tous les participants associés\n` +
                `Confirmez-vous la suppression ?`
            );
            
            if (!confirmation) {
                return;
            }
            
         
            this.disabled = true;
            this.style.opacity = '0.5';
            this.style.cursor = 'not-allowed';
            
            
            const formData = new FormData();
            formData.append('action', 'hoplacup_delete_equipe');
            formData.append('equipe_id', equipeId);
            formData.append('nonce', hoplacupData.nonce);
            
            fetch(hoplacupData.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur HTTP: ' + response.status);
                }
                return response.text();
            })
            .then(text => {
                console.log('Réponse brute:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    console.error('Erreur parsing JSON:', e);
                    console.error('Texte reçu:', text);
                    throw new Error('La réponse n\'est pas du JSON valide');
                }
            })
            .then(result => {
                if (result.success) {
                    
                    alert((result.data.message || 'Équipe supprimée avec succès !'));
                    
                    
                    window.location.reload();
                } else {
                    
                    alert((result.data || 'Erreur lors de la suppression'));
                    
                    
                    this.disabled = false;
                    this.style.opacity = '1';
                    this.style.cursor = 'pointer';
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur de connexion au serveur');
                
                
                this.disabled = false;
                this.style.opacity = '1';
                this.style.cursor = 'pointer';
            });
        });
    });
});
