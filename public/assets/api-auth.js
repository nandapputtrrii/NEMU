(() => {
    const tokenKey = 'nemu-api-token';
    const userKey = 'nemu-api-user';
    const loginForm = document.querySelector('[data-api-login]');
    const logoutForm = document.querySelector('[data-api-logout]');

    if (loginForm) {
        loginForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const button = form.querySelector('button[type="submit"]');
            const error = document.getElementById('apiLoginError');
            button.disabled = true;
            error.hidden = true;
            sessionStorage.removeItem(tokenKey);
            sessionStorage.removeItem(userKey);

            try {
                const response = await fetch('/api/login', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        nim: form.elements.namedItem('nim').value,
                        password: form.elements.namedItem('password').value,
                    }),
                });
                const payload = await response.json();

                if (!response.ok) {
                    const validationErrors = Object.values(payload.errors || {}).flat();
                    throw new Error(validationErrors.join(' ') || payload.message || `Login API gagal (HTTP ${response.status}).`);
                }

                if (!payload.access_token || !payload.user?.nim) {
                    throw new Error('Respons login API tidak menyertakan token atau identitas pengguna.');
                }

                sessionStorage.setItem(tokenKey, payload.access_token);
                sessionStorage.setItem(userKey, payload.user.nim);
                form.submit();
            } catch (requestError) {
                error.textContent = `Login API gagal: ${requestError.message}`;
                error.hidden = false;
                button.disabled = false;
            }
        });
    }

    if (logoutForm) {
        logoutForm.addEventListener('submit', async (event) => {
            const token = sessionStorage.getItem(tokenKey);

            if (!token) {
                sessionStorage.removeItem(userKey);
                return;
            }

            event.preventDefault();
            const form = event.currentTarget;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const response = await fetch('/api/logout', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${token}`,
                    },
                });

                if (!response.ok) {
                    const payload = await response.json();
                    throw new Error(payload.message || `API logout gagal (HTTP ${response.status}).`);
                }
            } catch (requestError) {
                window.alert(`Sesi API tidak dapat dicabut: ${requestError.message}`);
            } finally {
                sessionStorage.removeItem(tokenKey);
                sessionStorage.removeItem(userKey);
                form.submit();
            }
        });
    }
})();
