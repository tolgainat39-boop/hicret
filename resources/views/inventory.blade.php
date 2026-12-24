@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel">← Yönetim</a><h1>Katalog yönetimi</h1><a class="btn my-3" href="/panel/aktar">Toplu ürün işlemleri</a>
<div class="grid md:grid-cols-2 gap-4">
@foreach(['brands'=>'Marka','categories'=>'Kategori'] as $type=>$name)
<article><details><summary class="font-bold cursor-pointer">{{$name}} ekle</summary>
<form action="/panel/tanim/{{$type}}" method="post" enctype="multipart/form-data" class="mt-5">@csrf
<input name="name" required placeholder="{{$name}} adı">
@if($type==='categories')<select name="parent_id"><option value="">Ana kategori</option>@foreach($categories as $cat)<option value="{{$cat->id}}">{{$cat->name}}</option>@endforeach</select>@endif
<textarea name="description" placeholder="Açıklama"></textarea><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><button>Ekle</button></form></details></article>
@endforeach</div>
<article><details @if($product||$errors->any()) open @endif><summary class="font-bold cursor-pointer">{{$product?'Ürünü düzenle':'Yeni ürün ekle'}}</summary>
<form action="/panel/urun{{$product?'/'.$product->id:''}}" class="grid md:grid-cols-2 lg:grid-cols-3 py-5" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="previous" value="{{$product?->stock}}">
@foreach(['name'=>'Ürün adı','model'=>'Model','sku'=>'SKU','barcode'=>'Barkod','family'=>'Varyasyon grup kodu','variant'=>'Varyasyon adı','price'=>'KDV dahil fiyat (₺)','vat'=>'KDV (%)','sale'=>'Kampanyalı fiyat (₺)','starts'=>'Kampanya başı','ends'=>'Kampanya sonu','stock'=>'Stok','threshold'=>'Kritik stok','minimum'=>'En az sipariş','maximum'=>'En çok sipariş','seo_title'=>'SEO başlığı','meta'=>'Meta açıklama','alt'=>'Görsel açıklaması','lead_time'=>'Teslimat süresi'] as $key=>$label)
@php($value=$product?->$key??(['threshold'=>0,'minimum'=>1,'maximum'=>10000][$key]??null))
<label class="grid min-w-0">{{$label}}<input name="{{$key}}" type="{{in_array($key,['starts','ends'])?'date':'text'}}" value="{{old($key,$value&&in_array($key,['sale','price'])?$value/100:$value)}}" @required(in_array($key,['name','sku','price','vat','stock','minimum','maximum','threshold']))></label>
@endforeach
<label class="grid">Marka<select name="brand" required><option value="">Marka seçin</option>@foreach($brands as $brand)<option @selected(old('brand',$product?->brand)===$brand->name)>{{$brand->name}}</option>@endforeach</select></label>
<label class="grid">Kategori<select name="category_id" required>@foreach($categories as $cat)<option value="{{$cat->id}}" @selected(old('category_id',$product?->category_id)==$cat->id)>{{$cat->name}}</option>@endforeach</select></label>
@foreach(['description'=>'Açıklama','specs'=>'Teknik bilgiler (her satırda Özellik=Değer)','warranty'=>'Garanti','service'=>'Servis'] as $key=>$title)
<label class="grid">{{$title}}<textarea rows="5" name="{{$key}}" @required($key==='description')>{{old($key,$key==='specs'?$specs:$product?->$key)}}</textarea></label>
@endforeach
<label class="grid min-w-0">Kapak<input type="file" name="photo" @required(!$product)></label>
<label class="grid min-w-0">Galeriye ekle<input type="file" multiple name="gallery[]"></label>
<label class="grid min-w-0">Kılavuz (PDF)<input type="file" name="manual" accept="application/pdf"></label>
@foreach(['active'=>'Yayında','featured'=>'Öne çıkar','purchasable'=>'Satın alınabilir','quotable'=>'Teklif alınabilir'] as $k=>$title)
<label><input type="checkbox" name="{{$k}}" value="1" @checked($product?$product->$k:in_array($k,['active','purchasable']))> {{$title}}</label>@endforeach
<button>Kaydet</button></form></details></article>
<form action="/panel/katalog"><input name="q" placeholder="Ürün ara" value="{{request('q')}}"><label><input type="checkbox" name="low" value="1" @checked(request('low'))> Kritik stok</label><button>Filtrele</button></form>
@foreach($products as $item)<article class="flex flex-wrap items-center gap-5"><img width="60" src="/storage/{{$item->photo}}" alt=""><b>{{$item->name}}</b>{{$item->sku}} · Stok {{$item->stock}} · {{$item->active?'Yayında':'Kapalı'}}<a class="btn ml-auto" href="/panel/katalog/{{$item->id}}">Düzenle</a></article>@endforeach
{{$products->links()}}
<h2>Son stok hareketleri</h2>@foreach($moves as $m)<p>{{$m->created_at}} · Ürün #{{$m->product_id}} · {{$m->quantity}} · {{$m->reason}}</p>@endforeach</div>
@endsection
