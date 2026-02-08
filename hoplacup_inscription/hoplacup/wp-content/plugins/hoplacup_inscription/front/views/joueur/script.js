function addPlayerRow() {
    const template = document.querySelector('.player-row-template');
    const clone = template.cloneNode(true);
    clone.classList.remove('player-row-template');
    clone.style.display = 'block';
    
    clone.querySelectorAll('[data-required="true"]').forEach(input => {
        input.setAttribute('required', 'required');
    });
 
    document.querySelectorAll('#joueurs-list > div').forEach((wrapper, index) => {
        const row = wrapper.querySelector('.player-row');
        const grid = row.querySelector('.player-grid');
        const addBtn = row.querySelector('.btn-add-another');
        
        if (grid && grid.style.display !== 'none') {
            const nom = row.querySelector('input[name="joueur_nom[]"]').value;
            const prenom = row.querySelector('input[name="joueur_prenom[]"]').value;
            
            if (nom || prenom) {
                let summary = wrapper.querySelector('.player-summary');
                if (!summary) {
                    summary = document.createElement('div');
                    summary.className = 'player-summary';
                    summary.style.cursor = 'pointer';
                    summary.onclick = function() {
                        grid.style.display = 'grid';
                        summary.style.display = 'none';
                        if (addBtn) addBtn.style.display = 'none';
                        row.classList.remove('collapsed');
                        grid.querySelectorAll('[data-required="true"]').forEach(f => f.setAttribute('required', 'required'));
                    };
                    row.insertBefore(summary, grid);
                }
                summary.innerHTML = `<strong>Joueur ${index + 1}:</strong> ${prenom} ${nom}`;
                summary.style.display = 'block';
            }
            
            grid.style.display = 'none';
            row.classList.add('collapsed');
            grid.querySelectorAll('[required]').forEach(f => f.removeAttribute('required'));
        }
        
        if (addBtn) {
            addBtn.style.display = 'inline-block';
        }
    });
    
    document.getElementById('joueurs-list').appendChild(clone);
    
    const addAnotherBtn = document.createElement('button');
    addAnotherBtn.type = 'button';
    addAnotherBtn.className = 'btn-add-another';
    addAnotherBtn.textContent = '+ Ajouter un autre joueur';
    addAnotherBtn.style.marginTop = '10px';
    addAnotherBtn.style.marginBottom = '10px';
    addAnotherBtn.onclick = function() {
        const currentRow = this.closest('.player-row');
        const requiredFields = currentRow.querySelectorAll('[required]');
        let allFilled = true;
        let firstEmpty = null;
        
        requiredFields.forEach(field => {
            if (!field.value || field.value === '') {
                allFilled = false;
                if (!firstEmpty) firstEmpty = field;
                field.style.borderColor = 'red';
            } else {
                field.style.borderColor = '';
            }
        });
        
        if (!allFilled) {
            alert('Veuillez remplir tous les champs obligatoires avant d\'ajouter un autre joueur');
            if (firstEmpty) firstEmpty.focus();
            return;
        }
        
        addPlayerRow();
    };
    
    clone.querySelector('.player-row').appendChild(addAnotherBtn);
}

function removePlayerRow(button) {
    button.closest('.player-row-template, .player-row').parentElement.remove();
}

function expandPlayerRow(button) {
    const row = button.closest('.player-row');
    const grid = row.querySelector('.player-grid');
    grid.style.display = 'grid';
    button.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('inscription-joueur-form');
    
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            let currentEquipeId = window.equipeId || null;
            if (!currentEquipeId) {
                const urlParams = new URLSearchParams(window.location.search);
                currentEquipeId = urlParams.get('equipe_id') || urlParams.get('id');
            }

            if (!currentEquipeId) {
                alert('Erreur: ID de l\'équipe manquant');
                return;
            }

            const submitBtn = e.target.querySelector('button[type="submit"]');
            const joueurs = document.querySelectorAll('#joueurs-list .player-row');
            
            if (joueurs.length === 0) {
                alert('Veuillez ajouter au moins un joueur');
                return;
            }

            let categorie = window.categorie || null;
            if (!categorie) {
                const urlParams = new URLSearchParams(window.location.search);
                categorie = urlParams.get('categorie');
            }

            function validateAge(dateNaissance, minAge, maxAge) {
                const today = new Date();
                const birthDate = new Date(dateNaissance);
                let age = today.getFullYear() - birthDate.getFullYear();
                const monthDiff = today.getMonth() - birthDate.getMonth();
                
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                
                return age >= minAge && age <= maxAge;
            }

            let ageErrors = [];
            let maxAge = 14;
            const categorieNum = categorie ? categorie.replace('U', '') : '14';
            if (categorieNum === '10') maxAge = 10;
            else if (categorieNum === '12') maxAge = 12;
            else if (categorieNum === '14') maxAge = 14;
            
            const minAge = maxAge - 2;

            joueurs.forEach((playerRow) => {
                const dateNaissance = playerRow.querySelector('input[name="joueur_dob[]"]').value;
                const nom = playerRow.querySelector('input[name="joueur_nom[]"]').value;
                const prenom = playerRow.querySelector('input[name="joueur_prenom[]"]').value;
                const dobField = playerRow.querySelector('input[name="joueur_dob[]"]');
                
                if (dateNaissance && !validateAge(dateNaissance, minAge, maxAge)) {
                    ageErrors.push(`${prenom} ${nom} doit avoir entre ${minAge} et ${maxAge} ans (${categorie})`);
                    dobField.style.borderColor = 'red';
                } else {
                    dobField.style.borderColor = '';
                }
            });

            if (ageErrors.length > 0) {
                const existingError = document.querySelector('.age-error-message');
                if (existingError) existingError.remove();
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'age-error-message';
                errorDiv.style.cssText = 'background:red;color:white;padding:15px;margin:10px 0;border-radius:5px;';
                errorDiv.innerHTML = '<strong>Erreur d\'âge:</strong><br>' + ageErrors.join('<br>');
                document.querySelector('#inscription-joueur-form').prepend(errorDiv);
                setTimeout(() => errorDiv.remove(), 5000);
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement en cours...';

            try {
                const promises = [];
                
                joueurs.forEach((playerRow) => {
                    const participantData = {
                        equipe_id: currentEquipeId,
                        type_participant: 'joueur',
                        nom: playerRow.querySelector('input[name="joueur_nom[]"]').value,
                        prenom: playerRow.querySelector('input[name="joueur_prenom[]"]').value,
                        date_naissance: playerRow.querySelector('input[name="joueur_dob[]"]').value,
                        genre: playerRow.querySelector('select[name="joueur_genre[]"]').value,
                        numero_licence: playerRow.querySelector('input[name="joueur_licence[]"]').value,
                        telephone: '',
                        email: '',
                        taille_tshirt: playerRow.querySelector('select[name="joueur_taille[]"]').value,
                        regime_alimentaire: playerRow.querySelector('select[name="joueur_regime[]"]').value,
                        allergies: playerRow.querySelector('textarea[name="joueur_allergies[]"]')?.value || '',
                        droit_image_url: playerRow.querySelector('select[name="joueur_droit_image[]"]').value,
                        present_repas: 1
                    };
                    
                    const promise = fetch('/wp-json/hoplacup/v3/participants', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(participantData)
                    });
                    
                    promises.push(promise);
                });
                
                const responses = await Promise.all(promises);
                
                let allSuccess = true;
                for (const response of responses) {
                    if (!response.ok) {
                        allSuccess = false;
                        const error = await response.json();
                        console.error('Erreur:', error);
                    }
                }
                
                if (allSuccess) {
                    alert(`${joueurs.length} joueur(s) enregistré(s) avec succès !`);
                    form.reset();
                    document.getElementById('joueurs-list').innerHTML = '';
                    closeModal('joueur');
                    window.location.reload();
                } else {
                    alert('Erreur lors de l\'enregistrement de certains joueurs');
                }
                
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'enregistrement: ' + error.message);
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Enregistrer les joueurs';
            }
        });
    }
});
