<section x-data="mailTest" class="mail-test">
<article>
<h2>Test e-postası gönder</h2>
<p>Yalnızca aşağıdaki adrese örnek içerik gönderilir. Sipariş oluşturulmaz ve müşteri listesi kullanılmaz.</p>
@if(!$settings->smtp && config('mail.default')!=='smtp')
<p class="notice mt-4">Gönderim için önce <a href="/panel/bildirim?bolum=smtp" class="underline">SMTP ayarlarını</a> tamamlayın.</p>
@endif
<form class="mt-5" action="/panel/bildirim/deneme" method="post" @submit.prevent="send($el)">@csrf
<label class="grid grow">Test alıcısı<input type="email" required name="email" value="{{auth()->user()->email}}" :disabled="busy"></label>
<label class="grid grow">Şablon<select name="template" required :disabled="busy">
<option disabled selected value="">Şablon seçin</option>
<option value="all">Tüm şablonlar ({{$templates->count()}} e-posta)</option>
@foreach($templates as $template)<option value="{{$template->id}}">{{$template->state}}</option>@endforeach
</select></label>
<button :disabled="busy" x-text="busy?'Gönderiliyor…':'Test gönder'">Test gönder</button>
<button type="button" x-cloak x-show="busy" @click="stop=true">Sonrakileri durdur</button>
</form>
<p class="mt-4 text-sm">Toplu test sırasında sayfayı açık tutun. SMTP kabulü, iletinin gelen kutusuna ulaştığını garanti etmez.</p>
<div aria-live="polite" x-show="total" class="mt-5" x-cloak>
<progress class="w-full" :max="total" :value="results.length"></progress>
<b x-text="summary"></b>
<template x-for="result in results"><div class="line test-row"><span x-text="result.name"></span><b :class="result.ok?'text-green-700':'text-red-700'" x-text="result.message"></b></div></template>
</div>
</article>
<article><h2>Son test sonuçları</h2>
@forelse($recent as $record)<div class="line test-row"><span>{{Str::after($record->event,'Posta testi · ')}}</span><small>{{$record->created_at}}</small></div>
@empty<p>Henüz test gönderimi yapılmadı.</p>@endforelse</article>
</section>
