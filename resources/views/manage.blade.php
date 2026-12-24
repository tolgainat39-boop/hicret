@if($root)
<a class="btn" href="/panel/isletme">Kargo, kupon ve içerikler</a>
<article><details><summary class="font-bold cursor-pointer">Yeni ürün ekle</summary><form method="post" enctype="multipart/form-data" action="/panel/urun">@csrf
@foreach(['name'=>'Ürün adı','brand'=>'Marka','sku'=>'SKU','price'=>'KDV dahil fiyat (₺)','vat'=>'KDV (%)','stock'=>'Stok'] as $key=>$name)<label class="grid">{{$name}}<input name="{{$key}}" required></label>@endforeach
<select name="category_id">@foreach($categories as $cat)<option value="{{$cat->id}}">{{$cat->name}}</option>@endforeach</select>
<textarea name="description" required placeholder="Açıklama ve teknik özellikler"></textarea><input type="file" name="photo" required><button>Yayımla</button></form></details></article>
@endif
<h2>Siparişler</h2>
@forelse($orders as $o)
<article>#{{$o->id}} · {{$o->customer}} · {{$o->email}} · {{$o->phone}} · {{$o->address}} · {{$o->status}} · {{number_format($o->total/100,2,',','.')}} ₺
@foreach(json_decode($o->items) as $item)<p>{{$item->qty}} × {{$item->name}}</p>@endforeach
@include('shipment')
@if($o->receipt)<a class="underline" href="/panel/dekont/{{$o->id}}">Dekontu indir</a>@endif
@if($o->status==='Dekont Yüklendi')
<form action="/panel/dekont/{{$o->id}}" method="post">@csrf<input type="password" name="password" required placeholder="Yönetici parolası"><input name="reason" placeholder="Red nedeni"><button name="decision" value="reject">Reddet</button><button name="decision" value="approve">Banka hareketini doğruladım, onayla</button></form>@endif</article>
@empty<p>Henüz sipariş yok.</p>@endforelse
{{$orders->links()}}
