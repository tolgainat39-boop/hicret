@extends('layout')
@section('store','1')
@php
$scope=request('brand')?$brands->firstWhere('name',request('brand')):$categories->firstWhere('slug',request('category'));
$topic=$scope?->name ?: 'Jeneratör ve Kompresör';
$summary=$scope?->description ?: "$topic ürünlerini fiyat, stok ve teknik özelliklerine göre karşılaştırın. İhtiyacınıza uygun ekipmanı seçin veya kurumsal teklif isteyin.";
@endphp
@section('title',$topic.(request('category')?' | Modeller ve Fiyatlar':' Modelleri ve Fiyatları'))
@section('description',Str::limit($summary,155))
@section('meta')
@if($scope)
@include('breadcrumbs',['trail'=>['Katalog'=>url('/katalog'),$topic=>url()->current()]])
@endif
@endsection
@section('content')
@php
$category=$categories->firstWhere('slug',request('category'));
$children=$categories->where('parent_id',$category?->id)->sortBy('position');
$clear=$category?'/kategori/'.$category->slug:'/katalog';
$parent=$category?->parent_id?$categories->firstWhere('id',$category->parent_id):null;
@endphp
<div class="wrap catalogue" x-data="{rows:false}">
<div class="crumb"><a href="/">Ana sayfa</a> / <a href="/katalog">Katalog</a>
@if($parent) / <a href="/kategori/{{$parent->slug}}">{{$parent->name}}</a>@endif
@if($category) / {{$category->name}}@endif</div>
<h1>{{$category?->name ?: (request('brand') ?: 'Tüm ürünler')}}</h1>
@if($scope?->description)<p class="text-slate-600 mt-2">{{$scope->description}}</p>@endif
@if($category)<a class="inline-block mt-3 text-sm underline" href="/rehber">Satın alma rehberlerini inceleyin</a>@endif
@if($children->count())
<div class="subcategories">
@foreach($children as $cat)<a href="/kategori/{{$cat->slug}}">@if($cat->photo??null)<img src="/storage/{{$cat->photo}}" alt="">@endif{{$cat->name}} @include('symbol',['icon'=>'arrow'])</a>@endforeach
</div>
@endif
<div class="browse">
<details class="facets" open x-init="$el.open=window.innerWidth>=900">
<summary>@include('symbol',['icon'=>'filter']) Filtreler <span>⌄</span></summary>
<form action="/katalog" id="filters" class="stack">
<input type="hidden" name="category" value="{{request('category')}}">
<label>Ürün ara<input name="q" value="{{request('q')}}" placeholder="Ürün veya model"></label>
<label>Marka<select name="brand"><option value="">Tüm markalar</option>@foreach($brands as $brand)<option @selected(request('brand')===$brand->name)>{{$brand->name}}</option>@endforeach</select></label>
@foreach($specs as $key=>$rows)<label>{{$key}} <select name="spec[{{md5($key)}}]"><option value="">Tümü</option>@foreach($rows as $row)<option @selected(request('spec.'.md5($key))===$row->value)>{{$row->value}}</option>@endforeach</select></label>@endforeach
<fieldset><legend>Fiyat aralığı (₺)</legend><div class="flex gap-2"><input type="number" min="0" step="0.01" name="min" aria-label="En az fiyat" placeholder="En az" value="{{request('min')}}"><input type="number" min="0" step="0.01" name="max" aria-label="En çok fiyat" placeholder="En çok" value="{{request('max')}}"></div></fieldset>
<label><input type="checkbox" name="stock" value="1" @checked(request('stock'))> Stokta olanlar</label>
<label><input type="checkbox" name="sale" value="1" @checked(request('sale'))> İndirimli ürünler</label>
<button>Filtreleri uygula</button><a class="text-center" href="{{$clear}}">Filtreleri temizle</a></form></details>
<section class="min-w-0">
<div class="line sortbar"><b>{{$products->total()}} ürün</b>
<select name="sort" form="filters" aria-label="Sıralama" onchange="this.form.requestSubmit()">
@foreach([''=>'Önerilen','new'=>'En yeni','popular'=>'En çok görüntülenen','low'=>'Artan fiyat','high'=>'Azalan fiyat'] as $val=>$text)
<option value="{{$val}}" @selected(request('sort')===$val)>{{$text}}</option>
@endforeach</select>
<div class="mode">
@foreach(['grid'=>'Izgara','list'=>'Liste'] as $icon=>$label)
<button aria-label="{{$label}}" :aria-pressed="{{$icon==='list'?'rows':'!rows'}}" @click="rows={{$icon==='list'?'true':'false'}}">@include('symbol')</button>
@endforeach</div></div>
<div class="results" :class="{'row-mode':rows}">
@forelse($products as $p)
<article><a href="/urun/{{$p->slug}}"><img loading="lazy" class="aspect-square object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}"><div><small>{{$p->brand}}</small><h3 class="my-3">{{$p->name}}</h3></div></a><div class="features">@foreach(($highlights[$p->id]??collect())->take(3) as $spec)<p class="text-sm text-slate-600">{{$spec->name}} · {{$spec->value}}</p>@endforeach</div><div class="purchase">@include('buy')</div></article>
@empty
<div class="empty"><span class="stamp">@include('symbol',['icon'=>'search'])</span><h2>Bu seçimde ürün bulunamadı</h2><p>Diğer kategorileri inceleyebilir veya aradığınız ekipman için bize ulaşabilirsiniz.</p>
<a class="btn" href="{{request()->hasAny(['q','brand','stock','sale','min','max','spec'])?$clear:'/katalog'}}">{{request()->hasAny(['q','brand','stock','sale','min','max','spec'])?'Filtreleri temizle':'Tüm ürünler'}}</a> <a href="/iletisim">İletişim →</a></div>
@endforelse</div>{{$products->links()}}</section></div></div>
@endsection
