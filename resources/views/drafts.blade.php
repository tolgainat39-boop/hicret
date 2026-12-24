@extends('layout')
@section('content')
<div class="wrap py-8"><h1>Manuel sipariş</h1>
<article><p>Ürünleri hazırlayın. Müşteri güncel fiyatı, adresi ve sözleşmeleri onayladığında sipariş oluşur. Bağlantı 24 saat geçerlidir.</p>
<form action="/panel/manuel" class="my-5" method="post">@csrf<input name="email" required type="email" placeholder="Müşteri e-postası"><textarea required name="items" placeholder="Her satıra SKU=adet girin"></textarea><input required name="password" type="password" placeholder="Parola"><button>Özel bağlantıyı oluştur</button></form>
@if(session('draftUrl'))<label>Yalnızca müşteriye iletilecek bağlantı<input class="w-full" readonly value="{{session('draftUrl')}}" onclick="this.select()"></label>@endif</article>
@foreach($drafts as $draft)<p>#{{$draft->id}} · {{$draft->email}} · {{$draft->created_at}} · {{$draft->order_id?'HE-'.$draft->order_id:'Taslak'}}</p>@endforeach{{$drafts->links()}}</div>
@endsection
