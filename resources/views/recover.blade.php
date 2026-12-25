@extends('layout')
@section('access','1')
@php($reset=request('islem')==='parola')
@section('title',$reset?'Parola sıfırlama':'Sipariş takibi')
@section('content')
<span class="stamp">@include('symbol',['icon'=>$reset?'lock':'box'])</span>
<h1>{{$reset?'Parolamı unuttum':'Sipariş takibi'}}</h1>
<p>{{$reset?'Hesabınıza kayıtlı e-posta adresine parola sıfırlama bağlantısı göndereceğiz.':'Sipariş durumunu görüntülemek ve dekont yüklemek için e-postanıza özel bir bağlantı isteyin.'}}</p>
<form method="post" class="stack">@csrf
@unless($reset)<label>Sipariş numarası<div class="prefixed"><span>HE-</span><input required name="order" type="text" inputmode="numeric" pattern="[0-9]+" value="{{old('order')}}" placeholder="Sipariş no" oninput="this.value=this.value.replace(/^HE-/i,'')"></div></label>@endunless
<label>E-posta adresi<input required name="email" type="email" autocomplete="email" value="{{old('email')}}" placeholder="ad@firma.com"></label>
<button>{{$reset?'Sıfırlama bağlantısı gönder':'Takip bağlantısı gönder'}} @include('symbol',['icon'=>'arrow'])</button>
</form>
<a class="cross-link" href="/giris">← Giriş ekranına dön</a>
@endsection
