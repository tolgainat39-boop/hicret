<div style="font:16px Arial;color:#17212b;max-width:580px;margin:auto;border-top:6px solid #f97316">
<h2>{{$s->title}}</h2><p>Merhaba {{$o->customer}},</p><p>HE-{{$o->id}} numaralı siparişinizin yeni durumu <strong>{{$e->state}}</strong>.</p>
@if($url)<a href="{{$url}}">Siparişimi görüntüle</a><p>Bu bağlantı kişiye özeldir. Paylaşmayın.</p>@endif
<p>{{$s->company}} · {{$s->address}}</p></div>
