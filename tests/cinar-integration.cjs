const fs=require('node:fs')
const https=require('node:https')
const http=require('node:http')
const assert=require('node:assert/strict')
const {promisify}=require('node:util')
const {execFile}=require('node:child_process')
const dir=process.env.CINAR_TEST_DIR
const proxy=https.createServer({key:fs.readFileSync(dir+'/key.pem'),cert:fs.readFileSync(dir+'/cert.pem')},(req,res)=>{
  const upstream=http.request({hostname:'127.0.0.1',port:18967,path:req.url,method:'POST',headers:req.headers},response=>{
    res.writeHead(response.statusCode,response.headers)
    response.pipe(res)
  })
  upstream.on('error',()=>res.end())
  req.pipe(upstream)
})
async function run(){
 await new Promise(resolve=>proxy.listen(0,'127.0.0.1',resolve))
 process.env.HICRET_URL='https://127.0.0.1:'+proxy.address().port
 const {stdout}=await promisify(execFile)(process.execPath,[dir+'/check-cinar.cjs'])
 assert.match(stdout,/tanımlı/)
 const events={},replies=[]
 const group='123456@g.us',bot='905550000001@c.us',sender='905550000002@c.us'
 require(dir+'/hicret-cinar.cjs')({
 on:(event,fn)=>(events[event]??=[]).push(fn),
 info:{wid:{_serialized:bot}},
 getChatById:async()=>({isGroup:true,id:{_serialized:group},participants:[bot,sender].map(id=>({id:{_serialized:id}}))})
 })
 for(const fn of events.ready)await fn()
 const msg={from:group,author:sender,type:'chat',timestamp:Date.now()/1000,body:'TR330006100519786457841326',reply:async body=>replies.push(body)}
 await events.message[0](msg)
 assert.match(replies[0],/Talep [a-f0-9]{12}$/)
 msg.body='Onay'
 msg.hasQuotedMsg=true
 msg.getQuotedMessage=async()=>({fromMe:true,to:group,body:replies[0]})
 await events.message[0](msg)
 assert.match(replies[1],/etkinleştirildi/)
 await events.message[0](msg)
 assert.match(replies[2],/geçersiz/)
 console.log('Çınar → HTTPS → Laravel → IBAN geçişi ve tekrar kullanma kontrolü geçti.')
}
run().catch(err=>{console.error(err.message);process.exitCode=1}).finally(()=>proxy.close())
