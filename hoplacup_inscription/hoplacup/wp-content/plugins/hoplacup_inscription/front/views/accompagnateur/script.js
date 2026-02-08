

function addAccompagnateurRow() {
    const template = document.querySelector('.accompagnateur-row-template');
    const clone = template.cloneNode(true);
    clone.classList.remove('accompagnateur-row-template');
    clone.style.display = 'block';
    
 
    clone.querySelectorAll('[data-required="true"]').forEach(input => {
        input.setAttribute('required', 'required');
    });
 
   
    document.querySelectorAll('#accompagnateurs-list > div').forEach((wrapper, index) => {
        const row = wrapper.querySelector('.accompagnateur-row');
        const grid = row.querySelector('.accompagnateur-grid');
        const addBtn = row.querySelector('.btn-add-another');
        
        if (grid && grid.style.display !== 'none') {
            const nom = row.querySelector('input[name="accompagnateur_nom[]"]').value;
            const prenom = row.querySelector('input[name="accompagnateur_prenom[]"]').value;
            
            if (nom || prenom) {
                let summary = wrapper.querySelector('.accompagnateur-summary');
                if (!summary) {
                    summary = document.createElement('div');
                    summary.className = 'accompagnateur-summary';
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
                summary.innerHTML = `<strong>Accompagnateur ${index + 1}:</strong> ${prenom} ${nom}`;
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
    
    document.getElementById('accompagnateurs-list').appendChild(clone);
    
 
    const addAnotherBtn = document.createElement('button');
    addAnotherBtn.type = 'button';
    addAnotherBtn.className = 'btn-add-another';
    addAnotherBtn.textContent = '+ Ajouter un autre accompagnateur';
    addAnotherBtn.style.marginTop = '10px';
    addAnotherBtn.style.marginBottom = '10px';
    addAnotherBtn.onclick = function() {
        const currentRow = this.closest('.accompagnateur-row');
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
            alert('Veuillez remplir tous les champs obligatoires avant d\'ajouter un autre accompagnateur');
            if (firstEmpty) firstEmpty.focus();
            return;
        }
        
        addAccompagnateurRow();
    };
    
    clone.querySelector('.accompagnateur-row').appendChild(addAnotherBtn);
}

function removeAccompagnateurRow(button) {
    button.closest('.accompagnateur-row-template, .accompagnateur-row').parentElement.remove();
}


document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('inscription-accompagnateur-form');
    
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
            const accompagnateurs = document.querySelectorAll('#accompagnateurs-list .accompagnateur-row');
            
            if (accompagnateurs.length === 0) {
                alert('Veuillez ajouter au moins un accompagnateur');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement en cours...';

            try {
                const promises = [];
                
                accompagnateurs.forEach((accompagnateurRow) => {
                    const participantData = {
                        equipe_id: currentEquipeId,
                        type_participant: 'accompagnateur',
                        nom: accompagnateurRow.querySelector('input[name="accompagnateur_nom[]"]').value,
                        prenom: accompagnateurRow.querySelector('input[name="accompagnateur_prenom[]"]').value,
                        date_naissance: '',
                        genre: accompagnateurRow.querySelector('select[name="accompagnateur_genre[]"]').value,
                        numero_licence: '',
                        telephone: accompagnateurRow.querySelector('input[name="accompagnateur_telephone[]"]').value,
                        email: accompagnateurRow.querySelector('input[name="accompagnateur_email[]"]').value,
                        taille_tshirt: accompagnateurRow.querySelector('select[name="accompagnateur_taille[]"]').value,
                        regime_alimentaire: accompagnateurRow.querySelector('select[name="accompagnateur_regime[]"]').value,
                        allergies: accompagnateurRow.querySelector('textarea[name="accompagnateur_allergies[]"]')?.value || '',
                        droit_image_url: accompagnateurRow.querySelector('select[name="accompagnateur_droit_image[]"]').value,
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
                    alert(`${accompagnateurs.length} accompagnateur(s) enregistré(s) avec succès !`);
                    form.reset();
                    document.getElementById('accompagnateurs-list').innerHTML = '';
                    closeModal('accompagnateur');
                    window.location.reload();
                } else {
                    alert('Erreur lors de l\'enregistrement de certains accompagnateurs');
                }
                
            } catch (error) {
                console.error('Erreur:', error);
                alert('Erreur lors de l\'enregistrement: ' + error.message);
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Enregistrer les accompagnateurs';
            }
        });
    }
});
