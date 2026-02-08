// script pour le formulaire d'ajout de participant qui utilise AJAX Wordpress
(function() {
    'use strict';
    
    const form = document.getElementById('participant-form');
    if (!form) {
        console.log('Formulaire non trouvé');
        return;
    }
    
    // gérer le fichier droit à l'image
    const fileInput = document.getElementById('droit_image');
    const clearBtn = document.getElementById('clear-file');
    const fileInfo = document.getElementById('file-info');
    
    if (fileInput && clearBtn) {
        // afficher le bouton X quand un fichier est sélectionné
        fileInput.addEventListener('change', function(e) {
            if (this.files && this.files.length > 0) {
                const file = this.files[0];
                clearBtn.style.display = 'inline-block';
                if (fileInfo) {
                    const sizeKB = (file.size / 1024).toFixed(2);
                    fileInfo.textContent = `📎 ${file.name} (${sizeKB} KB)`;
                    fileInfo.style.color = '#28a745';
                }
            }
        });
        
        // bouton x pour supprimer le fichier
        clearBtn.addEventListener('click', function() {
            fileInput.value = '';
            clearBtn.style.display = 'none';
            if (fileInfo) {
                fileInfo.textContent = '';
            }
        });
    }
    
    // gérer la soumission du formulaire
    form.addEventListener('submit', handleFormSubmit);
    
    function handleFormSubmit(e) {
        e.preventDefault();
        
        // vérifier que hoplacupData existe
        if (typeof hoplacupData === 'undefined' || !hoplacupData.ajax_url) {
            alert('Erreur: Configuration manquante. Rechargez la page.');
            return;
        }
        
        // récupérer les données du formulaire
        const formData = new FormData(form);
        
        // détecter le mode (create ou edit)
        const mode = form.getAttribute('data-mode') || 'create';
        const action = mode === 'edit' ? 'hoplacup_update_participant' : 'hoplacup_save_participant';
        
        // ajouter l'action AJAX et le nonce
        formData.append('action', action);
        formData.append('nonce', hoplacupData.nonce);
        
        // DEBUG: vérifier si le fichier est présent
        const fileInput = document.getElementById('droit_image');
        if (fileInput && fileInput.files.length > 0) {
            console.log('Fichier détecté:', fileInput.files[0].name, fileInput.files[0].size, 'bytes');
        } else {
            console.log('Aucun fichier sélectionné');
        }
        
        // vérifier que participant_id est bien présent en mode edit
        if (mode === 'edit') {
            const participantIdInput = form.querySelector('input[name="participant_id"]');
            if (participantIdInput && participantIdInput.value) {
                console.log('Participant ID trouvé:', participantIdInput.value);
            } else {
                console.error('ERREUR: participant_id manquant en mode edit !');
                alert('Erreur: ID du participant manquant');
                return;
            }
        }
        
        console.log('Données à envoyer:');
        for (let [key, value] of formData.entries()) {
            console.log(`  ${key}:`, value);
        }
        
        // afficher un loader sur le bouton
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = '⏳ Enregistrement...';
        
        // envoyer via AJAX Wordpress avec XMLHttpRequest (meilleur pour les fichiers)
        const xhr = new XMLHttpRequest();
        
        xhr.open('POST', hoplacupData.ajax_url, true);
        
        xhr.onload = function() {
            console.log('Réponse brute:', xhr.responseText);
            
            try {
                const result = JSON.parse(xhr.responseText);
                console.log('Résultat:', result);
                
                if (result.success) {
                    alert('✓ ' + result.data.message);
                    // rediriger vers la liste de l'équipe
                    const equipeId = formData.get('equipe_id');
                    window.location.href = '?page=hoplacup-inscription-settings&view=equipe-list&equipe_id=' + equipeId;
                } else {
                    alert('Erreur : ' + (result.data.message || 'Une erreur est survenue'));
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            } catch (e) {
                console.error('Erreur parse JSON:', e);
                alert('Erreur : Réponse invalide du serveur');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        };
        
        xhr.onerror = function() {
            alert('Erreur de connexion');
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        };
        
        xhr.send(formData);
    }
    
})();
