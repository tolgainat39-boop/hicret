@extends('layout')
@section('content')
<article class="mx-auto max-w-md"><h2>Giriş yap</h2><form method="post">@csrf<input type="email" name="email" placeholder="E-posta" required><input type="password" name="password" placeholder="Parola" required><input name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="İkinci adım kodu (açıksa)"><button>Giriş yap</button></form></article>
<div class="text-center"><a class="underline" href="/takip">Parolamı unuttum</a></div>
<article class="mx-auto max-w-md"><h2>Hesap oluştur</h2><form method="post" action="/kayit">@csrf<input required name="name" placeholder="Ad soyad"><input required type="email" name="email" placeholder="E-posta"><input required name="password" type="password" minlength="12" placeholder="Parola (en az 12 karakter)"><input required name="password_confirmation" type="password" placeholder="Parola tekrarı"><button>Üye ol</button></form></article>
@endsection
