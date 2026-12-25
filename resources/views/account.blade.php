@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>Hesabım</h1>
<article><h2>{{auth()->user()->name}}</h2>{{auth()->user()->email}}
@if(!auth()->user()->hasVerifiedEmail())
<section class="my-5 bg-slate-50 p-4 border-l-4 border-orange-500">
<h3 class="font-bold">E-posta adresini doğrula</h3>
<p class="my-3">E-postandaki bağlantıyı aç veya 10 dakika içinde altı haneli kodu gir.</p>
<form action="/dogrula/kod" method="post">@csrf
<label>Doğrulama kodu <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
<button>Doğrula</button></form>
<form class="mt-3" action="/dogrula" method="post">@csrf<button>Yeni kod gönder</button></form>
</section>@endif
<form method="post" class="mt-5">@csrf<label>Ad soyad <input name="name" required value="{{auth()->user()->name}}"></label><input type="password" name="current_password" placeholder="Parola değişikliği için mevcut parola" autocomplete="current-password"><input type="password" name="password" placeholder="Yeni parola"><input type="password" name="password_confirmation" placeholder="Yeni parola tekrarı"><label><input name="consent" type="checkbox" value="1" @checked(auth()->user()->marketing_consent)> Sepet hatırlatma ve kampanya e-postası almak istiyorum.</label><button>Kaydet</button></form></article>
@include('otp')
@include('addresses')
<h2>Teklif ve destek taleplerim</h2><a href="/iletisim" class="action-link">Yeni destek talebi</a>
@foreach($inquiries as $i)<article><a class="action-link" href="/talep/{{decrypt($i->access)}}">{{$i->kind}} #{{$i->id}} · {{$i->state}}</a></article>@endforeach
<h2>Siparişlerim</h2>
@forelse($orders as $o)<article>HE-{{$o->id}} · {{$o->status}} · {{$o->delivery}} · {{number_format($o->total/100,2,',','.')}} ₺
@if($o->access)<a class="btn" href="/siparis/{{decrypt($o->access)}}">Detaylar ve dekont</a>@endif</article>
@empty<p>Henüz siparişiniz yok.</p>@endforelse
{{$orders->links()}}</div>
@endsection
