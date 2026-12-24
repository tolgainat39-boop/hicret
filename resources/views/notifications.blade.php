@extends('layout')
@section('content')
<div class="wrap py-10"><a href="/panel">← Yönetim</a><h1>Bildirim merkezi</h1>
<form method="post" action="/panel/bildirim/read" class="my-4">@csrf<button>Tümünü okundu işaretle</button></form>
@foreach($alerts as $alert)<article><a href="{{$alert->path}}">{{$alert->created_at}} · {{$alert->title}}</a>
@if(!$alert->read_at)<form method="post" action="/panel/bildirim/read">@csrf<button name="id" value="{{$alert->id}}">Okundu</button></form>@endif</article>@endforeach
{{$alerts->links()}}
<article><h2>SMTP</h2>
<form method="post" action="/panel/bildirim/smtp">@csrf
@foreach(['host'=>'Sunucu','username'=>'Kullanıcı','sender'=>'Gönderen e-posta','label'=>'Gönderen adı'] as $key=>$label)
<label class="grid">{{$label}}<input name="{{$key}}" value="{{$smtp[$key]??''}}" required></label>
@endforeach
<select name="port"><option value="465">465 · TLS</option><option value="587" @selected(($smtp['port']??0)==587)>587 · STARTTLS</option></select>
<input type="password" name="secret" placeholder="SMTP parolası" autocomplete="new-password">
<input type="password" name="password" required placeholder="Yönetici parolası"><button>Kaydet</button></form>
<form class="mt-5" method="post" action="/panel/bildirim/test">@csrf<input type="password" required name="password" placeholder="Yönetici parolası"><button>Kendime test e-postası gönder</button></form></article>
<article><form method="post" action="/panel/bildirim/analytics">@csrf<label><input type="checkbox" value="1" name="analytics" @checked($settings->analytics)> Günlük anonim oturum sayımı (31 gün saklanır)</label><input required type="password" name="password" placeholder="Yönetici parolası"><button>Kaydet</button></form></article>
<h2>Sipariş e-postaları</h2><p>Kullanılabilir alanlar {isim}, {firma}, {siparis}, {durum}</p>
@foreach($templates as $t)<article><details><summary class="cursor-pointer">{{$t->state}}</summary><form action="/panel/bildirim/template" method="post">@csrf<input type="hidden" name="id" value="{{$t->id}}"><input class="w-full" name="subject" value="{{$t->subject}}"><textarea rows="5" class="w-full" name="body">{{$t->body}}</textarea><input name="password" required type="password" placeholder="Yönetici parolası"><button>Kaydet</button></form></details></article>@endforeach</div>
@endsection
