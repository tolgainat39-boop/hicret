@extends('layout')

@section('title','Jeneratör ve Kompresör Satın Alma Rehberleri')
@section('description','Güç, hava debisi ve çalışma koşullarına göre endüstriyel ekipman seçimi için teknik rehberleri inceleyin.')
@section('store','1')
@section('content')
<div class="wrap py-10"><h1>Satın alma rehberleri</h1><nav class="flex flex-wrap gap-4 py-5"><a href="/rehber">Tümü</a>@foreach($topics as $topic)<a href="/rehber?konu={{urlencode($topic)}}">{{$topic}}</a>@endforeach</nav>
<div class="grid md:grid-cols-2 gap-4">
@forelse($posts as $post)<article><small>{{$post->topic}}</small><h2><a href="/bilgi/{{$post->slug}}">{{$post->title}}</a></h2><p>{{Str::limit(str_replace('## ', '',$post->body),160)}}</p></article>
@empty<p>Bu konuda henüz yayımlanmış bir rehber bulunmuyor.</p>@endforelse</div>
{{$posts->links()}}</div>
@endsection
