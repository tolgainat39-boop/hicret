@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>{{$list==='favorites'?'Favorilerim':'Ürün karşılaştırma'}}</h1>
@if(!$products->count())<p class="my-6">Listeniz boş. <a class="underline" href="/katalog">Ürünleri inceleyin</a></p>
@elseif($list==='compare')
<div class="overflow-auto"><table class="w-full bg-white text-left"><tr><th>Ürün</th>
@foreach($products as $p)<td class="min-w-48 p-4"><a href="/urun/{{$p->slug}}"><img class="h-36 object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}">{{$p->name}}</a><form method="post" action="/liste/compare/{{$p->id}}">@csrf<button>Kaldır</button></form></td>@endforeach</tr>
@foreach(['brand'=>'Marka','sku'=>'SKU','price'=>'Fiyat','vat'=>'KDV (%)','stock'=>'Stok','description'=>'Açıklama'] as $key=>$label)
<tr @class(['bg-orange-50'=>$products->pluck($key)->unique()->count()>1])><th class="p-3">{{$label}}</th>@foreach($products as $p)<td class="p-3">{{$key==='price'?number_format($p->price/100,2,',','.').' ₺':$p->$key}}</td>@endforeach</tr>
@endforeach</table></div>
@else
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">@foreach($products as $p)<article><a href="/urun/{{$p->slug}}"><img class="h-36 object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}">{{$p->name}}</a>@include('buy')<form method="post" action="/liste/favorites/{{$p->id}}">@csrf<button>Listeden kaldır</button></form></article>@endforeach</div>
@endif</div>
@endsection
