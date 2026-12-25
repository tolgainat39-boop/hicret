@php
$groups=[
'Mağaza'=>[
['panel','Genel bakış','grid','all'],
['panel/manuel','Manuel sipariş','plus','shipping'],
['panel/talepler','Talepler ve yorumlar','chat','tickets'],
['panel/rapor','Satış ve ziyaretler','chart','root']],
'Ürün ve içerik'=>[
['panel/katalog','Ürün ve stok','box','inventory'],
['panel/aktar','Toplu işlemler','list','inventory'],
['panel/isletme','Mağaza işlemleri','store','coupons'],
['panel/vitrin','Vitrin tasarımı','grid','root'],
['panel/pazarlama','Kampanyalar','mail','root']],
'Yönetim'=>[
['panel?bolum=banka','Banka ve Çınar','bank','root'],
['panel/bildirim','Bildirim ve e-posta','mail','root'],
['panel/roller','Roller ve yetkiler','user','root'],
['panel/sistem','Sistem ve yedekler','filter','root'],
['hesabim','Hesap güvenliği','lock','all']]];
@endphp
<aside class="sidebar" x-show="menu" x-cloak id="side-menu">
<a href="/panel" class="side-logo"><img src="/mark.svg" alt="" width="34"><span>{{$company->title}}<small>Yönetim paneli</small></span></a>
@foreach($groups as $group=>$entries)
@php($allowed=collect($entries)->filter(fn($e)=>$e[3]==='all'||auth()->user()->role==='Süper Yönetici'||auth()->user()->can($e[3])))
@if($allowed->isNotEmpty())
<h3>{{$group}}</h3>
@foreach($allowed as [$path,$title,$icon,$ability])
@php($selected=request()->is('panel')?($path===(request('bolum')==='banka'?'panel?bolum=banka':'panel')):request()->is($path,$path.'/*')&&$path!=='panel')
<a href="/{{$path}}" @class(['side-link','current'=>$selected]) @if($selected)aria-current="page"@endif>@include('symbol') {{$title}}</a>
@endforeach
@endif
@endforeach
</aside>
