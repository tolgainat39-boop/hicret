@extends('layout',['company'=>$settings])
@section('content')
@php
$root=auth()->user()->role==='Süper Yönetici';
$tabs=array_filter(['siparis'=>$orders?'Siparişler':null,'firma'=>$root?'Firma bilgileri':null,'banka'=>$logs?'Banka ve Çınar':null,'gecmis'=>$logs?'İşlem geçmişi':null]);
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
<div class="wrap py-8">
<div class="line flex-wrap"><h1>Genel bakış</h1>@can("inventory")<a class="btn" href="/panel/katalog?bolum=yeni">+ Yeni ürün ekle</a>@endcan</div>
<div class="kpis">
@foreach([['chart','Bugünkü onaylı satış',number_format($income/100,2,',','.').' ₺',$root?'/panel/rapor':null],['box','Ödeme bekleyen',$open,$orders?'/panel?status=Ödeme+Bekleniyor&delivery=Beklemede':null],['file','İncelenecek dekont',$payments,$orders?'/panel?incele=1':null],['list','Kritik stok',$critical,auth()->user()->can('inventory')?'/panel/katalog?low=1':null]] as [$icon,$label,$amount,$url])
<a @if($url) href="{{$url}}" @endif><span>@include('symbol') {{$label}}</span><b>{{$amount}}</b></a>
@endforeach</div>
@include('tabs')
@if($active==='siparis' && $orders)
@include('manage')
@endif
@if($root && $active==='firma')
<article id="finance"><h2>Firma ve Çınar bağlantısı</h2>
<p class="my-3">Son bot bağlantısı · {{$settings->last_ping??'Henüz bağlantı kurulmadı'}} · {{$settings->chat?'Grup tanımlı':'Grup kapalı'}}</p>
<form method="post">@csrf
@foreach(['title'=>'Site adı','company'=>'Unvan','address'=>'Adres','tax'=>'Vergi dairesi ve no','mersis'=>'MERSİS','phone'=>'Telefon','email'=>'E-posta','whatsapp'=>'Destek WhatsApp','chat'=>'Finans grubu kimliği'] as $k=>$label)
<label class="grid grow">{{$label}}<input name="{{$k}}" value="{{$settings->$k}}"></label>
@endforeach
@include('confirm',['op'=>'settings','label'=>'Kaydet'])</form></article>
@endif
@if($root && $active==='banka')
<p class="helper">WhatsApp grubunu <a href="/panel?bolum=firma">Firma bilgileri</a> bölümünden ayarlayın. Hesap değişiklikleri Çınar üzerinden onaylanır.</p>
<article><h2>Finans yetkilileri</h2>
@foreach($users as $u)
<form method="post">@csrf {{$u->email}}<input name="id" type="hidden" value="{{$u->id}}"><input name="phone" placeholder="90 ile başlayan numara" value="{{$u->phone}}">@include('confirm',['op'=>'user','label'=>'Numarayı kaydet'])</form>
@endforeach</article>
<article><h2>Şirket hesabı ekle</h2><form method="post">@csrf
<input name="bank" placeholder="Banka" required><input name="holder" placeholder="Hesap sahibi" required><input name="iban" placeholder="TR IBAN" required>
<label><input name="verified" type="checkbox" required> Şirkete ait olduğunu doğruladım ve WhatsApp geçişine izin veriyorum.</label>
@include('confirm',['op'=>'bank','label'=>'Hesabı ekle'])</form></article>
@endif
@if($logs && $active==='banka')
<h2>Banka hesapları</h2>
@forelse($banks as $b)
<article class="break-words">{{$b->bank}} · {{$b->holder}} · {{$b->iban}} · {{$settings->bank_id===$b->id?'Aktif':($b->approved?'WhatsApp onayı bekliyor':'Kapalı')}}
@if($root && $b->approved)<form method="post">@csrf<input type="hidden" name="id" value="{{$b->id}}">@include('confirm',['op'=>'revoke','label'=>'İzni kaldır'])</form>@endif</article>
@empty Henüz hesap eklenmedi. @endforelse
@endif
@if($logs && $active==='gecmis')
<h2>İşlem geçmişi</h2>
@foreach($logs as $log)<p>{{$log->created_at}} · Yönetici #{{$log->actor}} · {{$log->event}}</p>@endforeach
{{$logs->appends(['bolum'=>'gecmis'])->links()}}
@endif</div>
@endsection
