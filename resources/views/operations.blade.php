@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel">← Yönetim</a><h1>Mağaza işlemleri</h1>
@php
$tabs=auth()->user()->role==='Süper Yönetici'?['kupon'=>'Kupon ve kampanya','kargo'=>'Kargo yöntemleri','sayfa'=>'Sayfa ve rehberler']:['kupon'=>'Kupon ve kampanya'];
$active=collect($tabs)->keys()->containsStrict(request('bolum'))?request('bolum'):array_key_first($tabs);
@endphp
@include('tabs')
@if($active==='kupon')
<h2>Kuponlar</h2><article>
<form action="/panel/isletme/coupons" method="post">@csrf
<label>Kod <input name="code" required></label><label>İndirim <select name="type"><option>Yüzde</option><option>Sabit</option><option value="Kargo">Ücretsiz kargo</option></select></label>
@foreach(['amount'=>'Değer (% veya ₺)','minimum'=>'Alt sınır (₺)','remaining'=>'Kullanım hakkı','starts'=>'Başlangıç','ends'=>'Bitiş'] as $k=>$label)<label class="grid">{{$label}}<input name="{{$k}}" type="{{in_array($k,['starts','ends'])?'date':'number'}}" required></label>@endforeach<details class="w-full"><summary>İsteğe bağlı sınırlamalar</summary>
<div class="grid md:grid-cols-2 gap-4 py-3"><label>Ürün SKU <input name="sku"></label>
<select name="category_id"><option value="">Tüm kategoriler</option>@foreach($categories as $cat)<option value="{{$cat->id}}">{{$cat->name}}</option>@endforeach</select>
<select name="brand"><option value="">Tüm markalar</option>@foreach($brands as $b)<option>{{$b->name}}</option>@endforeach</select>
<label>Müşteri e-postası <input name="customer_email" type="email"></label>
<label>Hesap başına <input name="per_user" type="number" min="1"></label>
<label>En yüksek indirim (₺) <input name="cap" type="number" min="1"></label>
<label>Paket SKU listesi (virgülle ayırın)<input name="bundle"></label><label><input type="checkbox" name="combinable" value="1"> Diğer izinli kodlarla birleştir</label><label><input type="checkbox" name="first_order" value="1"> Yalnız ilk sipariş</label></div></details>
<label><input type="checkbox" name="automatic" value="1"> Kod girilmeden otomatik uygula. Kişisel kurallarla ve diğer kuponlarla birleşmez.</label><button>Kupon veya kampanya oluştur</button></form></article>
@foreach($coupons as $c)<article>{{$c->code}} · {{$c->automatic?'Otomatik':'Kupon'}} · {{$c->type}} · {{$c->starts}} – {{$c->ends}} · Kalan {{$c->remaining}} @include('toggle',['type'=>'coupons','record'=>$c])</article>@endforeach
{{$coupons->appends(['bolum'=>$active])->links()}}

@endif
@if($active==='kargo')
<h2>Kargo yöntemleri</h2>
<article><form method="post" action="/panel/isletme/shipping">@csrf<label>Yöntem <input name="name" required></label><label>Ücret (₺) <input type="number" min="0" step=".01" name="fee" required></label><label>Alt sınır (₺) <input type="number" min="0" name="minimum" value="0"></label><label>Başlayan kg başına ₺ <input name="per_kg" type="number" step="0.01" min="0"></label><label>İlçeler (isteğe bağlı, virgülle ayırın)<input name="districts"></label><select name="city"><option value="">Tüm iller</option>@foreach(array_keys(\App\Http\Requests\Checkout::cities()) as $city)<option>{{$city}}</option>@endforeach</select>
<input name="eta" placeholder="Teslimat süresi"><input name="tracking_url" placeholder="HTTPS takip URL, kod alanı {code}"><button>Ekle</button></form></article>
@foreach($shipping as $m)<article>{{$m->name}} · {{$m->fee/100}} ₺ @include('toggle',['type'=>'shipping','record'=>$m])</article>@endforeach

@endif
@if($active==='sayfa')
<h2>Kurumsal sayfalar ve rehberler</h2>
<p>Alt başlıklar için satır başında ## kullanın. Firma iletişim bilgileri kurumsal sayfalara otomatik eklenir. İade taşıyıcısını sözleşme, ön bilgilendirme ve iade sayfalarında aynı şekilde belirtin.</p>
<p>Satış sözleşmesi ve ön bilgilendirme firma kontrolünden geçip yayımlanana kadar sipariş alınmaz.</p>
@foreach($pages->push(null) as $p)
<article><details><summary class="cursor-pointer font-bold">{{$p?->title??'Yeni içerik'}} · {{$p?->published?'Yayında':'Taslak'}}</summary>
<form class="mt-4" action="/panel/isletme/pages" method="post">@csrf
@if($p)<input type="hidden" name="id" value="{{$p->id}}">@endif
<input name="title" required placeholder="Başlık" value="{{$p?->title}}">
<input name="topic" value="{{$p?->topic}}" placeholder="Rehber konusu (isteğe bağlı)">
<input name="seo_title" value="{{$p?->seo_title}}" placeholder="SEO başlığı">
<input name="meta" value="{{$p?->meta}}" placeholder="Meta açıklaması">
<label>Sıra <input type="number" name="position" min="0" value="{{$p?->position??0}}"></label>
@foreach(['show_footer'=>'Alt menü','show_menu'=>'Kategori menüsü','noindex'=>'Arama dizininden gizle'] as $k=>$label)<label><input type="checkbox" value="1" name="{{$k}}" @checked($p?->$k)> {{$label}}</label>@endforeach
<textarea name="body"  class="w-full" rows="12" required>{{$p?->body}}</textarea>
<label><input type="checkbox" name="published" value="1" @checked($p?->published)> İnceledim, yayımla</label><button>Kaydet</button>
@if($p?->published)<a class="action-link" href="/bilgi/{{$p->slug}}">Görüntüle</a>@endif</form></details></article>
@endforeach

@endif
</div>
@endsection
