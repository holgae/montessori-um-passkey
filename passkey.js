(() => {
    const credential = window.PublicKeyCredential;
    if (!credential?.parseRequestOptionsFromJSON || !credential.prototype.toJSON ||
        !navigator.credentials || !window.isSecureContext) {
        return;
    }

    function toBase64Url(value) {
        return value.replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
    }

    async function post(url, data) {
        const endpoint = new URL(url, location.href);
        if (endpoint.origin !== location.origin) throw new Error();

        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        if (!response.ok) throw new Error();
        return response.json();
    }

    for (const section of document.querySelectorAll('.montessori-passkey')) {
        const form = section.querySelector('[data-um-login] form');
        const username = form?.querySelector(
            'input[name="username-6"], input[name="username"], input[autocomplete="username"], input[name="user_login"]'
        );
        if (!username) continue;

        const button = section.querySelector('[data-passkey-button]');
        const status = section.querySelector('[data-passkey-status]');
        const showStatus = (message) => {
            status.textContent = message;
            status.hidden = !message;
        };

        button.hidden = false;
        button.addEventListener('click', async () => {
            const user = username.value.trim();
            if (!user) {
                showStatus('Bitte gib zuerst deinen Benutzernamen oder deine E-Mail-Adresse ein.');
                username.focus();
                return;
            }

            button.disabled = true;
            showStatus('Bestätige die Anmeldung mit deinem Passkey.');
            try {
                const { options, request_id } = await post(section.dataset.request, { user });
                const assertion = await navigator.credentials.get({
                    publicKey: credential.parseRequestOptionsFromJSON({
                        ...options,
                        challenge: toBase64Url(options.challenge),
                        allowCredentials: options.allowCredentials?.map((entry) => ({
                            ...entry,
                            id: toBase64Url(entry.id),
                        })),
                    }),
                });
                if (!assertion) throw new Error();

                const result = await post(section.dataset.response, {
                    request_id,
                    asseResp: assertion.toJSON(),
                    user,
                    redirect_to: section.dataset.home,
                });
                if (result.status !== 'verified') throw new Error();

                const target = new URL(result.redirect_to || section.dataset.home, location.href);
                if (target.origin !== location.origin) throw new Error();
                location.assign(target);
            } catch (error) {
                showStatus(error.name === 'NotAllowedError'
                    ? 'Der Passkey-Dialog wurde beendet. Du kannst es erneut versuchen.'
                    : 'Die Passkey-Anmeldung war nicht möglich. Du kannst dich mit deinem Passwort anmelden.');
                button.disabled = false;
            }
        });
    }
})();
