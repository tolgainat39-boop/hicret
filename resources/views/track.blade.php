@extends('layout')
@section('content')
<div class="wrap py-8"><h1>Sipariş #{{$o->id}}</h1><h2>{{$o->status}}</h2>
<p>{{$o->reason}}</p>
@foreach(json_decode($o->items) as $i)<p>{{$i->qty}} × {{$i->name}}</p>@endforeach
<p>Takip için bu özel bağlantıyı saklayın ve paylaşmayın.</p>
@include('shipment',['root'=>false])
<p>Tutar {{number_format($o->total/100,2,',','.')}} ₺ · {{$o->created_at}}</p>
@foreach($events as $event)<p>{{$event->created_at}} · {{$event->state}}</p>@endforeach
@if($o->invoice_file)<a href="?invoice=1" class="btn">Fatura indir</a>@endif
@if($o->receipt)<a class="underline" href="?download=1">Dekontumu indir</a>@endif
@if($o->delivery==='Teslim Edildi')<form method="post" action="{{url()->current()}}/iade">@csrf<input required name="note" placeholder="İade nedeni"><button>İade talebi oluştur</button></form>@endif
@if($o->delivery==='Beklemede' && in_array($o->status,['Ödeme Bekleniyor','Ödeme Reddedildi']))
@if($bank)
<h2>Havale / EFT</h2>
@foreach(['Banka'=>$bank->bank,'Hesap sahibi'=>$bank->holder,'IBAN'=>$bank->iban,'Tutar (₺)'=>number_format($o->total/100,2,',',''),'Açıklama'=>'HE-'.$o->id] as $label=>$value)
<article class="flex flex-wrap items-center gap-4 break-all" x-data="{text:'Kopyala'}"><b>{{$label}}</b><span x-ref="value">{{$value}}</span><button class="ml-auto" @click="navigator.clipboard.writeText($refs.value.textContent).then(()=>{text='Kopyalandı';setTimeout(()=>text='Kopyala',1500)})" x-text="text"></button></article>
@endforeach
@else <p>Bu hesaba ödeme yapmayın. Firma ile iletişime geçin.</p> @endif
<form method="post" enctype="multipart/form-data">@csrf<input type="file" name="receipt" required accept=".pdf,.png,.jpg,.jpeg,.webp"><button>Dekont yükle</button></form>
@endif</div>
@endsection
