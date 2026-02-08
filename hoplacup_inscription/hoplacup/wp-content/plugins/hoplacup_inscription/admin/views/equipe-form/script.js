document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('equipe-form');
    const submitBtn = document.getElementById('submit-btn');
    const formMessage = document.getElementById('form-message');
    const fileInput = document.getElementById('droit_image');
    const clearBtn = document.getElementById('clear-file');
    const fileInfo = document.getElementById('file-info');

    if (!form) return;

    if (fileInput && clearBtn) {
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
        
        clearBtn.addEventListener('click', function() {
            fileInput.value = '';
            clearBtn.style.display = 'none';
            if (fileInfo) {
                fileInfo.textContent = '';
            }
        });
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const isUpdate = form.querySelector('input[name="equipe_id"]') !== null;
        
        submitBtn.disabled = true;
        submitBtn.textContent = isUpdate ? 'Mise à jour en cours...' : 'Création en cours...';
        formMessage.style.display = 'none';

        const formData = new FormData(form);
        formData.append('action', 'hoplacup_save_equipe');
        formData.append('nonce', hoplacupData.nonce);

        if (fileInput && fileInput.files.length > 0) {
            console.log('Fichier détecté:', fileInput.files[0].name, fileInput.files[0].size, 'bytes');
        }

        try {
            const response = await fetch(hoplacupData.ajax_url, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            console.log('Résultat:', result);

            if (result.success) {
                showMessage(result.data.message || (isUpdate ? 'Équipe mise à jour avec succès !' : 'Équipe créée avec succès !'), 'success');
                
                setTimeout(() => {
                    window.location.href = '?page=hoplacup-inscription-settings&view=équipes';
                }, 1500);
            } else {
                showMessage(result.data || 'Une erreur est survenue', 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = isUpdate ? 'Mettre à jour l\'équipe' : 'Créer l\'équipe';
            }
        } catch (error) {
            console.error('Erreur:', error);
            showMessage('Erreur de connexion au serveur', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = isUpdate ? 'Mettre à jour l\'équipe' : 'Créer l\'équipe';
        }
    });

    function showMessage(message, type) {
        formMessage.textContent = message;
        formMessage.className = 'form-message ' + type;
        formMessage.style.display = 'block';
    }
});
