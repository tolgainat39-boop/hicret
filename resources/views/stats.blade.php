@extends('layout')
@section('content')
<div class="wrap py-10"><a href="/panel">← Yönetim</a><h1>Satış raporları</h1>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">@foreach($summary as $title=>$row)<article>{{$title}}<h2>{{number_format($row['sales']/100,2,',','.')}} ₺</h2>{{$row['orders']}} sipariş</article>@endforeach</div>
<p>Sipariş tarihine göre onaylanan satış toplamı. İade edilen tutarlar hariçtir.</p>
@include('charts')
<article x-data="{visits:@js($visits)}" x-init="setInterval(async()=>{if(!document.hidden){const r=await fetch('/panel/rapor',{headers:{Accept:'application/json'}});if(r.ok) visits=await r.json()}},30000)">
<h2>Bugün {{$daily}} oturum · Son 5 dakika (en fazla 100)</h2>
<template x-for="visit in visits"><p x-text="[visit.seen,visit.page,visit.device,visit.browser,visit.source].join(' · ')"></p></template></article>
<h2>Terk edilmiş sepetler</h2>
@forelse($baskets as $cart)<article>{{$cart->updated_at}} · {{$cart->name??'Misafir'}} · {{$cart->email}}
@foreach(json_decode($cart->items,true) as $id=>$qty)<p>Ürün #{{$id}} · {{$qty}} adet</p>@endforeach
@if($cart->marketing_consent&&$cart->email_verified_at&&!$cart->reminded)<form action="/panel/hatirlat/{{$cart->reference}}" method="post">@csrf<button>Sepeti hatırlat</button></form>@endif
</article>@empty<p>Bir saattir işlem yapılmayan sepet yok.</p>@endforelse
{{$baskets->links()}}
<h2>Ödeme bekleyenler</h2>
@foreach($waiting as $o)<article>HE-{{$o->id}} · {{$o->customer}} · {{$o->email}} · {{number_format($o->total/100,2,',','.')}} ₺ · {{$o->created_at}}</article>@endforeach
{{$waiting->links()}}</div>
@endsection
