
<main class="site-main">
    <div class="login-box">
        <h2>Connexion Hoplacup</h2>
        <div id="loginMessage" class="message" style="display: none;"></div>
        <form id="loginForm">
            <label for="loginEmail">Adresse email</label>
            <input type="email" id="loginEmail" name="email" placeholder="Adresse email" autocomplete="email" required>
            <label for="loginPassword">Mot de passe</label>
            <input type="password" id="loginPassword" name="password" placeholder="Mot de passe" autocomplete="current-password" required>
            <button type="submit" class="login">Se connecter</button>
        </form>
    </div>
    <script>
        function showMessage(elementId, message, isError = false) {
            const messageDiv = document.getElementById(elementId);
            messageDiv.textContent = message;
            messageDiv.style.display = 'block';
            messageDiv.style.padding = '10px';
            messageDiv.style.marginBottom = '15px';
            messageDiv.style.borderRadius = '5px';
            messageDiv.style.backgroundColor = isError ? '#f8d7da' : '#d4edda';
            messageDiv.style.color = isError ? '#721c24' : '#155724';
            messageDiv.style.border = isError ? '1px solid #f5c6cb' : '1px solid #c3e6cb';
        }

        document.getElementById("loginForm").addEventListener("submit", async (e) => {
            e.preventDefault();

            const email = document.getElementById("loginEmail").value;
            const password = document.getElementById("loginPassword").value;
            const submitButton = e.target.querySelector('button[type="submit"]');

            submitButton.disabled = true;
            submitButton.textContent = 'Connexion en cours...';

            try {
                const response = await fetch('<?php echo site_url(); ?>/wp-json/hoplacup/v3/login', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ email, password })
                });

                const data = await response.json();

                if (response.ok) {
                    showMessage('loginMessage', 'Connexion réussie ! Redirection...', false);

                    setTimeout(() => {
                        const url = new URL(window.location.href);
                        if (url.searchParams.has('redirect_to')) {
                            window.location.href = `<?php echo site_url()?>${url.searchParams.get("redirect_to")}`;
                        } else {
                            // Rediriger vers la page équipes après connexion
                            window.location.href = '<?php echo site_url('/inscription/equipes'); ?>';
                        }
                    }, 1000);
                } else {
                    showMessage('loginMessage', data.message || 'Erreur de connexion', true);
                }
            } catch (error) {
                showMessage('loginMessage', 'Erreur de connexion au serveur', true);
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = 'Se connecter';
            }
        });
    </script>
</main>

