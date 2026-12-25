@extends('layout')
@php
$label=Str::contains($p->name,$p->brand,true)?$p->name:$p->brand.' '.$p->name;
if($p->model && !Str::contains($label,$p->model,true)) $label.=' '.$p->model;
$details=$specs->take(3)->map(fn($spec)=>$spec->name.' '.$spec->value)->implode(', ');
$excerpt=Str::limit(Str::squish($label.' · '.($details?$details.'. ':'').$p->description),155);
@endphp
@section('title',$p->seo_title?:$label)
@section('description',$p->meta?:$excerpt)
@section('store','1')
@section('meta')
@include('breadcrumbs',['trail'=>[$category->name=>url('/kategori/'.$category->slug),$p->name=>url()->current()]])
@php
$schema=['@context'=>'https://schema.org','@type'=>'Product','name'=>$p->name,'sku'=>$p->sku,'description'=>$p->description,'image'=>asset('storage/'.$p->photo),'brand'=>['@type'=>'Brand','name'=>$p->brand]];
if($rating!==null)$schema['aggregateRating']=['@type'=>'AggregateRating','ratingValue'=>round($rating,2),'reviewCount'=>$reviews->total()];
if($p->purchasable)$schema['offers']=['@type'=>'Offer','url'=>url()->current(),'priceCurrency'=>'TRY','price'=>\App\Services\Catalog::price($p)/100,'availability'=>'https://schema.org/'.($p->stock>=$p->minimum?'InStock':'OutOfStock')];
@endphp
<script type="application/ld+json">{!! json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
@section('content')
<div class="wrap py-8">
<nav class="text-sm mb-5"><a href="/">Ana sayfa</a> / <a href="/kategori/{{$category->slug}}">{{$category->name}}</a> / {{$p->name}}</nav>
<div class="grid md:grid-cols-2 gap-8">
<div x-data="{src:@js(asset('storage/'.$p->photo))}" class="min-w-0">
<a :href="src" target="_blank" rel="noopener"><img class="bg-white aspect-square object-contain w-full" :src="src" src="/storage/{{$p->photo}}" alt="{{$p->alt?:$p->name}}"></a>
<div class="flex overflow-auto gap-3 mt-3">@foreach($photos as $img)<button class="p-1 bg-white shrink-0" @click="src=@js(asset('storage/'.$img))"><img width="76" src="/storage/{{$img}}" alt="Görsel {{$loop->iteration}}"></button>@endforeach</div></div>
<div>{{$p->brand}} · {{$p->model}} / {{$p->sku}}<h1 class="my-6">{{$p->name}}</h1>
@foreach($variants as $v)<a href="/urun/{{$v->slug}}" @class(['inline-block p-3 mr-2 mb-4 border','border-orange-500'=>$v->id===$p->id])>{{$v->variant}}</a>@endforeach
<div>@include('buy')</div>
@if($p->purchasable&&$p->stock<$p->minimum)
@auth<form action="/stok/{{$p->id}}" method="post">@csrf<button>Stokta olunca haber ver</button><button name="cancel" value="1">Bildirimi kaldır</button></form>@else<a href="/giris">Stok bildirimi için giriş yapın</a>@endauth
@endif
@if($contact)<a class="underline" href="https://wa.me/{{$contact}}?text={{rawurlencode('Merhaba, '.$p->name.' hakkında bilgi almak istiyorum. '.url()->current())}}">WhatsApp ile bilgi al</a>@endif
<p class="mt-6 whitespace-pre-line">{{$p->description}}</p>
@foreach(['warranty'=>'Garanti','service'=>'Servis','lead_time'=>'Teslimat'] as $field=>$label)@if($p->$field)<h2>{{$label}}</h2><p>{{$p->$field}}</p>@endif @endforeach
@if($p->kg)<p>Ağırlık · {{floatval($p->kg)}} kg</p>@endif
@if($p->dimensions)<p>Boyutlar · {{$p->dimensions}}</p>@endif
@if($p->origin)<p>Menşei · {{$p->origin}}</p>@endif
@if($p->catalog_pdf)<a class="block underline" href="/storage/{{$p->catalog_pdf}}" download>Teknik katalog (PDF)</a>@endif
@if($p->video)<a class="block underline" target="_blank" rel="noopener" href="{{$p->video}}">Ürün videosu</a>@endif
@if($p->quotable)<a class="btn block my-3" href="#teklif">{{$p->freight_quote?'Nakliye dahil teklif iste':'Kurumsal teklif al'}}</a>@endif
@if($p->manual)<a class="underline" href="/storage/{{$p->manual}}" download>Kılavuz (PDF)</a>@endif
</div></div>
@if($specs->count())<h2>Teknik özellikler</h2><table class="w-full bg-white text-left">@foreach($specs as $spec)<tr class="border-b border-gray-200"><th class="p-4">{{$spec->name}}</th><td>{{$spec->value}}</td></tr>@endforeach</table>@endif
@include('feedback')
@foreach(['Uyumlu aksesuarlar'=>$accessories,'Benzer ürünler'=>$related,'Son görüntülenenler'=>$recent] as $label=>$items)
@if($items->count())<h2>{{$label}}</h2><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">@foreach($items as $item)<a class="p-4 bg-white font-bold" href="/urun/{{$item->slug}}"><img class="h-36 object-contain" loading="lazy" src="/storage/{{$item->photo}}" alt="{{$item->name}}">{{$item->name}}</a>@endforeach</div>@endif
@endforeach</div>
@endsection
