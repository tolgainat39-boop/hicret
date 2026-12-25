@extends('layout')
@section('content')
<div class="wrap py-8"><h1>E-posta kampanyaları</h1>
<p>Yalnızca adresi doğrulanmış ve izin vermiş hesaplar uygundur. Şu anda {{$count}} kişi.</p>
<article><h2>Ödeme hatırlatmaları</h2>
<form method="post">@csrf<label>Bekleme süresi (saat, boş bırakınca kapanır) <input type="number" min="1" name="hours" value="{{$hours}}"></label><input name="password" type="password" required placeholder="Parola"><button name="action" value="schedule">Kaydet</button></form>
<form class="mt-5" method="post">@csrf<input name="id" type="number" placeholder="Sipariş no"><input required type="password" name="password" placeholder="Parola"><button name="action" value="remind">Hatırlatmayı kuyruğa al</button></form>
<p>Numara boşsa en az bir saattir ödeme bekleyen uygun siparişler seçilir. Aynı siparişe ikinci hatırlatma gönderilmez.</p></article>
<article><h2>Yeni kampanya</h2><form method="post">@csrf<label>Şablon<select name="kind"><option>Kampanya</option><option>Kupon</option></select></label><label>Alıcılar<select name="segment">@foreach(\App\Jobs\Outreach::SEGMENTS as $segment)<option>{{$segment}}</option>@endforeach</select></label><input name="subject" placeholder="Konu" required><textarea name="message" class="w-full" rows="6" required placeholder="E-posta metni"></textarea><input required name="password" type="password" placeholder="Parola"><button name="action" value="draft">Kaydet ve önizle</button></form></article>
@foreach($campaigns as $item)<article>@php([$headline,$message]=\App\Services\Letters::render($item->kind,['{konu}'=>$item->subject,'{mesaj}'=>$item->message]))
<h3>{{$headline}}</h3><p>{{$item->kind}} · {{$item->segment}}</p><p class="my-4 whitespace-pre-line">{{$message}}</p>
@if($item->sent_at)Kuyruğa alındı · {{$item->sent_at}}
@else<form method="post">@csrf<input type="hidden" name="id" value="{{$item->id}}"><input type="password" name="password" required placeholder="Parola"><button name="action" value="send">İzinli alıcılara gönder</button></form>@endif
</article>@endforeach
{{$campaigns->links()}}</div>
@endsection
