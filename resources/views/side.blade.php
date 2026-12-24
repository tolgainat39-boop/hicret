<aside class="sidebar" x-show="menu" x-cloak>
<a href="/panel" class="flex gap-3 items-center mb-8 font-extrabold text-lg"><span class="bg-orange-500 p-2 text-gray-950">HE</span> Yönetim</a>
<div class="text-xs uppercase tracking-widest text-gray-400 mb-3">Mağaza</div>
@foreach(['panel'=>'Genel bakış','panel/manuel'=>'Manuel sipariş','panel/katalog'=>'Ürün ve stok','panel/aktar'=>'Toplu işlemler','panel/talepler'=>'Talepler ve yorumlar','panel/isletme'=>'Mağaza işlemleri','panel/vitrin'=>'Vitrin','panel/rapor'=>'Satış ve ziyaretler','panel/pazarlama'=>'E-posta kampanyaları','panel/bildirim'=>'Bildirimler ve SMTP','panel/roller'=>'Roller ve yetkiler','panel/sistem'=>'Sistem ve yedekler'] as $path=>$title)
@php($ability=['panel/manuel'=>'shipping','panel/katalog'=>'inventory','panel/aktar'=>'inventory','panel/talepler'=>'tickets','panel/isletme'=>'coupons'][$path]??'root')
@if($path==='panel'||auth()->user()->role==='Süper Yönetici'||auth()->user()->can($ability))
<a href="/{{$path}}" @class(['side-link','current'=>request()->is($path)])>{{$title}}</a>
@endif
@endforeach
@if(auth()->user()->role==='Süper Yönetici')<a class="side-link" href="/panel#finance">Banka ve Çınar</a>@endif
<a href="/hesabim" class="side-link">Hesap güvenliği</a>
</aside>
