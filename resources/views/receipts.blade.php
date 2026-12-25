@extends('layout')
@section('content')
<div class="wrap py-8">
<a href="/panel?number={{$o->id}}">← Siparişe dön</a>
<h1>HE-{{$o->id}} · Dekont geçmişi</h1>
<article>Güncel dekont · {{$o->status}} <a class="underline" href="?preview=1" target="_blank" rel="noopener">Görüntüle</a> · <a href="?download=1">İndir</a></article>
@forelse($history as $entry)
<article><h2>Reddedildi · {{$entry->rejected_at}}</h2><p>{{$entry->reason}}</p>
<a href="?previous={{$entry->id}}&amp;preview=1" target="_blank" rel="noopener" class="underline">Görüntüle</a> · <a href="?previous={{$entry->id}}">İndir</a></article>
@empty<p>Önceki dekont bulunmuyor.</p>@endforelse
{{$history->links()}}</div>
@endsection
