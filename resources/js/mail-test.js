export default () => ({
    busy:false, stop:false, total:0, results:[],
    get summary(){
        const ok=this.results.filter(r=>r.ok).length
        return (this.stop?'Durduruldu · ':'')+this.results.length+' / '+this.total+' tamamlandı · '+ok+' başarılı · '+(this.results.length-ok)+' başarısız'
    },
    async send(form){
        if(this.busy) return
        const select=form.elements.template
        const data=new FormData(form)
        const all=select.value==='all'
        const options=Array.from(select.options).filter(o=>Number(o.value)>0 && (all||o.selected))
        if(!options.length || (all&&!confirm(data.get('email')+' adresine '+options.length+' ayrı test iletisi gönderilsin mi?')))return
        this.results=[];this.total=options.length;this.busy=true;this.stop=false
        try{
            for(const option of options){
                if(this.stop) break
                data.set('template',option.value)
                const name=option.text
                try{
                    const response=await fetch(form.action,{method:'POST',body:data,headers:{Accept:'application/json'}})
                    const result=await response.json()
                    this.results.push({name,ok:!!result.ok,message:response.status===429?'Gönderim sınırına ulaşıldı. Beş dakika bekleyin.':result.message||'İşlem doğrulanamadı.'})
                    if(!response.ok) this.stop=true
                }catch{
                    this.results.push({name,ok:false,message:'Bağlantı kesildi. Sonuç doğrulanamadı.'})
                    this.stop=true
                }
            }
        }finally{this.busy=false}
    }
})
