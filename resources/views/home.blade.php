@extends('layout')
@section('store','1')
@section('title',request()->is('/')?'Endüstriyel güç çözümleri':'Katalog')
@section('content')
<nav class="wrap flex flex-wrap gap-5 py-4 font-bold text-sm"><a href="/katalog">Tüm kategoriler</a>@foreach($categories->whereNull('parent_id') as $cat)<a href="/katalog?category={{$cat->slug}}">{{$cat->name}}</a>@endforeach</nav>
@if(request()->is('/'))
<section class="bg-gradient-to-r from-[#17212b] to-[#314252] text-white">
<div class="wrap grid md:grid-cols-2 items-center py-12 lg:py-20">
<div><div class="text-orange-400 tracking-widest text-xs font-bold mb-5">ENERJİ &nbsp; / &nbsp; BASINÇLI HAVA</div><h1>Endüstriyel Güç Çözümlerinde <span class="text-orange-400">Doğru Adres</span></h1>
<p class="my-6 text-slate-200 text-lg">İşletmenize uygun jeneratör, hava kompresörü ve endüstriyel ekipman çözümlerini keşfedin.</p>
<div class="flex gap-3 flex-wrap text-sm"><a class="btn" href="/katalog?category=jeneratorler">Jeneratörleri İncele →</a><a class="btn bg-white" href="/katalog?category=hava-kompresorleri">Kompresörleri İncele →</a></div></div>
<img src="/power.svg" width="640" height="410" alt="Kabinli jeneratör ve hava kompresörü çizimi"></div></section>
@endif
<div class="wrap py-6">
<h2>{{request()->is('/')?'Ürün grupları':($categories->firstWhere('slug',request('category'))->name??'Tüm ürünler')}}</h2>
<div class="flex gap-3 flex-wrap">@foreach($categories->where('parent_id',$categories->firstWhere('slug',request('category'))->id??null) as $cat)<a class="p-4 bg-white font-bold border-l-4 border-orange-500 grow" href="/katalog?category={{$cat->slug}}">{{$cat->name}} ↗</a>@endforeach</div>
@if(!request()->is('/'))
<form class="my-5"><input name="q" value="{{request('q')}}" placeholder="Ürün ara"><input type="hidden" name="category" value="{{request('category')}}"><select name="sort"><option>En yeni</option><option value="low" @selected(request('sort')==='low')>Artan fiyat</option><option value="high" @selected(request('sort')==='high')>Azalan fiyat</option></select><label><input type="checkbox" name="stock" value="1" @checked(request('stock'))> Stokta</label><button>Filtrele</button></form>
@endif
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
@forelse($products as $p)
<article><a href="/urun/{{$p->slug}}"><img loading="lazy" class="aspect-square object-contain" src="/storage/{{$p->photo}}" alt="{{$p->name}}"><small>{{$p->brand}}</small><h3 class="my-3">{{$p->name}}</h3></a>@include('buy')</article>
@empty
@if(!request()->is('/'))<p>Bu seçimde ürün bulunamadı. <a class="underline" href="/katalog">Tüm ürünler</a></p>@endif
@endforelse</div>{{$products->links()}}</div>
@endsection
