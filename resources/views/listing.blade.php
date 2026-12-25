@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>{{$list==='favorites'?'Favorilerim':'Ürün karşılaştırma'}}</h1>
@if(!$products->count())
    @include('empty-list', [
        'icon' => $list === 'favorites' ? 'heart' : 'compare',
        'title' => $list === 'favorites' ? 'Henüz favoriniz yok' : 'Karşılaştırma listeniz boş',
        'hint' => $list === 'favorites'
            ? 'Beğendiğiniz ürünleri burada görmek için ürün kartındaki kalbe dokunun.'
            : 'Fiyatları ve teknik özellikleri yan yana görmek için ürün kartlarından Karşılaştır seçeneğini kullanın.',
        'action' => 'Ürünleri inceleyin',
    ])
@elseif($list==='compare')
<div class="overflow-auto"><table class="w-full bg-white text-left"><tr><th>Ürün</th>
@foreach($products as $p)<td class="min-w-48 p-4"><a href="/urun/{{$p->slug}}"><img class="h-36 object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}">{{$p->name}}</a><form method="post" action="/liste/compare/{{$p->id}}">@csrf<button>Kaldır</button></form></td>@endforeach</tr>
@foreach(['brand'=>'Marka','model'=>'Model','sku'=>'SKU','effective'=>'Fiyat','kg'=>'Ağırlık (kg)','warranty'=>'Garanti','vat'=>'KDV (%)','stock'=>'Stok','description'=>'Açıklama'] as $key=>$label)
<tr @class(['bg-orange-50'=>$products->pluck($key)->unique()->count()>1])><th class="p-3">{{$label}}</th>@foreach($products as $p)<td class="p-3">{{$key==='effective'?number_format($p->effective/100,2,',','.').' ₺':$p->$key}}</td>@endforeach</tr>
@endforeach
@foreach($specs as $label=>$values)
<tr @class(['bg-orange-50'=>$values->pluck('value')->unique()->count()>1||$values->count()!==$products->count()])><th class="p-3">{{$label}}</th>@foreach($products as $p)<td class="p-3">{{$values->firstWhere('product_id',$p->id)->value??'—'}}</td>@endforeach</tr>
@endforeach</table></div>
@else
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">@foreach($products as $p)<article><a href="/urun/{{$p->slug}}"><img class="h-36 object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}">{{$p->name}}</a>@include('buy')<form method="post" action="/liste/favorites/{{$p->id}}">@csrf<button>Listeden kaldır</button></form></article>@endforeach</div>
@endif</div>
@endsection
