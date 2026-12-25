@extends('layout')
@section('content')
<div class="wrap py-10"><h1>Talepler ve yorumlar</h1>
@php
$tabs=['talep'=>'Talepler','yorum'=>'Yorumlar'];
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
@include('tabs')
@if($active==='talep')
@forelse($requests as $i)
<article><b>#{{$i->id}} · {{$i->kind}} · {{$i->state}}</b><p>{{$i->company}} · {{$i->name}} · {{$i->email}} · {{$i->phone}} · {{$i->city}}</p>
<p>{{$i->product}} {{$i->qty}} · {{$i->message}}</p>
@if($i->state==='Yeni')
@if($i->kind!=='Teklif'||auth()->user()->can('quotes'))
<form class="mt-5" method="post" action="/panel/talepler/{{$i->id}}">@csrf
@if($i->kind==='Teklif')
@foreach(['unit'=>'Birim fiyat','discount'=>'Toplam indirim','fee'=>'Nakliye'] as $key=>$label)<label class="grid">{{$label}} (₺)<input type="number" step="0.01" min="0" name="{{$key}}" required></label>@endforeach
<div class="w-full" x-data="{items:[],counter:0}">
<template x-for="(row,n) in items" :key="row">
<div class="flex flex-wrap gap-3 items-end py-2">
<label class="grid">Ek ürün SKU<input required :name="'lines['+n+'][sku]'" maxlength="60"></label>
<label class="grid">Adet<input required type="number" min="1" max="10000" :name="'lines['+n+'][qty]'"></label>
<label class="grid">KDV dahil birim fiyat (₺)<input required type="number" step=".01" min=".01" :name="'lines['+n+'][unit]'"></label>
<button type="button" @click="items.splice(n,1)">Kaldır</button>
</div>
</template>
<button type="button" class="bg-slate-200" x-show="items.length<49" @click="items.push(++counter)">+ Teklife ürün ekle</button>
</div>
<label>Geçerlilik sonu <input type="date" name="expires" required></label>@endif
<textarea name="answer" placeholder="Yanıt" required></textarea><button>Yanıtı yayımla</button></form>@endif
@else
<p>{{$i->answer}}</p>
<form method="post" action="/panel/gonder/{{$i->id}}">@csrf<button>Bağlantıyı e-posta ile gönder</button></form>
@endif</article>
@empty<p>Bekleyen talep yok.</p>@endforelse
{{$requests->appends(['bolum'=>$active])->links()}}

@endif
@if($active==='yorum')
<h2>Yorum denetimi</h2>
@foreach($reviews as $review)<article>{{$review->product}} · {{$review->rating}}/5 · {{$review->state}}<p>{{$review->body}}</p><form method="post" action="/panel/yorum/{{$review->id}}">@csrf
<input name="revision" type="hidden" value="{{$review->revision}}">
@if($review->photo)<img class="max-w-full max-h-64" src="/yorum/{{$review->id}}/fotograf" alt="Denetlenecek yorum fotoğrafı">@endif
<select name="state">@foreach(['Yayında','Reddedildi','Gizli','Spam'] as $state)<option @selected($state===$review->state)>{{$state}}</option>@endforeach</select><textarea name="answer" placeholder="Mağaza yanıtı">{{$review->answer}}</textarea><button>Kaydet</button></form></article>@endforeach
{{$reviews->appends(['bolum'=>$active])->links()}}
@endif
</div>
@endsection
