@extends('layout')
@section('title','İletişim ve Teknik Destek')
@section('description','Jeneratör, kompresör ve endüstriyel ekipmanlar hakkında bilgi ve teklif almak için iletişim formunu kullanın.')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>İletişim ve destek</h1>
<article class="mb-5"><h2>{{$seller->company}}</h2><p>{{$seller->address}}</p>
@if($seller->email)<a class="block action-link" href="mailto:{{$seller->email}}">{{$seller->email}}</a>@endif
@if($seller->phone)<a class="block action-link" href="tel:{{preg_replace('/[^0-9+]/','',$seller->phone)}}">{{$seller->phone}}</a>@endif
@if($seller->hours)<p>{{$seller->hours}}</p>@endif
@if($seller->maps)<a class="action-link" href="{{$seller->maps}}" rel="noopener" target="_blank">Haritada görüntüle</a>@endif
</article><article><h2>Destek talebi oluştur</h2><form action="/talep" method="post">@csrf<input type="hidden" name="kind" value="Destek">
@include('privacy-links')
<input name="name" required placeholder="Ad soyad"><input type="email" name="email" value="{{auth()->user()?->email}}" required placeholder="E-posta"><input name="phone" placeholder="Telefon"><textarea name="message" required placeholder="Mesajınız" class="w-full"></textarea><button>Talep gönder</button></form></article></div>
@endsection
