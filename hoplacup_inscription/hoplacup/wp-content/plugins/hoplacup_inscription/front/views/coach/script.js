

function addCoachRow() {
    const template = document.querySelector('.coach-row-template');
    const clone = template.cloneNode(true);
    clone.classList.remove('coach-row-template');
    clone.style.display = 'block';
    

    clone.querySelectorAll('[data-required="true"]').forEach(input => {
        input.setAttribute('required', 'required');
    });
 
  
    document.querySelectorAll('#coachs-list > div').forEach((wrapper, index) => {
        const row = wrapper.querySelector('.coach-row');
        const grid = row.querySelector('.coach-grid');
        const addBtn = row.querySelector('.btn-add-another');
        
        if (grid && grid.style.display !== 'none') {
            const nom = row.querySelector('input[name="coach_nom[]"]').value;
            const prenom = row.querySelector('input[name="coach_prenom[]"]').value;
            
            if (nom || prenom) {
                let summary = wrapper.querySelector('.coach-summary');
                if (!summary) {
                    summary = document.createElement('div');
                    summary.className = 'coach-summary';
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
                summary.innerHTML = `<strong>Coach ${index + 1}:</strong> ${prenom} ${nom}`;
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
    
    document.getElementById('coachs-list').appendChild(clone);
    
  
    const addAnotherBtn = document.createElement('button');
    addAnotherBtn.type = 'button';
    addAnotherBtn.className = 'btn-add-another';
    addAnotherBtn.textContent = '+ Ajouter un autre coach';
    addAnotherBtn.style.marginTop = '10px';
    addAnotherBtn.style.marginBottom = '10px';
    addAnotherBtn.onclick = function() {
        const currentRow = this.closest('.coach-row');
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
            alert('Veuillez remplir tous les champs obligatoires avant d\'ajouter un autre coach');
            if (firstEmpty) firstEmpty.focus();
            return;
        }
        
        addCoachRow();
    };
    
    clone.querySelector('.coach-row').appendChild(addAnotherBtn);
}

function removeCoachRow(button) {
    button.closest('.coach-row-template, .coach-row').parentElement.remove();
}


document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('inscription-coach-form');
    
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Utiliser la variable globale equipeId ou chercher dans l'URL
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
            const coachs = document.querySelectorAll('#coachs-list .coach-row');
            
            if (coachs.length === 0) {
                alert('Veuillez ajouter au moins un coach');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement en cours...';

            try {
                const promises = [];
                
                coachs.forEach((coachRow) => {
                    const participantData = {
                        equipe_id: currentEquipeId,
                        type_participant: 'coach',
                        nom: coachRow.querySelector('input[name="coach_nom[]"]').value,
                        prenom: coachRow.querySelector('input[name="coach_prenom[]"]').value,
                        date_naissance: '',
                        genre: coachRow.querySelector('select[name="coach_genre[]"]').value,
                        numero_licence: coachRow.querySelector('input[name="coach_licence[]"]').value,
                        telephone: coachRow.querySelector('input[name="coach_telephone[]"]').value,
                        email: coachRow.querySelector('input[name="coach_email[]"]').value,
                        taille_tshirt: coachRow.querySelector('select[name="coach_taille[]"]').value,
                        regime_alimentaire: coachRow.querySelector('select[name="coach_regime[]"]').value,
                        allergies: coachRow.querySelector('textarea[name="coach_allergies[]"]')?.value || '',
                        droit_image_url: coachRow.querySelector('select[name="coach_droit_image[]"]').value,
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
                    alert(`${coachs.length} coach(s) enregistré(s) avec succès !`);
                    form.reset();
                    document.getElementById('coachs-list').innerHTML = '';
                    closeModal('coach');
                    window.location.reload();
                } else {
                    alert('Erreur lors de l\'enregistrement de certains coachs');
                }
                
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'enregistrement: ' + error.message);
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Enregistrer les coachs';
            }
        });
    }
});
