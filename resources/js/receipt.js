export default () => ({
    progress: 0, busy: false, error: '', preview: '', selected: '',
    choose() {
        const file = this.$refs.file.files[0]
        this.error = ''
        this.selected = ''
        if (this.preview) URL.revokeObjectURL(this.preview)
        this.preview = ''
        if (!file) return
        if (file.size > 8 * 1024 * 1024 || !['image/jpeg','image/webp','image/png','application/pdf'].includes(file.type)) {
            this.$refs.file.value = ''
            this.error = 'En fazla 8 MB boyutunda PDF, JPG, PNG veya WebP seçin.'
            return
        }
        this.selected = file.name
        if (file.type.startsWith('image/')) this.preview = URL.createObjectURL(file)
    },
    drop(files) {
        if (this.busy || files.length !== 1) return
        this.$refs.file.files = files
        this.choose()
    },
    upload() {
        if (this.busy || !this.selected) return
        const body = new FormData(this.$refs.upload)
        this.busy = true
        this.progress = 0
        this.error = ''
        const xhr = new XMLHttpRequest()
        xhr.open('POST', location.pathname)
        xhr.setRequestHeader('Accept', 'application/json')
        xhr.timeout = 120000
        xhr.upload.onprogress = e => {
            if (e.lengthComputable) this.progress = Math.round(e.loaded * 100 / e.total)
        }
        xhr.onloadend = () => {
            if (xhr.status === 201) {
                location.replace(location.pathname)
                return
            }
            this.busy = false
            this.error = ({
                413:'Dosya sunucunun yükleme sınırını aşıyor.',
                409:'Sipariş durumu değişti. Sayfayı yenileyin.',
                419:'Oturumun süresi doldu. Sayfayı yenileyin.',
                422:'Dosya doğrulanamadı. Desteklenen bir dekont seçin.',
                429:'Çok fazla istek gönderildi. Bir dakika bekleyin.'
            })[xhr.status] || 'Yükleme doğrulanamadı. Durumu kontrol edip tekrar deneyin.'
        }
        xhr.send(body)
    }
})
