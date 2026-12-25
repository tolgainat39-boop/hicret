@extends('layout')
@section('title',$page->seo_title?:$page->title)
@section('description',$page->meta?:Str::limit(Str::squish(str_replace('## ', '',$page->body)),155))
@section('meta')
@if($page->noindex)<meta name="robots" content="noindex,follow">@endif
@if($page->topic)
@include('breadcrumbs',['trail'=>['Satın alma rehberleri'=>url('/rehber'),$page->title=>url()->current()]])
@endif
@endsection
@section('store','1')
@section('content')
<div class="wrap py-10">
@if($page->topic)<a class="underline" href="/rehber">Satın alma rehberleri</a> / {{$page->topic}}@endif
<h1>{{$page->title}}</h1>
<article class="max-w-3xl leading-8">
@foreach(preg_split('/\R\s*\R/u',trim($page->body)) as $paragraph)
@if(str_starts_with($paragraph,'## ') || ($page->topic && !$loop->first && !$loop->last && mb_strlen($paragraph)<80))
<h2 class="mt-7 text-xl">{{Str::after($paragraph,'## ')}}</h2>
@else
<p class="whitespace-pre-line my-4">{{$paragraph}}</p>
@endif
@endforeach
@if($page->topic)
<a href="/katalog" class="btn">Ürünleri karşılaştır</a>
@else
<div class="border-t mt-8 pt-5"><h2>Firma ve iletişim bilgileri</h2>
<p class="whitespace-pre-line">{{App\Services\SiteContent::seller($seller)}}</p>
<div class="flex flex-wrap gap-4 mt-5"><a class="action-link" href="/iletisim">İletişim ve destek</a><a class="action-link" href="/takip">Sipariş takibi</a>
@if(in_array($page->slug,['hakkimizda','sss']))<a class="action-link" href="/rehber">Satın alma rehberleri</a>@endif</div></div>
@endif
</article></div>
@endsection
