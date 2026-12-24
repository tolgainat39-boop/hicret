@extends('layout',['company'=>$settings])
@section('content')
<div class="wrap py-8"><h1>Yönetim</h1>
@php($root=auth()->user()->role==='Süper Yönetici')
@include('manage')
@if($root)
<article><h2>Firma ve Çınar bağlantısı</h2>
<form method="post">@csrf
@foreach(['title'=>'Site adı','company'=>'Unvan','address'=>'Adres','tax'=>'Vergi dairesi ve no','mersis'=>'MERSİS','phone'=>'Telefon','email'=>'E-posta','whatsapp'=>'Destek WhatsApp','chat'=>'Finans grubu kimliği'] as $k=>$label)
<label class="grid grow">{{$label}}<input name="{{$k}}" value="{{$settings->$k}}"></label>
@endforeach
@include('confirm',['op'=>'settings','label'=>'Kaydet'])</form></article>
<article><h2>Finans yetkilileri</h2>
@foreach($users as $u)
<form method="post">@csrf {{$u->email}}<input name="id" type="hidden" value="{{$u->id}}"><input name="phone" placeholder="90 ile başlayan numara" value="{{$u->phone}}">@include('confirm',['op'=>'user','label'=>'Numarayı kaydet'])</form>
@endforeach</article>
<article><h2>Şirket hesabı ekle</h2><form method="post">@csrf
<input name="bank" placeholder="Banka" required><input name="holder" placeholder="Hesap sahibi" required><input name="iban" placeholder="TR IBAN" required>
<label><input name="verified" type="checkbox" required> Şirkete ait olduğunu doğruladım ve WhatsApp geçişine izin veriyorum.</label>
@include('confirm',['op'=>'bank','label'=>'Hesabı ekle'])</form></article>
@endif
<h2>Banka hesapları</h2>
@forelse($banks as $b)
<article class="break-words">{{$b->bank}} · {{$b->holder}} · {{$b->iban}} · {{$settings->bank_id===$b->id?'Aktif':($b->approved?'WhatsApp onayı bekliyor':'Kapalı')}}
@if($root && $b->approved)<form method="post">@csrf<input type="hidden" name="id" value="{{$b->id}}">@include('confirm',['op'=>'revoke','label'=>'İzni kaldır'])</form>@endif</article>
@empty Henüz hesap eklenmedi. @endforelse
<h2>İşlem geçmişi</h2>
@foreach($logs as $log)<p>{{$log->created_at}} · Yönetici #{{$log->actor}} · {{$log->event}}</p>@endforeach
{{$logs->links()}}</div>
@endsection
