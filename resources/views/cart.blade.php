@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>Sepetim</h1>
@forelse($items as $i)
<article><form action="/sepet" method="post">@csrf<input type="hidden" name="id" value="{{$i['id']}}">{{$i['name']}} · {{number_format($i['price']/100,2,',','.')}} ₺<input type="number" min="0" name="qty" value="{{$i['qty']}}" aria-label="Adet"><button>Güncelle</button><button name="qty" value="0">Kaldır</button></form></article>
@empty<p class="my-4">Sepetiniz boş.</p>@endforelse
<a href="/katalog" class="underline">Alışverişe devam et</a>
@if($items)
<h2>KDV dahil toplam {{number_format($total/100,2,',','.')}} ₺</h2>
<form action="/siparis" method="post">@csrf
<input name="customer" placeholder="Ad soyad" required><input name="email" type="email" placeholder="E-posta" required><input name="phone" placeholder="Telefon" required><textarea name="address" placeholder="Fatura adresi" required></textarea>
<label><input type="checkbox" name="accepted" required> Sipariş özetini ve depodan teslim almayı onaylıyorum.</label><button>Sipariş oluştur</button></form>
@endif</div>
@endsection
