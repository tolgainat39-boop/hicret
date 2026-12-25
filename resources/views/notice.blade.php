<div style="font:16px Arial;color:#17212b;max-width:580px;margin:auto;border-top:6px solid #f97316">
<h2>{{$s->title}}</h2><p style="white-space:pre-line">{{$body}}</p>
@if($url)<a href="{{$url}}">Siparişimi görüntüle</a><p>Bu bağlantı kişiye özeldir. Paylaşmayın.</p>@endif
@if(isset($e,$o) && $e->state==='Ödeme Bekleniyor')
@php($snapshot=json_decode($o->details??'{}'))
@if(!empty($snapshot->terms))
<h3>Sipariş özeti · HE-{{$o->id}}</h3>
<p>{{$o->customer}} · {{$o->created_at}}<br>{{$snapshot->method??''}} · {{$o->address}} {{$snapshot->district??''}} {{$snapshot->city??''}}</p>
@foreach(json_decode($o->items) as $line)
<p>{{$line->qty}} × {{$line->name}} {{$line->model??''}} {{$line->variant??''}} · Birim fiyat {{number_format($line->price/100,2,',','.')}} ₺</p>
@endforeach
<p>Teslimat {{number_format($o->fee/100,2,',','.')}} ₺ · İndirim {{number_format($o->discount/100,2,',','.')}} ₺ · KDV dahil toplam {{number_format($o->total/100,2,',','.')}} ₺</p>
@foreach($snapshot->terms as $term)<h3>{{$term->title}}</h3><p style="white-space:pre-line">{{$term->body}}</p>@endforeach
@endif
@endif
<p>{{$s->company}} · {{$s->address}}</p></div>
