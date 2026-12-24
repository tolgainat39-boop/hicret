// Runs on the bot host, next to .hicret-key. Never sends WhatsApp messages.
const fs=require('node:fs')
const path=require('node:path')
async function check(){
  const url = new URL('/api/cinar', process.env.HICRET_URL)
  if(url.protocol!=='https:'||url.username||url.password)throw Error()
  const file=path.join(__dirname,'.hicret-key')
  if(fs.statSync(file).mode&0o077)throw Error()
  const key=fs.readFileSync(file,'utf8').trim()
  if(key.length<32)throw Error()
  const result=await fetch(url,{method:'POST',redirect:'error',signal:AbortSignal.timeout(8000),
    headers:{Authorization:'Bearer '+key,Accept:'application/json'},
    body:new URLSearchParams({action:'ping'})})
  if(!result.ok)throw Error()
  const data=await result.json()
  if(data.ok!==true)throw Error()
  console.log(data.group?'Hicret API bağlı, finans grubu tanımlı.':'Hicret API bağlı, finans grubu henüz tanımlanmamış.')
}
check().catch(()=>{ console.error('Bağlantı kurulamadı. HTTPS, HICRET_URL, API anahtarı ve 0600 dosya iznini kontrol edin.');process.exitCode=1 })
