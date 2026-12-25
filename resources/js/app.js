import quickBrand from './quick-brand'
import mailTest from './mail-test'
import receipt from "./receipt"
import Alpine from 'alpinejs'
import '@fontsource-variable/manrope'
window.Alpine=Alpine
Alpine.data('quickBrand', quickBrand)
Alpine.data("receipt",receipt)
Alpine.data('copyField', () => ({
    text: 'Kopyala',
    async copy() {
        try {
            await navigator.clipboard.writeText(this.$refs.value.textContent)
            this.text = 'Kopyalandı'
        } catch {
            this.text = 'Elle kopyalayın'
        }
        setTimeout(() => this.text = 'Kopyala', 2000)
    }
}))
Alpine.data('mailTest',mailTest)
Alpine.start()

const measurement = document.getElementById('analytics-choice')?.dataset.measurement;
if (measurement && localStorage.getItem('analytics-choice') === 'yes') {
    const tag = document.createElement('script');
    tag.async = true;
    window.dataLayer = window.dataLayer || [];
    if (measurement.startsWith('GTM-')) {
        window.dataLayer.push({'gtm.start': Date.now(), event: 'gtm.js'});
        tag.src = 'https://www.googletagmanager.com/gtm.js?id=' + measurement;
    } else {
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', measurement, {allow_google_signals:false, allow_ad_personalization_signals:false});
        tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + measurement;
    }
    document.head.appendChild(tag);
}
