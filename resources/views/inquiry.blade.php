@extends('layout')
@section('content')
<div class="wrap py-10"><h1>{{$item->kind}} #{{$item->id}}</h1>
<p>Talebinizi takip etmek için bu kişisel bağlantıyı saklayın.</p>
<article><h2>{{$item->state}}</h2><p>{{$item->message}}</p>
@if($item->unit)
@include('offer')
<a class="action-link" href="?pdf=1">Teklif PDF dosyasını indir</a>
@if($item->state==='Teklif Hazır' && $item->expires>=today()->toDateString())
<form class="my-6" method="post">@csrf<button name="decision" value="accept">Teklifi kabul et ve sepete geç</button><button name="decision" value="reject">Reddet</button></form>
@endif
@else<p>{{$item->answer}}</p>@endif
</article></div>
@endsection
