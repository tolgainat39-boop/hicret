export default () => ({
    open: false, busy: false, name: '', message: '',
    async save() {
        if (this.busy) return
        const name = this.name.trim()
        if (!name) {
            this.message = 'Marka adını yazın.'
            return
        }
        const select = this.$refs.brands
        this.busy = true
        try {
            const existing = Array.from(select.options).find(o =>
                o.value.localeCompare(name, 'tr', {sensitivity: 'accent'}) === 0)
            if (existing) {
                select.value = existing.value
                this.message = 'Kayıtlı marka seçildi.'
            } else {
                const response = await fetch('/panel/tanim/brands', {
                    method: 'POST', headers: {Accept: 'application/json'},
                    body: new URLSearchParams({name, _token: select.form.elements._token.value})
                })
                const data = await response.json()
                if (!response.ok || !data.name) {
                    this.message = response.status === 422 ? 'Marka zaten kayıtlı olabilir. Adı kontrol edin.' : 'Marka kaydedilemedi. Oturumu ve yetkinizi kontrol edin.'
                    return
                }
                select.add(new Option(data.name, data.name, false, true))
                select.value = data.name
                this.message = 'Marka kaydedildi ve seçildi.'
            }
            this.open = false
            this.name = ''
            select.focus()
        } catch {
            this.message = 'Kayıt doğrulanamadı. Bağlantınızı kontrol edin.'
        } finally {
            this.busy = false
        }
    }
})
