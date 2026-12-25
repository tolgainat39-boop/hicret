@extends('layout')
@section('content')
<div class="wrap py-8"><a href="/panel/katalog">← Katalog</a><h1>Toplu ürün işlemleri</h1>
<article><h2>Ürünleri düzenle</h2>
<form method="post" class="grid gap-3" x-data="{op:'percent'}">@csrf
<label>SKU listesi · En fazla 1000 ürün, her satıra bir kod<textarea name="skus" required>{{old('skus')}}</textarea></label>
<label>İşlem<select name="operation" x-model="op"><option value="percent">Fiyat değişimi (%)</option><option value="fixed">Fiyat değişimi (TL)</option><option value="stock">Stok değişimi (adet)</option><option value="category">Kategoriyi değiştir</option><option value="seo">SEO şablonu</option><option value="publish">Yayınla</option><option value="hide">Yayından kaldır</option></select></label>
<label x-show="op==='category'">Hedef kategori<select name="category_id">@foreach(DB::table('categories')->orderBy('name')->get() as $cat)<option value="{{$cat->id}}">{{$cat->name}} (#{{$cat->id}})</option>@endforeach</select></label>
<div x-show="op==='seo'"><p>Değişkenler {urun}, {sku}, {marka}</p><label>SEO başlığı<input name="seo_title" maxlength="160" :required="op==='seo'"></label><label>Meta açıklaması<textarea name="meta" maxlength="250" :required="op==='seo'"></textarea></label></div>
<label x-show="['percent','fixed','stock'].includes(op)">Değişim miktarı · Azaltmak için eksi değer girin<input type="number" step="0.01" name="amount" :required="['percent','fixed','stock'].includes(op)"></label>
<button>Değişiklikleri önizle</button></form></article>
<article><h2>Dışa aktar</h2>@foreach(['csv','xlsx','xml'] as $ext)<a class="btn mr-4" href="/panel/aktar/{{$ext}}">{{strtoupper($ext)}}</a>@endforeach</article>
<article><h2>İçe aktar</h2><p>En fazla 1000 satır ve 3 MB. Excel için ilk sayfa, CSV için UTF-8 ve noktalı virgül kullanın. Önce marka ve kategorileri oluşturun. Fiyatları TL cinsinden ondalık noktayla yazın.</p><code class="block py-5 break-all">sku;name;brand;category_id;price;stock;vat;description</code>
<form enctype="multipart/form-data" method="post">@csrf<input name="file" type="file" accept=".csv,.xlsx,.xml" required><button>Önizle</button></form></article>
@isset($rows)
<article><h2>Yeni {{count($rows)-$updates}} · Güncelleme {{$updates}} · Atlanan {{count($invalid)}}</h2>
@foreach($invalid as $message)<p class="text-red-700">{{$message}}</p>@endforeach
@foreach($rows as $row)<p>{{$row['version']?'Güncelle':'Ekle'}} · {{$row['sku']}} · {{$row['name']}} · @isset($before){{$before[$row['sku']]->price/100}} ₺ · Stok {{$before[$row['sku']]->stock}} → @endisset {{$row['price']/100}} ₺ · Stok {{$row['stock']}}
@isset($before)
@foreach(['category_id'=>'Kategori no','active'=>'Yayında (1 evet, 0 hayır)','seo_title'=>'SEO','meta'=>'Açıklama'] as $field=>$caption)
@if(isset($row[$field]))<br>{{$caption}} · {{$before[$row['sku']]->$field}} → {{$row[$field]}}@endif
@endforeach
@endisset</p>@endforeach
@if($rows)<form class="mt-4" method="post" action="/panel/aktar/onay">@csrf<input type="hidden" name="key" value="{{$key}}"><input required type="password" name="password" placeholder="Parola"><button>Geçerli satırları işle</button></form>@endif</article>
@endisset</div>
@endsection
