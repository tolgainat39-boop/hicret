const {test} = require('node:test')
const assert = require('node:assert/strict')
const fs = require('node:fs')
const attach = require('../hicret-cinar.cjs')

test('Yalnız bu gruptaki Hicret bot mesajına verilen Onay işlenir', async t => {
  process.env.HICRET_URL = 'https://example.test'
  const events = {}, calls = []
  const group = '123456@g.us'
  const bot = '905550000001@c.us', sender = '905550000002@c.us'
  t.mock.method(fs, 'readFileSync', () => 'x'.repeat(48))
  t.mock.method(global, 'fetch', async (url, options) => {
    assert.equal(url.pathname, '/api/cinar')
    calls.push(Object.fromEntries(options.body))
    return {ok:true, json:async () => ({ok:true,group})}
  })
  attach({
    on: (name,fn) => (events[name] ??= []).push(fn),
    info:{wid:{_serialized:bot}},
    getChatById:async () => ({
      isGroup:true, id:{_serialized:group},
      participants:[bot,sender].map(id => ({id:{_serialized:id}}))
    })
  })
  for(const fn of events.ready) await fn()
  const msg = {from:group,author:sender,type:'chat',timestamp:Date.now()/1000,body:'Onay'}
  const send = events.message[0]
  await send(msg)
  const quoted = {fromMe:true,to:group,body:'AVN · Talep abcdef123456'}
  msg.hasQuotedMsg=true
  msg.getQuotedMessage=async()=>quoted
  await send(msg)
  quoted.body='Hicret · Hesap\nTalep abcdef123456'
  quoted.fromMe=false
  await send(msg)
  quoted.fromMe=true
  await send(msg)
  assert.deepEqual(calls.map(c=>c.action),['ping','onay'])
  assert.equal(calls[1].arg,'abcdef123456')
  assert.equal(calls[1].members,'905550000002')
})
