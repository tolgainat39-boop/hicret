@php($currentPrice=\App\Services\Catalog::price($p))
@if($currentPrice<$p->price)<del>{{number_format($p->price/100,2,',','.')}} ₺</del> <strong class="text-green-700">%{{floor(100*($p->price-$currentPrice)/$p->price)}} indirim</strong><br>@endif
<b class="text-xl">{{number_format($currentPrice/100,2,',','.')}} ₺</b><p class="text-xs my-2">%{{$p->vat}} KDV dahil · {{ !$p->purchasable && $p->quotable ? 'Stok ve teslim süresi için teklif isteyin' : 'Stok '.$p->stock }}</p>
@if($p->purchasable && $p->stock>=$p->minimum)<form class="add-to-cart" method="post" action="/sepet">@csrf<input type="hidden" name="id" value="{{$p->id}}"><input class="w-20" aria-label="Adet" type="number" name="qty" min="{{$p->minimum}}" max="{{min($p->stock,$p->maximum)}}" value="{{$p->minimum}}"><button name="add" value="1">Sepete ekle</button></form>@endif
<div class="item-actions flex flex-wrap gap-3 my-3">
@foreach(['favorites'=>'Favori','compare'=>'Karşılaştır'] as $key=>$text)
<form action="/liste/{{$key}}/{{$p->id}}" method="post">@csrf
<button class="bg-transparent p-1 text-sm hover:bg-gray-100">@include('symbol',['icon'=>$key==='favorites'?'heart':'compare']) {{$text}}</button></form>
@endforeach
</div>
