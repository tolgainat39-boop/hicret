@extends('layout')
@section('title','İletişim ve Teknik Destek')
@section('description','Jeneratör, kompresör ve endüstriyel ekipmanlar hakkında bilgi ve teklif almak için iletişim formunu kullanın.')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>İletişim ve destek</h1>
<article><form action="/talep" method="post">@csrf<input type="hidden" name="kind" value="Destek">
<input name="name" required placeholder="Ad soyad"><input type="email" name="email" value="{{auth()->user()?->email}}" required placeholder="E-posta"><input name="phone" placeholder="Telefon"><textarea name="message" required placeholder="Mesajınız" class="w-full"></textarea><button>Talep gönder</button></form></article></div>
@endsection
