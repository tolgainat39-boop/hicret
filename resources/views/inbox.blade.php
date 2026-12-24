@extends('layout')
@section('content')
<div class="wrap py-10"><h1>Talepler ve yorumlar</h1>
@forelse($requests as $i)
<article><b>#{{$i->id}} · {{$i->kind}} · {{$i->state}}</b><p>{{$i->company}} · {{$i->name}} · {{$i->email}} · {{$i->phone}} · {{$i->city}}</p>
<p>{{$i->product}} {{$i->qty}} · {{$i->message}}</p>
@if($i->state==='Yeni')
@if($i->kind!=='Teklif'||auth()->user()->role!=='Müşteri Destek Yetkilisi')
<form class="mt-5" method="post" action="/panel/talepler/{{$i->id}}">@csrf
@if($i->kind==='Teklif')
@foreach(['unit'=>'Birim fiyat','discount'=>'Toplam indirim','fee'=>'Nakliye'] as $key=>$label)<label class="grid">{{$label}} (₺)<input type="number" step="0.01" min="0" name="{{$key}}" required></label>@endforeach
<label>Geçerlilik sonu <input type="date" name="expires" required></label>@endif
<textarea name="answer" placeholder="Yanıt" required></textarea><button>Yanıtı yayımla</button></form>@endif
@else
<p>{{$i->answer}}</p>
<form method="post" action="/panel/gonder/{{$i->id}}">@csrf<button>Bağlantıyı e-posta ile gönder</button></form>
@endif</article>
@empty<p>Bekleyen talep yok.</p>@endforelse
{{$requests->links()}}
<h2>Yorum denetimi</h2>
@foreach($reviews as $review)<article>{{$review->product}} · {{$review->rating}}/5 · {{$review->state}}<p>{{$review->body}}</p><form method="post" action="/panel/yorum/{{$review->id}}">@csrf
<select name="state">@foreach(['Yayında','Reddedildi','Gizli','Spam'] as $state)<option @selected($state===$review->state)>{{$state}}</option>@endforeach</select><textarea name="answer" placeholder="Mağaza yanıtı">{{$review->answer}}</textarea><button>Kaydet</button></form></article>@endforeach
{{$reviews->links()}}</div>
@endsection
