/**
 * Widget Google reCAPTCHA v2 ("Saya bukan robot") untuk komponen Livewire.
 * Token disimpan ke properti `captcha` milik komponen.
 *
 * Pemakaian: <div wire:ignore x-data="recaptcha('SITE_KEY')" x-on:captcha-reset.window="reset()">
 *              <div x-ref="box"></div>
 *            </div>
 */
export default function recaptcha(siteKey) {
    return {
        widgetId: null,

        init() {
            const render = () => {
                this.widgetId = window.grecaptcha.render(this.$refs.box, {
                    sitekey: siteKey,
                    // Ikuti tema panel; widget tidak berganti tema setelah dirender.
                    theme: document.documentElement.dataset.tema === 'gelap' ? 'dark' : 'light',
                    callback: (token) => (this.$wire.captcha = token),
                    'expired-callback': () => (this.$wire.captcha = ''),
                    'error-callback': () => (this.$wire.captcha = ''),
                });
            };

            if (window.grecaptcha && typeof window.grecaptcha.render === 'function') {
                render();
                return;
            }

            window.onRecaptchaLoad = render;

            if (!document.getElementById('recaptcha-api')) {
                const script = document.createElement('script');
                script.id = 'recaptcha-api';
                script.src = 'https://www.google.com/recaptcha/api.js?onload=onRecaptchaLoad&render=explicit&hl=id';
                script.async = true;
                script.defer = true;
                document.head.appendChild(script);
            }
        },

        reset() {
            if (this.widgetId !== null && window.grecaptcha) {
                window.grecaptcha.reset(this.widgetId);
            }

            this.$wire.captcha = '';
        },
    };
}
