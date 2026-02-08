const lightbox = document.getElementById("lightbox");
const lightbox_contenue = document.getElementById("lightbox_contenues");
const close = document.getElementById("lightbox_click_close");
    
document.addEventListener('DOMContentLoaded',async ()=>{when_loaded()})
async function when_loaded() {

    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            await delete_club_function(btn);
        });
});

        document.querySelectorAll('.btn-modifier').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            await modifier_club_function(btn);
        });
});

    const btn_ajout_club = document.querySelector(".btn_ajout");
    btn_ajout_club.addEventListener("click",async()=>{

        const formulaire = await formulaire_club();
        lightbox_contenue.innerHTML = "";
        lightbox_contenue.appendChild(formulaire);
        lightbox.classList.remove("hidden");
    });
};
             //            function delete                    //

async function delete_club_function(btn){

        
        const club_id = btn.dataset.id;
        const rep_id = btn.dataset.repId;

        if (!confirm("Voulez-vous vraiment supprimer ce club ?")) return;

        const formData = new FormData();
        formData.append("action", "hoplacup_delete_club");
        formData.append("club_id", club_id);
        formData.append("rep_id",rep_id);

        try {
            const response = await fetch(hoplacup_inscription_ajax.ajax_url, {
                method: "POST",
                body: formData
            });

            const result = await response.json();
            console.log("Delete result:", result);

            if (result.success) {
                alert(result.data.Message);
               const clubBox = btn.closest(".club_box");
                clubBox.remove();
            } else {
                alert("Erreur: " + result.data.Message);
            }
        } catch (err) {
            console.error("AJAX error:", err);
            alert("Une erreur est survenue lors de la suppression.");
        }
    };
                //             function modifier                  //

async function modifier_club_function(btn){

    const club_id = btn.dataset.id;

    const fd_club = new FormData();
    fd_club.append("action", "hoplacup_get_club");
    fd_club.append("club_id", club_id);

    const resp_club = await fetch(hoplacup_inscription_ajax.ajax_url, {   
        method: "POST",
        body: fd_club
    });
    const result_club = await resp_club.json();
    
    if (!result_club.success) {
        alert(result_club.data.Message);
        return;
    }

    const club_data = result_club.data

        const fd_rep = new FormData();

    fd_rep.append("action", "hoplacup_get_representants");
    fd_rep.append("club_id", club_id);

    const resp_club_rep= await fetch(hoplacup_inscription_ajax.ajax_url, {   
        method: "POST",
        body: fd_rep
    });

    const data_rep = await resp_club_rep.json();


    if (!data_rep.success || data_rep.data.length === 0) {
        alert("Aucun représentant trouvé pour ce club.");
        club_data.representant_name = "";
        club_data.representant_mail = "";

    } else {

        const rep = data_rep.data[0];

        club_data.representant_nom = rep.nom;
        club_data.representant_prenom = rep.prenom;
        club_data.representant_mail = rep.email;
        club_data.representant_telephone = rep.telephone
    }

    // Step 3: open the form with club + representative info
    const formulaire = await formulaire_club("edit", club_data);
    lightbox_contenue.innerHTML = "";
    lightbox_contenue.appendChild(formulaire);
    lightbox.classList.remove("hidden");
};
                 // function formlulaire
async function formulaire_club(mode="create", club_data=null){

    const container = document.createElement("div");
        container.classList.add("container_lightbox");

    const left_area=document.createElement("div");
        left_area.classList.add("left_area_box");

    const right_area=document.createElement("div");
        right_area.classList.add("right_area_box");

        container.appendChild(left_area);
        container.appendChild(right_area);

    const title_right_area=document.createElement("h4");
    title_right_area.textContent="Informations";
    right_area.appendChild(title_right_area);

    const club_form = document.createElement("form");

        club_form.method = "POST";
        club_form.action = "submitClub";
        club_form.classList.add("style_form_club");

    right_area.appendChild(club_form);

//              CLUB_nom                         //

    const row_nom = document.createElement("div");

        row_nom.classList.add("style_form_row");
        const label_club = document.createElement("label")
        label_club.textContent="Nom du club"
        label_club.setAttribute("for","nom_club");

        const club_nom = document.createElement("input");
        club_nom.type = "text";
        club_nom.name = "nom_club";
        club_nom.placeholder = "Nom du club";
        club_nom.required = true;
        club_nom.classList.add("style_form_club_nom");

        row_nom.appendChild(label_club);
        row_nom.appendChild(club_nom);

     club_form.appendChild(row_nom);

//              CLUB_adresse                        //

    const row_adresse = document.createElement("div");

        row_adresse.classList.add("style_form_row");
        const label_adresse = document.createElement("label")
        label_adresse.textContent="Adresse du club"
        label_adresse.setAttribute("for","adresse_postale");

        const club_adresse = document.createElement("input");
    
        club_adresse.type = "text";
        club_adresse.name = "adresse_postale";
        club_adresse.placeholder = "Adresse du club";
        club_adresse.required = true;
        club_adresse.classList.add("style_form_club_adresse");

        row_adresse.appendChild(label_adresse);
        row_adresse.appendChild(club_adresse);

        club_form.appendChild(row_adresse);

 //              CLUB_pays                       //

     const row_pays = document.createElement("div");

        row_pays.classList.add("style_form_row");
        const label_pays = document.createElement("label")
        label_pays.textContent="Pays du club";
        label_pays.setAttribute("for","club_pays");

        const club_pays = document.createElement("input");

        club_pays.type = "text";
        club_pays.name = "club_pays";
        club_pays.placeholder = "Pays du club";
        club_pays.required = true;
        club_pays.classList.add("style_form_club_pays");

        row_pays.appendChild(label_pays);
        row_pays.appendChild(club_pays);

        club_form.appendChild(row_pays);

 //              CLUB_logo                       //
 
      const row_logo = document.createElement("div");

        row_logo.classList.add("style_form_row");
        const label_logo = document.createElement("label");
        label_logo.textContent="Logo du club";
        label_logo.setAttribute("for","club_pays");

    const club_logo = document.createElement("input");

        club_logo.type = "file";
        club_logo.name = "logo";
        club_logo.classList.add("style_form_club_logo");

        row_logo.appendChild(label_logo);
        row_logo.appendChild(club_logo);
        club_form.appendChild(row_logo);

        //Club_transport//
  


 //              CLUB_rep                    //


    const row_rep_tel = document.createElement("div");
    row_rep_tel.classList.add("style_form_row");

    const label_rep_tel = document.createElement("label");
    label_rep_tel.textContent = "Télephone";
    label_rep_tel.setAttribute("for", "representant_telephone");

    const rep_input_tel = document.createElement("input");
    rep_input_tel.name = "representant_telephone";
    rep_input_tel.required = true;
    rep_input_tel.classList.add("style_form_club_pays");


    const row_rep_prenom = document.createElement("div");
    row_rep_prenom.classList.add("style_form_row");

    const label_rep_prenom = document.createElement("label");
    label_rep_prenom.textContent = "Prénom rep";
    label_rep_prenom.setAttribute("for", "representant_prenom");

    const rep_input_prenom = document.createElement("input");
    rep_input_prenom.name = "representant_prenom";
    rep_input_prenom.required = true;
    rep_input_prenom.classList.add("style_form_club_pays");

    const row_rep_nom = document.createElement("div");
    row_rep_nom.classList.add("style_form_row");

    const label_rep_nom = document.createElement("label");
    label_rep_nom.textContent = "Nom rep";
    label_rep_nom.setAttribute("for", "representant_nom");

    const rep_input_nom = document.createElement("input");
    rep_input_nom.name = "representant_nom";
    rep_input_nom.required = true;
    rep_input_nom.classList.add("style_form_club_pays");

    const row_rep_mail= document.createElement("div");
    row_rep_mail.classList.add("style_form_row");

    const label_rep_mail = document.createElement("label");
    label_rep_mail.textContent = "Adresse mail du rep";
    label_rep_mail.setAttribute("for", "representant_mail");

    const rep_input_mail = document.createElement("input");
    rep_input_mail.type="email"
    rep_input_mail.name = "representant_mail";
    rep_input_mail.required = true;
    if (mode === "edit" && club_data) {
    rep_input_prenom.value = club_data.representant_prenom || "";
    rep_input_nom.value = club_data.representant_nom    || "";
    rep_input_mail.value = club_data.representant_mail || "";
    rep_input_tel.value = club_data.representant_telephone || "";
}
    rep_input_mail.classList.add("style_form_club_pays");


    const row_rep_password = document.createElement("div");
    row_rep_password.classList.add("style_form_row");

    const label_rep_password = document.createElement("label");
    label_rep_password.textContent = "password connection";
    label_rep_password.setAttribute("for", "representant_password");



    let rep_password_input;

    if (mode === "create"){

    rep_password_input = document.createElement("input");
    rep_password_input.type = "text";
    rep_password_input.name = "representant_password";
    rep_password_input.value = Math.random().toString(36).slice(-8); // random 8 character normalement.
    rep_password_input.readOnly = true; 
    rep_password_input.classList.add("style_form_club_pays");

    row_rep_password.appendChild(label_rep_password);
    row_rep_password.appendChild(rep_password_input);
    club_form.appendChild(row_rep_password);
    }
 
    

    //below : va chercher les datas pour les représentant, ils sont inscrits déjà à l'avance cette année, à changer eventuellement pour pouvoir ajouter le rep directement dans le formulaire d'inscription de club//
 
    row_rep_mail.appendChild(label_rep_mail);
    row_rep_mail.appendChild(rep_input_mail);
    club_form.appendChild(row_rep_mail);

    row_rep_prenom.appendChild(label_rep_prenom);
    row_rep_prenom.appendChild(rep_input_prenom);
    club_form.appendChild(row_rep_prenom);


    row_rep_nom.appendChild(label_rep_nom);
    row_rep_nom.appendChild(rep_input_nom);
    club_form.appendChild(row_rep_nom);


    row_rep_tel.appendChild(label_rep_tel);
    row_rep_tel.appendChild(rep_input_tel);
    club_form.appendChild(row_rep_tel);



//              CLUB_btn                       //

    const btn_submit =document.createElement("button");
        btn_submit.type = "submit";
        btn_submit.textContent = "Enregistrer";
        btn_submit.classList.add("style_btn_submit")
        club_form.appendChild(btn_submit);

    const btn_cancel=document.createElement("button");
        btn_cancel.textContent ="Annuler";
        btn_cancel.classList.add("style_btn_cancel");
        left_area.appendChild(btn_cancel);

    btn_cancel.addEventListener("click",(click_cancel)=>{
        click_cancel.preventDefault(); // dans un <form> un btn active toujours le submit, il faut cancel le comportement par default
        lightbox.classList.add("hidden");
        lightbox_contenue.innerHTML = "";
    })
    let rep_data = null

        if (mode === "edit") {

                    const btn = document.querySelector(".btn-modifier");
                    const club_id = btn.dataset.id
                    const fd = new URLSearchParams();
                    
                    fd.append("action", "hoplacup_get_representants");
                    fd.append("club_id", club_id);

                        try {
                const resp = await fetch(hoplacup_inscription_ajax.ajax_url, {

                    method: "POST",
                    body: fd
                
                });

                rep_data = await resp.json();
                rep_input_prenom.innerHTML = "";

                if (rep_data.success) {
                    rep_data.data.forEach(rep => {
                        console.log(rep.prenom)
                    });
                } else {

                    rep_input_prenom.innerHTML = "aucuns représentant trouvé";
                }

            } catch (err) {

            console.error("Erreur chargement représentants:", err);
            rep_input_prenom.innerHTML = "Erreur chargement représentant";
            }

            club_nom.value = club_data.nom;
            club_adresse.value = club_data.adresse_postale;
            club_pays.value = club_data.pays;
        }   
    


    // Click logic submit-edit //

    club_form.addEventListener("submit", async (event) => {

        event.preventDefault();
        const Form_data_club = new FormData();

         let action = mode === "edit" ? "hoplacup_update_club" : "hoplacup_create_club";
         Form_data_club.append("action", action);

        if (mode === "edit") {
            Form_data_club.append("representant_id",club_data.representant_id);
            Form_data_club.append("club_id", club_data.id);
        }
     // definition pour l'utilisation de ajax (wp_action_{action}) coté php : add_action('wp_ajax_hoplacup_create_club', 'hoplacup_create_club'). 2eme fois pour donné un nom à la function php

            Form_data_club.append("nom",club_nom.value);
            Form_data_club.append("pays",club_pays.value);
            Form_data_club.append("adresse_postale",club_adresse.value);
            Form_data_club.append("representant_nom", rep_input_nom.value);
            Form_data_club.append("representant_prenom", rep_input_prenom.value);
            Form_data_club.append("representant_email", rep_input_mail.value);

        if(mode === "create"){
            Form_data_club.append("representant_password",rep_password_input.value)}
            Form_data_club.append("representant_telephone",rep_input_tel.value);
        

            if(club_logo.files[0]){

                Form_data_club.append("logo",club_logo.files[0]);}
        try {

            const response = await fetch(hoplacup_inscription_ajax.ajax_url,{

                method: "POST",
                body: Form_data_club
            });
                const rawText = await response.text();
            console.log("Raw response:", rawText);

            const result = JSON.parse(rawText);
            console.log("Parsed result:", result);

            /*console.log("Response status:", response.status);
            const result = await response.json(); // Attend la réponse du fetch au dessus, convert en json la réponse quand elle arrive, response here : promise du fetch.
            console.log("AJAX result:", result);*/

            if (result.success){ // bolean inclus dans la réponse json de php à DF. WB send directement un success : true/false dans une la réponse JSON de la demande AJAX. (il send aussi un $message).
                const message = result.data?.Message || "Club ajouté avec succès";
                alert(message);
            }else{
                const errorMsg = result.data?.Message || result.data || "Erreur inconnue";
                console.error("Error details:", result);
                alert("Erreur : " + errorMsg);
            }
        }catch (err){

            console.error("AJAX error:", err);
            alert("Une erreur est survenue.");
        }

    })
;return container;} 



// search function, desolé c'est gpt j'avais plus le temps//




const searchInput = document.getElementById('search_input');
const clubsContainer = document.querySelector('.clubs_deposite');

searchInput.addEventListener('input', function() {
    const query = this.value.trim();


    if (!query) {
  
        location.reload(); 
        return;
    }

   
    fetch(ajaxurl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `action=hoplacup_search_clubs&query=${encodeURIComponent(query)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const clubs = data.data;


            clubsContainer.innerHTML = '';

            if (clubs.length === 0) {
                clubsContainer.innerHTML = '<p>Aucun club trouvé</p>';
                return;
            }

            clubs.forEach(club => {
                const clubBox = document.createElement('div');
                clubBox.classList.add('club_box');

                clubBox.innerHTML = `
                    <div class="logo_and_name">
                        <div class="club-logo-placeholder">${club.nom.substring(0,2).toUpperCase()}</div>
                        <h3 class="club_name">${club.nom}</h3>
                    </div>
                    <h3 class="club_transport">${club.mode_transport || ''}</h3>
                    <div class="btn_container">
                        <button class="btn-delete" data-id="${club.id}" data-rep-id="${club.representant_id}">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                        <button class="btn-modifier" data-id="${club.id}" data-rep-id="${club.representant_id}">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                    </div>
                `;

                clubsContainer.appendChild(clubBox);
            });
        }
    })
    .catch(err => console.error(err));
});
