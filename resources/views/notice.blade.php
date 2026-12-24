<div style="font:16px Arial;color:#17212b;max-width:580px;margin:auto;border-top:6px solid #f97316">
<h2>{{$s->title}}</h2><p style="white-space:pre-line">{{$body}}</p>
@if($url)<a href="{{$url}}">Siparişimi görüntüle</a><p>Bu bağlantı kişiye özeldir. Paylaşmayın.</p>@endif
<p>{{$s->company}} · {{$s->address}}</p></div>
