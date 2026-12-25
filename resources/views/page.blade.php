@extends('layout')
@section('title',$page->seo_title?:$page->title)
@section('description',$page->meta?:Str::limit(Str::squish($page->body),155))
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
@if($page->topic)
@foreach(preg_split('/\R\s*\R/u',trim($page->body)) as $paragraph)
@if(!$loop->first && !$loop->last && mb_strlen($paragraph)<80)
<h2 class="mt-7 text-xl">{{$paragraph}}</h2>
@else
<p class="whitespace-pre-line my-4">{{$paragraph}}</p>
@endif
@endforeach
<a href="/katalog" class="btn">Ürünleri karşılaştır</a>
@else
<div class="whitespace-pre-line">{{$page->body}}</div>
@endif
</article></div>
@endsection
