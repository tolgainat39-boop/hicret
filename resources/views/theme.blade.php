@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel">← Yönetim</a><h1>Vitrin ayarları</h1>
@php
$tabs=['genel'=>'Logo ve menüler','banner'=>'Bannerlar','sira'=>'Ana sayfa düzeni'];
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
@include('tabs')
@if($active==='genel')
<article><form method="post" action="/panel/vitrin/settings" enctype="multipart/form-data">@csrf
@foreach(['logo'=>'Ana logo','white_logo'=>'Beyaz logo','mobile_logo'=>'Mobil logo','favicon'=>'Favicon'] as $k=>$label)<label class="grid min-w-0">{{$label}}<input name="{{$k}}" type="file"></label>@endforeach
<label class="grid">Google Analytics veya Tag Manager kimliği<input name="measurement" value="{{$settings->measurement}}" placeholder="G-… veya GTM-…"></label>
<label class="grid">Bağlantı sırası<textarea rows="5" name="navigation" placeholder="üst | Ürünler | /katalog">{{$settings->navigation}}</textarea></label>
<p>Her satıra bölge (üst, alt, ürünler, mobil veya menü), başlık ve hedefi | ile ayırarak yazın. Üst, ürünler ve mobil bölgelerinde varsayılan bağlantılar değişir. Mobilde en çok 5 bağlantı ve 12 karakterlik başlık kullanın. Alt ve menü bağlantıları mevcut listeye eklenir.</p>
<p class="break-words">Hedefler {{implode(', ',array_keys(\App\Services\Navigation::targets()))}}</p>
@foreach(['footer_text'=>'Alt bilgi','support_message'=>'WhatsApp mesajı','instagram'=>'Instagram URL','linkedin'=>'LinkedIn URL','maps'=>'Harita URL'] as $k=>$label)<label class="grid">{{$label}}<input name="{{$k}}" value="{{$settings->$k}}"></label>@endforeach
@foreach(['support_mobile'=>'Mobil WhatsApp','support_desktop'=>'Masaüstü WhatsApp'] as $k=>$label)<label><input type="checkbox" value="1" name="{{$k}}" @checked($settings->$k)> {{$label}}</label>@endforeach
<label>Slogan <input name="slogan" value="{{$settings->slogan}}"></label><label>Çalışma saatleri <input name="hours" value="{{$settings->hours}}"></label>
<label><input name="mobile_nav" type="checkbox" value="1" @checked($settings->mobile_nav)> Mobil alt menü</label><button>Kaydet</button></form></article>

@endif
@if($active==='banner')
<h2>Bannerlar</h2>
@foreach($banners->push(null) as $b)<article><details><summary class="cursor-pointer">{{$b?->heading??'Yeni banner'}}</summary><form enctype="multipart/form-data" action="/panel/vitrin/banners" method="post">@csrf
<input type="hidden" name="id" value="{{$b?->id}}">
@foreach(['heading'=>'Başlık','description'=>'Açıklama','button'=>'Buton','path'=>'Site içi yol','position'=>'Sıra','starts'=>'Başlangıç','ends'=>'Bitiş'] as $k=>$label)
<label class="grid">{{$label}}<input type="{{in_array($k,['starts','ends'])?'date':'text'}}" name="{{$k}}" value="{{$b?->$k}}"></label>@endforeach
<label>Masaüstü <input type="file" name="desktop"></label><label>Mobil <input type="file" name="mobile"></label>
<label><input name="active" type="checkbox" value="1" @checked($b?->active)> Yayında</label><button>Kaydet</button></form></details></article>@endforeach

@endif
@if($active==='sira')
<h2>Ana sayfa sırası</h2>
@foreach($sections as $item)<article><form action="/panel/vitrin/sections" method="post">@csrf<input type="hidden" name="id" value="{{$item->id}}">
<input aria-label="Başlık" name="title" value="{{$item->title}}"><label>Sıra <input type="number" name="position" class="w-20" value="{{$item->position}}"></label><textarea name="content" placeholder="Metin alanı">{{$item->content}}</textarea>
<label><input type="checkbox" name="active" value="1" @checked($item->active)> Göster</label><button>Kaydet</button></form></article>@endforeach

@endif
</div>
@endsection
