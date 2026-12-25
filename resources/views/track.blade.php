@extends('layout')
@section('title','Sipariş takibi')
@section('content')
<div class="wrap tracking-page">
<div class="crumb"><a href="/">Ana sayfa</a> / Sipariş takibi</div>
<div class="line flex-wrap"><h1>Sipariş #{{$o->id}}</h1><span>{{date('d.m.Y · H:i',strtotime($o->created_at))}}</span></div>
<div class="overview">
<div>Ödeme<strong>{{$o->status}}</strong></div>
<div>Teslimat<strong>{{$o->delivery}}</strong></div>
<div>Toplam tutar<strong>{{number_format($o->total/100,2,',','.')}} ₺</strong></div>
</div>
@if($o->reason)<p class="notice">{{$o->reason}}</p>@endif
<div class="tracking-cols"><section>
@if($o->delivery==='Beklemede' && in_array($o->status,['Ödeme Bekleniyor','Ödeme Reddedildi']))
@if($bank)
<article class="payment"><h2>Havale / EFT</h2>
<p>Ödeme yaparken açıklama alanına <b>HE-{{$o->id}}</b> yazın. Ardından dekontunuzu aşağıdan yükleyin.</p>
@foreach(['Banka'=>$bank->bank,'Hesap sahibi'=>$bank->holder,'IBAN'=>$bank->iban,'Tutar (₺)'=>number_format($o->total/100,2,',',''),'Açıklama'=>'HE-'.$o->id] as $label=>$value)
<div class="flex flex-wrap items-center gap-4 break-all" x-data="copyField"><b>{{$label}}</b><span x-ref="value">{{$value}}</span><button class="ml-auto" @click="copy" x-text="text"></button></div>
@endforeach
</article>
@else <p>Bu hesaba ödeme yapmayın. Firma ile iletişime geçin.</p> @endif
@include('upload')
@endif
<article><h2>Sipariş özeti</h2>
@foreach(json_decode($o->items) as $i)
<div class="line item"><span>{{$i->qty}} × {{$i->name}} @if(!empty($i->variant)) · {{$i->variant}} @endif</span>
@isset($i->price)<b>{{number_format($i->price*$i->qty/100,2,',','.')}} ₺</b>@endisset</div>
@endforeach
@if($o->discount)<div class="line item">İndirim <b>−{{number_format($o->discount/100,2,',','.')}} ₺</b></div>@endif
<div class="line item">Teslimat ücreti <b>{{number_format($o->fee/100,2,',','.')}} ₺</b></div>
@foreach(json_decode($o->details??'{}')->terms??[] as $term)
<details class="my-4"><summary class="cursor-pointer font-bold">{{$term->title}} · Sipariş tarihindeki metin</summary>
<p class="whitespace-pre-line leading-7">{{$term->body}}</p></details>
@endforeach
<h3>Teslimat bilgileri</h3>
@include('shipment',['root'=>false])
<div class="flex gap-4 mt-4 flex-wrap">
@if($o->invoice_file)<a href="?invoice=1" class="btn">Fatura indir</a>@endif
@if($o->receipt)<a class="action-link" href="?download=1">Dekontumu indir</a>@endif
@if($o->delivery==='Teslim Edildi')<form method="post" action="{{url()->current()}}/iade">@csrf<input required name="note" placeholder="İade veya cayma beyanınız"><button>İade talebi oluştur</button></form>@endif
</div></article></section>
<aside><article><h2>Sipariş geçmişi</h2>
<ol class="history">@foreach($events->reverse() as $event)<li><b>{{$event->state}}</b><small>{{date('d.m.Y · H:i',strtotime($event->created_at))}}</small></li>@endforeach</ol>
</article><p class="helper">Bu özel bağlantıyı saklayın ve başkalarıyla paylaşmayın.</p></aside>
</div></div>
@endsection
