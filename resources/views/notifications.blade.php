@extends('layout')
@section('content')
<div class="wrap py-10"><a href="/panel">← Yönetim</a><h1>Bildirim merkezi</h1>
@php
$tabs=['liste'=>'Bildirimler','smtp'=>'SMTP ve analiz','test'=>'E-posta testi','sablon'=>'E-posta şablonları'];
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
@include('tabs')
@if($active==='test')
@include('mail-test')
@endif
@if($active==='liste')
<form method="post" action="/panel/bildirim/read" class="my-4">@csrf<button>Tümünü okundu işaretle</button></form>
@foreach($alerts as $alert)<article><a href="{{$alert->path}}">{{$alert->created_at}} · {{$alert->title}}</a>
@if(!$alert->read_at)<form method="post" action="/panel/bildirim/read">@csrf<button name="id" value="{{$alert->id}}">Okundu</button></form>@endif</article>@endforeach
{{$alerts->appends(['bolum'=>$active])->links()}}

@endif
@if($active==='smtp')
<article><h2>Giden posta sunucusu</h2>
@if(!$settings->smtp)<p>Destek hesabının sunucu bilgileri hazır. Etkinleştirmek için posta kutusu parolasını girin.</p>@endif
<form method="post" action="/panel/bildirim/smtp">@csrf
@foreach(['host'=>'Sunucu','username'=>'Kullanıcı','sender'=>'Gönderen e-posta','label'=>'Gönderen adı'] as $key=>$label)
<label class="grid">{{$label}}<input name="{{$key}}" value="{{$smtp[$key]??''}}" required></label>
@endforeach
<select name="port"><option value="465">465 · TLS</option><option value="587" @selected(($smtp['port']??0)==587)>587 · STARTTLS</option></select>
<label>Posta kutusu parolası<input type="password" name="secret" placeholder="{{$settings->smtp?'Değişmediyse boş bırakın':'SMTP parolası'}}" autocomplete="new-password" @required(!$settings->smtp)></label>
<label><input type="checkbox" name="local" value="1" @checked($smtp['local']??false)> Aynı Plesk sunucusuna yerel bağlan (465, sertifika kontrolü açık)</label>
<button>Kaydet</button></form>
<a class="underline block mt-4" href="/panel/bildirim?bolum=test">Test merkezine git →</a></article>
<article><form method="post" action="/panel/bildirim/analytics">@csrf<label><input type="checkbox" value="1" name="analytics" @checked($settings->analytics)> Günlük anonim oturum sayımı (31 gün saklanır)</label><button>Kaydet</button></form></article>

@endif
@if($active==='sablon')
<h2>E-posta şablonları</h2><p>Kullanılabilir alanlar {isim}, {firma}, {siparis}, {durum}</p>
@foreach($templates as $t)<article><details><summary class="cursor-pointer">{{$t->state}}</summary><form action="/panel/bildirim/template" method="post">@csrf<input type="hidden" name="id" value="{{$t->id}}"><input class="w-full" name="subject" value="{{$t->subject}}"><textarea rows="5" class="w-full" name="body">{{$t->body}}</textarea><button>Kaydet</button></form></details></article>@endforeach
@endif
</div>
@endsection
