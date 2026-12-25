@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel">← Yönetim</a><h1>Katalog yönetimi</h1><a class="btn my-3" href="/panel/aktar">Toplu ürün işlemleri</a>
@php
$tabs=$product?['yeni'=>'Ürünü düzenle','liste'=>'Ürünler','stok'=>'Stok geçmişi']:['liste'=>'Ürünler','yeni'=>'+ Yeni ürün','tanim'=>'Kategori ve marka','stok'=>'Stok geçmişi'];
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
@include('tabs')
@if($active==='liste')
<form action="/panel/katalog"><input name="q" placeholder="Ürün ara" value="{{request('q')}}"><label><input type="checkbox" name="low" value="1" @checked(request('low'))> Kritik stok</label><button>Filtrele</button></form>
@foreach($products as $item)<article class="flex flex-wrap items-center gap-5"><img width="60" src="{{$item->photo?asset('storage/'.$item->photo):'/mark.svg'}}"  alt=""><b>{{$item->name}}</b>{{$item->sku}} · Stok {{$item->stock}} · {{$item->active?'Yayında':'Kapalı'}}<a class="btn ml-auto" href="/panel/katalog/{{$item->id}}">Düzenle</a></article>@endforeach
{{$products->appends(['bolum'=>$active])->links()}}

@endif
@if($active==='yeni')
<article><details open><summary class="font-bold cursor-pointer">{{$product?'Ürünü düzenle':'Yeni ürün ekle'}}</summary>
<form action="/panel/urun{{$product?'/'.$product->id:''}}" class="grid md:grid-cols-2 lg:grid-cols-3 py-5" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="previous" value="{{$product?->stock}}">
@foreach(['name'=>'Ürün adı','kg'=>'Ağırlık (kg)','dimensions'=>'Boyutlar','origin'=>'Menşei','video'=>'Video (HTTPS)','surcharge'=>'Adet başına ek nakliye (₺)','model'=>'Model','sku'=>'SKU','barcode'=>'Barkod','family'=>'Varyasyon grup kodu','variant'=>'Varyasyon adı','price'=>'KDV dahil fiyat (₺)','vat'=>'KDV (%)','sale'=>'Kampanyalı fiyat (₺)','starts'=>'Kampanya başı','ends'=>'Kampanya sonu','stock'=>'Stok','threshold'=>'Kritik stok','minimum'=>'En az sipariş','maximum'=>'En çok sipariş','seo_title'=>'SEO başlığı','meta'=>'Meta açıklama','alt'=>'Görsel açıklaması','lead_time'=>'Teslimat süresi'] as $key=>$label)
@php($value=$product?->$key??(['threshold'=>0,'minimum'=>1,'maximum'=>10000][$key]??null))
<label class="grid min-w-0">{{$label}}<input name="{{$key}}" type="{{in_array($key,['starts','ends'])?'date':'text'}}" value="{{old($key,$value&&in_array($key,['sale','price','surcharge'])?$value/100:$value)}}" @required(in_array($key,['name','sku','price','vat','stock','minimum','maximum','threshold']))></label>
@endforeach
<div x-data="quickBrand" class="grid gap-2 min-w-0">
<label class="grid">Marka<select x-ref="brands" name="brand" required><option value="">Marka seçin</option>@foreach($brands as $brand)<option @selected(old('brand',$product?->brand)===$brand->name)>{{$brand->name}}</option>@endforeach</select></label>
<button type="button" x-show="!open" @click="open=true; $nextTick(()=>$refs.name.focus())">+ Yeni marka ekle</button>
<div x-show="open" x-cloak class="grid gap-2" @keydown.escape.prevent="open=false">
<label>Marka adı<input x-ref="name" maxlength="120" x-model="name" :disabled="busy" @keydown.enter.prevent="save()" placeholder="Yeni markanın adı"></label>
<div><button type="button" :disabled="busy" @click="save()" x-text="busy?'Kaydediliyor…':'Kaydet ve seç'"></button>
<button type="button" :disabled="busy" @click="open=false;message=''">İptal</button></div></div>
<small role="status" x-text="message"></small></div>
<label class="grid">Kategori<select name="category_id" onchange="const t=this.form.elements.specs;if(!t.value)t.value=(this.selectedOptions[0].dataset.fields||'').split(/\r?\n/).filter(Boolean).map(k=>k+'=').join('\n')"  required>@foreach($categories as $cat)<option data-fields="{{$cat->fields}}" value="{{$cat->id}}" @selected(old('category_id',$product?->category_id)==$cat->id)>{{$cat->name}}</option>@endforeach</select></label>
@foreach(['description'=>'Açıklama','specs'=>'Teknik bilgiler (her satırda Özellik=Değer)','warranty'=>'Garanti','service'=>'Servis'] as $key=>$title)
<label class="grid">{{$title}}<textarea rows="5" name="{{$key}}" @required($key==='description')>{{old($key,$key==='specs'?$specs:$product?->$key)}}</textarea></label>
@endforeach
<label class="grid">Aksesuar SKU’ları (virgülle)<input name="accessories" value="{{$accessoryCodes}}"></label><label class="grid min-w-0">Kapak<input type="file" name="photo" @required(!$product)></label>
<label class="grid min-w-0">Galeriye ekle<input type="file" multiple name="gallery[]"></label>
@if(auth()->user()->role==='Süper Yönetici')<label class="grid">Maliyet (₺)<input name="cost" value="{{$product?->cost!==null?$product->cost/100:''}}"></label>@endif
<label class="grid min-w-0">Teknik katalog<input type="file" name="catalog_pdf" accept="application/pdf"></label>
<label class="grid min-w-0">Kılavuz (PDF)<input type="file" name="manual" accept="application/pdf"></label>
@foreach(['freight_quote'=>'Nakliye teklifi zorunlu','active'=>'Yayında','featured'=>'Öne çıkar','purchasable'=>'Satın alınabilir','quotable'=>'Teklif alınabilir'] as $k=>$title)
<label><input type="checkbox" name="{{$k}}" value="1" @checked($product?$product->$k:in_array($k,['active','purchasable']))> {{$title}}</label>@endforeach
<button>Kaydet</button></form></details></article>

@endif
@if($active==='tanim')
@include('taxonomy')

@endif
@if($active==='stok')
<h2>Son stok hareketleri</h2>@foreach($moves as $m)<p>{{$m->created_at}} · Ürün #{{$m->product_id}} · {{$m->quantity}} · {{$m->reason}}</p>@endforeach
@endif
</div>
@endsection
