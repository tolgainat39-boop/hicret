@extends('layout')
@section('store','1')
@section('title',request('brand')?:($categories->firstWhere('slug',request('category'))->name??'Katalog'))
@php($scope=request('brand')?$brands->firstWhere('name',request('brand')):$categories->firstWhere('slug',request('category')))
@section('meta')
@if($scope?->description)<meta name="description" content="{{Str::limit($scope->description,155)}}">@endif
@endsection
@section('content')
<div class="wrap py-6">
<h2>{{request('brand')?:($categories->firstWhere('slug',request('category'))->name??'Tüm ürünler')}}</h2>
@if($scope?->description)<p class="mb-4">{{$scope->description}}</p>@endif
<div class="flex gap-3 flex-wrap">@foreach($categories->where('parent_id',$categories->firstWhere('slug',request('category'))->id??null) as $cat)<a class="p-4 bg-white font-bold border-l-4 border-orange-500 grow" href="/kategori/{{$cat->slug}}">{{$cat->name}} →</a>@endforeach</div>
@if(!request()->is('/'))
<details open class="my-6"><summary class="cursor-pointer font-bold">Filtreler · {{$products->total()}} ürün</summary>
<form action="/katalog" class="my-5"><select name="brand"><option value="">Tüm markalar</option>@foreach($brands as $brand)<option @selected(request('brand')===$brand->name)>{{$brand->name}}</option>@endforeach</select>
@foreach($specs as $key=>$rows)<label>{{$key}} <select name="spec[{{md5($key)}}]"><option value="">Tümü</option>@foreach($rows as $row)<option @selected(request('spec.'.md5($key))===$row->value)>{{$row->value}}</option>@endforeach</select></label>@endforeach
<input type="number" name="min" placeholder="En az ₺" value="{{request('min')}}" class="w-32"><input type="number" name="max" placeholder="En çok ₺" value="{{request('max')}}" class="w-32">
<label><input type="checkbox" name="sale" value="1" @checked(request('sale'))> İndirimli</label><input name="q" value="{{request('q')}}" placeholder="Ürün ara"><input type="hidden" name="category" value="{{request('category')}}"><select name="sort"><option>Önerilen</option><option value="new" @selected(request('sort')==='new')>En yeni</option><option value="popular" @selected(request('sort')==='popular')>En çok görüntülenen</option><option value="low" @selected(request('sort')==='low')>Artan fiyat</option><option value="high" @selected(request('sort')==='high')>Azalan fiyat</option></select><label><input type="checkbox" name="stock" value="1" @checked(request('stock'))> Stokta</label><button>Filtrele</button></form></details>
@endif
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
@forelse($products as $p)
<article><a href="/urun/{{$p->slug}}"><img loading="lazy" class="aspect-square object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}"><small>{{$p->brand}}</small><h3 class="my-3">{{$p->name}}</h3></a>@foreach(($highlights[$p->id]??collect())->take(3) as $spec)<p class="text-sm text-slate-600">{{$spec->name}} · {{$spec->value}}</p>@endforeach @include('buy')</article>
@empty
@if(!request()->is('/'))<p>Bu seçimde ürün bulunamadı. <a class="underline" href="/katalog">Tüm ürünler</a></p>@endif
@endforelse</div>{{$products->links()}}</div>
@endsection
