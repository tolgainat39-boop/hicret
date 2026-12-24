@extends('layout')
@section('title',$p->name)
@section('store','1')
@section('content')
<div class="wrap grid md:grid-cols-2 gap-8 py-12"><a href="/storage/{{$p->photo}}"><img src="/storage/{{$p->photo}}" alt="{{$p->name}}"></a><div>{{$p->brand}} / {{$p->sku}}<h1 class="my-6">{{$p->name}}</h1>@include('buy')<p class="mt-6 whitespace-pre-line">{{$p->description}}</p></div></div>
@endsection
