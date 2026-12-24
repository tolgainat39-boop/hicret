@extends('layout')
@section('content')
<div class="wrap py-8">
@foreach(['Sipariş bağlantımı gönder','Parolamı sıfırla'] as $i=>$label)
<article><h2>{{$label}}</h2><form method="post">@csrf
@if(!$i)<input required name="order" type="number" placeholder="Sipariş numarası">@endif
<input required name="email" type="email" placeholder="E-posta"><button>Bağlantı iste</button></form></article>
@endforeach</div>
@endsection
