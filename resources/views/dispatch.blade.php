@extends('layout')
@section('content')
<div class="wrap py-8"><h1>Sipariş yönetimi</h1>
@include('filters')
@foreach($orders as $o)<article>HE-{{$o->id}} · {{$o->status}} · {{$o->customer}} · {{$o->phone}} · {{$o->address}}
@foreach(json_decode($o->items) as $line)<p>{{$line->sku}} · {{$line->qty}} × {{$line->name}}</p>@endforeach
@include('shipment',['root'=>true])</article>@endforeach
{{$orders->links()}}</div>
@endsection
