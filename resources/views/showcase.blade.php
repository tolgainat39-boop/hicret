@extends('layout')
@section('store','1')
@section('title','Endüstriyel güç çözümleri')
@section('content')
@foreach($sections as $section)
@php($kind=$section->kind)
@if($kind==='hero' && $banners->count())
<section class="hero" x-data="{slide:0}">
@foreach($banners as $banner)
<div x-show="slide==={{$loop->index}}" @if(!$loop->first) x-cloak @endif class="hero-inner">
<div class="hero-copy"><p class="eyebrow">Enerji ve basınçlı hava</p>
<h1>{{$banner->heading}}</h1><p class="text-slate-200 my-6 max-w-lg">{{$banner->description}}</p>
<div class="flex gap-3 flex-wrap"><a class="btn" href="{{$banner->path}}">{{$banner->button}} →</a>
@if($banner->second)<a class="btn secondary" href="{{$banner->second_path}}">{{$banner->second}}</a>@endif</div>
@if($banners->count()>1)<div class="flex gap-3 mt-4"><button @click="slide=(slide+{{$banners->count()-1}})%{{$banners->count()}}" aria-label="Önceki">←</button><button @click="slide=(slide+1)%{{$banners->count()}}" aria-label="Sonraki">→</button></div>@endif</div>
<picture><source media="(max-width: 740px)" srcset="{{$banner->mobile?asset('storage/'.$banner->mobile):($banner->desktop?asset('storage/'.$banner->desktop):'/industrial-small.webp')}}"><img fetchpriority="{{$loop->first?'high':'auto'}}" width="1536" height="1024" src="{{$banner->desktop?asset('storage/'.$banner->desktop):'/industrial.webp'}}" alt="{{$banner->heading}}"></picture>
</div>@endforeach</section>
@elseif($kind==='categories')
<section class="wrap section"><h2>{{$section->title}}</h2><div class="grid md:grid-cols-3 gap-4">
@foreach($cats->whereNull('parent_id')->where('show_home',true) as $category)
<a class="category-card" href="/kategori/{{$category->slug}}"><span class="flex justify-between text-orange-700">0{{$loop->iteration}} <span>→</span></span>
@if($category->photo)<img src="/storage/{{$category->photo}}" alt="" class="h-32 object-contain" loading="lazy">@endif
<h3>{{$category->name}}</h3><p>{{$cats->where('parent_id',$category->id)->take(3)->pluck('name')->implode(' · ')}}</p></a>
@endforeach</div></section>
@elseif(isset($blocks[$kind])&&$blocks[$kind]->count())
<section class="wrap section"><h2>{{$section->title}}</h2><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
@foreach($blocks[$kind] as $p)<article><a href="/urun/{{$p->slug}}"><img class="aspect-square object-contain" src="/storage/{{$p->photo}}" alt="{{$p->alt?:$p->name}}" loading="lazy"><small>{{$p->brand}}</small><h3 class="my-4">{{$p->name}}</h3></a>@include('buy')</article>@endforeach</div></section>
@elseif($kind==='brands'&&$brands->count())
<section class="wrap section"><h2>{{$section->title}}</h2><div class="flex flex-wrap gap-5">@foreach($brands as $b)<a class="bg-white p-4 font-bold" href="/marka/{{$b->slug}}">@if($b->logo)<img loading="lazy" src="/storage/{{$b->logo}}" class="h-12" alt="">@endif{{$b->name}}</a>@endforeach</div></section>
@elseif($kind==='guide'&&$pages->whereNotNull('topic')->count())
<section class="wrap section"><h2><a href="/rehber">{{$section->title}}</a></h2><div class="grid md:grid-cols-3 gap-4">@foreach($pages->whereNotNull('topic')->sortByDesc('updated_at')->take(3) as $post)<article><small>{{$post->topic}}</small><h3 class="mt-3"><a href="/bilgi/{{$post->slug}}">{{$post->title}}</a></h3></article>@endforeach</div></section>
@elseif(isset($pages[$kind])||$section->content)
<section class="wrap section"><h2>{{$section->title}}</h2><p class="whitespace-pre-line">{{$section->content?:Str::limit(str_replace('## ', '',$pages[$kind]->body),350)}}</p>@if(isset($pages[$kind]))<a href="/bilgi/{{$kind}}" class="action-link">Devamını oku</a>@endif</section>
@endif
@endforeach
@endsection
