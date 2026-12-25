@extends('layout')
@section('title',$page->seo_title?:$page->title)
@section('meta')
<meta name="description" content="{{$page->meta?:Str::limit($page->body,155)}}">
@if($page->noindex)<meta name="robots" content="noindex,follow">@endif
@endsection
@section('store','1')
@section('content')
<div class="wrap py-10"><h1>{{$page->title}}</h1><article class="whitespace-pre-line leading-8">{{$page->body}}</article></div>
@endsection
