// Load once with the existing whatsapp-web.js Client before initialize().
const fs = require('node:fs')
const path = require('node:path')
const attached = new WeakSet()

module.exports = function attachHicret(client) {
  let endpoint
  try {
    endpoint = new URL('/api/cinar', process.env.HICRET_URL)
    if (endpoint.protocol !== 'https:' || endpoint.username || endpoint.password) throw Error()
  } catch {
    console.warn('[Hicret] HTTPS bağlantısı yapılandırılmadı. Hicret dinleyicisi kapalı.')
    return
  }
  if (attached.has(client)) return
  attached.add(client)
  async function call(fields) {
    const key = fs.readFileSync(path.join(__dirname, '.hicret-key'), 'utf8').trim()
    if (key.length < 32) throw Error('key')
    const response = await fetch(endpoint, {
      method: 'POST', redirect: 'error', signal: AbortSignal.timeout(8000),
      headers: {Accept:'application/json','User-Agent':'Hicret-Cinar/1.0', Authorization: 'Bearer ' + key},
      body: new URLSearchParams(fields)
    })
    if (!response.ok) throw Error('api')
    return response.json()
  }
  const warn = () => console.warn('[Hicret] Bağlantı veya WhatsApp kimlik doğrulama hatası')
  let ready = false
  let group = ''
  client.on('ready', () => { ready = true })
  client.on('disconnected', () => { ready = false; group = '' })

  async function phone(id) {
    if (id?.endsWith('@lid')) {
      const [contact] = await client.getContactLidAndPhone([id])
      if (contact?.lid !== id) throw Error('lid')
      id = contact.pn
    }
    const number = /^([0-9]{8,15})@c\.us$/.exec(id)?.[1]
    if (!number) throw Error('identity')
    return number
  }

  async function roster(id) {
    const chat = await client.getChatById(id)
    if (!chat?.isGroup || chat.id._serialized !== id || !chat.participants?.length) throw Error('group')
    const me = await phone(client.info.wid._serialized)
    const members = new Set()
    for (const participant of chat.participants) {
      members.add(await phone(participant.id._serialized))
    }
    if (!members.delete(me) || !members.size) throw Error('members')
    return [...members].sort().join(',')
  }

  async function poll() {
    if (!ready) return
    try { group = (await call({action:"ping"})).group } catch { group = ""; warn() }
  }
  client.on('ready', poll)
  setInterval(poll, 15000).unref()
  // Incoming messages emit both events. Process each direction only once.
  client.on('message_create', msg => msg.fromMe && handle(msg, true))
  client.on('message', msg => !msg.fromMe && handle(msg, false))

  async function handle(msg, own) {
    const chat = own ? msg.to : msg.from
    if (msg.type !== 'chat' || !chat?.endsWith('@g.us') || (!own && !msg.author)) return
    if (!msg.timestamp || Math.abs(Date.now()/1000 - msg.timestamp) > 120) return
    const text = msg.body?.trim() || ''
    const reply = body => own ? client.sendMessage(chat, body) : msg.reply(body)
    try {
      const identity = own ? client.info.wid._serialized : msg.author
      if (text === '!hicret grup') {
        const result = await call({action:'grup', phone:await phone(identity)})
        if (result.ok) await reply('Hicret grup kimliği · ' + chat)
        else if (own) console.warn('[Hicret] Bot numarası panelde yetkili değil')
        return
      }
      if (chat !== group) return
      let action, arg = ''
      if (text === '!hicret durum') action = 'durum'
      else if (/^TR(?:\s*[0-9]){24}$/i.test(text)) {
        action = 'hesap'
        arg = text
      } else if (/^onay$/i.test(text) && msg.hasQuotedMsg) {
        const original = await msg.getQuotedMessage()
        if (!original.fromMe || original.to !== chat) return
        arg = /^Hicret · [\s\S]*Talep ([a-f0-9]{12})$/.exec(original.body)?.[1]
        if (!arg) return
        action = 'onay'
      } else return
      const sender = await phone(identity)
      const members = await roster(chat)
      // roster omits the service account. Include it for its own commands
      // so the server checks its authorization alongside all other members.
      const result = await call({action, group:chat, phone:sender, arg,
                                 members:own ? members + ',' + sender : members})
      if (result.ok && result.message) await reply(result.message)
    } catch { warn() }
  }
}
