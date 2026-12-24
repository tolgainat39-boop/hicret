@extends('layout')
@section('title',$page->title)
@section('store','1')
@section('content')
<div class="wrap py-10"><h1>{{$page->title}}</h1><article class="whitespace-pre-line leading-8">{{$page->body}}</article></div>
@endsection
