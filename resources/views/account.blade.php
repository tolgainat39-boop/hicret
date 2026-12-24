@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>Hesabım</h1>
<article><h2>{{auth()->user()->name}}</h2>{{auth()->user()->email}}
@if(!auth()->user()->hasVerifiedEmail())<form action="/dogrula" method="post">@csrf<button>Doğrulama e-postasını tekrar gönder</button></form>@endif
<form method="post" class="mt-5">@csrf<label>Ad soyad <input name="name" required value="{{auth()->user()->name}}"></label><input type="password" name="current_password" placeholder="Mevcut parola" required><input type="password" name="password" placeholder="Yeni parola"><input type="password" name="password_confirmation" placeholder="Yeni parola tekrarı"><button>Kaydet</button></form></article>
@include('otp')
<h2>Siparişlerim</h2>
@forelse($orders as $o)<article>HE-{{$o->id}} · {{$o->status}} · {{$o->delivery}} · {{number_format($o->total/100,2,',','.')}} ₺
@if($o->access)<a class="btn" href="/siparis/{{decrypt($o->access)}}">Detaylar ve dekont</a>@endif</article>
@empty<p>Henüz siparişiniz yok.</p>@endforelse
{{$orders->links()}}</div>
@endsection
