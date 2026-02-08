// script pour gérer la suppression de participants
(function() {
    'use strict';
    
    // gérer tous les boutons de suppression
    const deleteButtons = document.querySelectorAll('.btn-delete');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const participantId = this.getAttribute('data-participant-id');
            const participantName = this.getAttribute('data-participant-name');
            
            // confirmation avant suppression
            if (!confirm(`Êtes-vous sûr de vouloir supprimer ${participantName} ?\n\nCette action est irréversible.`)) {
                return;
            }
            
            // vérifier que hoplacupData existe
            if (typeof hoplacupData === 'undefined' || !hoplacupData.ajax_url) {
                alert('Erreur: Configuration manquante.');
                return;
            }
            
            // préparer les données
            const formData = new FormData();
            formData.append('action', 'hoplacup_delete_participant');
            formData.append('nonce', hoplacupData.nonce);
            formData.append('participant_id', participantId);
            
            // désactiver le bouton pendant la suppression
            button.disabled = true;
            button.textContent = '⏳';
            
            // envoyer via AJAX
            fetch(hoplacupData.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('✓ ' + result.data.message);
                    // recharger la page pour voir les changements
                    window.location.reload();
                } else {
                    alert('Erreur : ' + (result.data.message || 'Une erreur est survenue'));
                    button.disabled = false;
                    button.textContent = '🗑️';
                }
            })
            .catch(error => {
                alert('Erreur de connexion : ' + error.message);
                button.disabled = false;
                button.textContent = '🗑️';
            });
        });
    });
    
})();
