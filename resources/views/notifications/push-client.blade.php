@if(config('services.webpush.public_key'))
<div
    class="ls-push-prompt"
    id="lsPushPrompt"
    data-public-key="{{ config('services.webpush.public_key') }}"
    data-subscribe-url="{{ route('notifications.push.subscribe') }}"
    data-csrf-token="{{ csrf_token() }}"
    hidden>
<div class="ls-push-prompt-card" role="dialog" aria-modal="true" aria-labelledby="lsPushPromptTitle">
    <div class="ls-push-prompt-icon">
        <i class="fa-regular fa-bell"></i>
    </div>

    <h2 id="lsPushPromptTitle">Aktifkan Notifikasi Laundry Station</h2>
    <p>
        Izinkan notifikasi browser agar kamu menerima informasi penting
        tentang pesanan, antrean, mesin, dan reward meskipun halaman tidak sedang dibuka.
    </p>

    <div class="ls-push-prompt-actions">
        <button type="button" id="lsPushLater" class="ls-push-later">
            Nanti
        </button>
        <button type="button" id="lsPushEnable" class="ls-push-enable">
            <i class="fa-regular fa-bell"></i>
            Izinkan Notifikasi
        </button>
    </div>

    <small id="lsPushMessage" aria-live="polite"></small>
</div>
</div>

<style>
    .ls-push-prompt[hidden] {
        display: none !important;
    }

    .ls-push-prompt {
        position: fixed;
        inset: 0;
        z-index: 3000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 18px;
        background: rgba(15, 30, 50, .48);
    }

    .ls-push-prompt-card {
        width: min(420px, 100%);
        padding: 27px;
        border: 1px solid #e1e8f1;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 20px 60px rgba(15, 30, 50, .2);
        text-align: center;
    }

    .ls-push-prompt-icon {
        width: 54px;
        height: 54px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 15px;
        border-radius: 16px;
        background: #eaf1fc;
        color: #315b99;
        font-size: 22px;
    }

    .ls-push-prompt-card h2 {
        margin: 0;
        color: #1d3557;
        font-size: 17px;
        font-weight: 700;
    }

    .ls-push-prompt-card p {
        margin: 10px 0 20px;
        color: #64748b;
        font-size: 12px;
        line-height: 1.65;
    }

    .ls-push-prompt-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
    }

    .ls-push-prompt-actions button {
        min-height: 42px;
        padding: 0 15px;
        border-radius: 9px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
    }

    .ls-push-later {
        border: 1px solid #dce6f2;
        background: #fff;
        color: #64748b;
    }

    .ls-push-enable {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border: 1px solid #315b99;
        background: #315b99;
        color: #fff;
    }

    #lsPushMessage {
        display: block;
        min-height: 16px;
        margin-top: 12px;
        color: #b42318;
        font-size: 10px;
    }

    @media(max-width: 480px) {
        .ls-push-prompt-card {
            padding: 23px 18px;
        }

        .ls-push-prompt-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }
    }
</style>

<script>
    (() => {
        if (window.__laundryPushPromptInitialized) return;
        window.__laundryPushPromptInitialized = true;

        const prompt = document.getElementById('lsPushPrompt');
        const enableButton = document.getElementById('lsPushEnable');
        const laterButton = document.getElementById('lsPushLater');
        const message = document.getElementById('lsPushMessage');
        const dismissedKey = 'laundry-station-push-prompt-dismissed';

        if (
            !prompt ||
            !('Notification' in window) ||
            !('serviceWorker' in navigator) ||
            !('PushManager' in window) ||
            !window.isSecureContext
        ) {
            return;
        }

        const publicKey = prompt.dataset.publicKey;
        const subscribeUrl = prompt.dataset.subscribeUrl;
        const csrfToken = prompt.dataset.csrfToken;

        function showPrompt() {
            prompt.hidden = false;
        }

        function hidePrompt() {
            prompt.hidden = true;
        }

        function urlBase64ToUint8Array(value) {
            const padding = '='.repeat((4 - value.length % 4) % 4);
            const base64 = (value + padding)
                .replace(/-/g, '+')
                .replace(/_/g, '/');

            const rawData = window.atob(base64);
            const output = new Uint8Array(rawData.length);

            for (let index = 0; index < rawData.length; index++) {
                output[index] = rawData.charCodeAt(index);
            }

            return output;
        }

        async function registerServiceWorker() {
            return navigator.serviceWorker.register('/sw.js');
        }

        async function saveSubscription(subscription) {
            const response = await fetch(subscribeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    ...subscription.toJSON(),
                    contentEncoding: 'aes128gcm',
                }),
            });

            if (!response.ok) {
                throw new Error('Langganan notifikasi belum berhasil disimpan ke server.');
            }
        }

        async function activatePush() {
            enableButton.disabled = true;
            message.textContent = '';

            try {
                let permission = Notification.permission;

                if (permission === 'default') {
                    permission = await Notification.requestPermission();
                }

                if (permission !== 'granted') {
                    localStorage.setItem(dismissedKey, '1');
                    hidePrompt();
                    return;
                }

                const registration = await registerServiceWorker();

                let subscription = await registration.pushManager.getSubscription();

                if (!subscription) {
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: urlBase64ToUint8Array(publicKey),
                    });
                }

                await saveSubscription(subscription);

                localStorage.setItem(dismissedKey, '1');
                hidePrompt();
            } catch (error) {
                message.textContent = error?.message ||
                    'Notifikasi browser belum dapat diaktifkan. Coba lagi.';
                enableButton.disabled = false;
            }
        }

        enableButton?.addEventListener('click', activatePush);

        laterButton?.addEventListener('click', () => {
            localStorage.setItem(dismissedKey, '1');
            hidePrompt();
        });

        prompt.addEventListener('click', event => {
            if (event.target === prompt) {
                localStorage.setItem(dismissedKey, '1');
                hidePrompt();
            }
        });

        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !prompt.hidden) {
                localStorage.setItem(dismissedKey, '1');
                hidePrompt();
            }
        });

        // Jika izin sudah pernah diberikan, sinkronkan perangkat dengan akun
        // yang sedang login. Jika belum ada subscription, tampilkan prompt.
        (async () => {
            try {
                if (Notification.permission === 'granted') {
                    const registration = await registerServiceWorker();
                    const subscription = await registration.pushManager.getSubscription();

                    if (subscription) {
                        await saveSubscription(subscription);
                        localStorage.setItem(dismissedKey, '1');
                        return;
                    }

                    if (!localStorage.getItem(dismissedKey)) {
                        showPrompt();
                    }

                    return;
                }

                if (
                    Notification.permission === 'default' &&
                    !localStorage.getItem(dismissedKey)
                ) {
                    showPrompt();
                }
            } catch (error) {
                // Kegagalan push tidak mengganggu penggunaan aplikasi.
                console.warn('Push notification belum siap:', error);
            }
        })();
    })();
</script>
@endif