@extends('layout')
@section('access','1')
@php($signup=request('islem')==='kayit' && DB::table('settings')->value('registration'))
@section('title',$signup?'Hesap oluştur':'Giriş yap')
@section('content')
@if(DB::table('settings')->value('registration'))
<nav class="auth-nav"><a href="/giris" aria-current="{{$signup?'false':'page'}}">Giriş yap</a><a href="/giris?islem=kayit" aria-current="{{$signup?'page':'false'}}">Üye ol</a></nav>
@endif
<h1>{{$signup?'Hesap oluştur':'Tekrar hoş geldiniz'}}</h1>
<p>{{$signup?'Sipariş ve tekliflerinizi tek yerden yönetin.':'Devam etmek için hesabınıza giriş yapın.'}}</p>
<form action="{{$signup?'/kayit':'/giris'}}" method="post" class="stack">@csrf
@if($signup)<label>Ad soyad<input required name="name" autocomplete="name" value="{{old('name')}}"></label>@endif
<label>E-posta adresi<input type="email" name="email" autocomplete="email" value="{{old('email')}}" placeholder="ad@firma.com" required></label>
<div><div class="line"><label for="password">Parola</label>@unless($signup)<a href="/takip?islem=parola">Parolamı unuttum</a>@endunless</div>
@include('secret',['field'=>'password','auto'=>$signup?'new-password':'current-password'])
@if($signup)<small>En az 12 karakter kullanın.</small>@endif</div>
@if($signup)<div><label for="password_confirmation">Parola tekrarı</label>@include('secret',['field'=>'password_confirmation','auto'=>'new-password'])</div>
@else
<details @if($errors->any()) open @endif><summary>İki aşamalı doğrulama kodu</summary><label>Doğrulama veya kurtarma kodu<input name="otp" autocomplete="one-time-code" maxlength="24"></label></details>
@endif
@if($signup) @include('privacy-links') @endif
<button>{{$signup?'Hesap oluştur':'Giriş yap'}} @include('symbol',['icon'=>'arrow'])</button>
</form>
<a class="cross-link" href="/takip">@include('symbol',['icon'=>'box']) Üye olmadan sipariş takibi</a>
@endsection
