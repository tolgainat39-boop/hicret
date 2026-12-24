import receipt from "./receipt"
import Alpine from 'alpinejs'
import '@fontsource-variable/manrope'
window.Alpine=Alpine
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
Alpine.start()
