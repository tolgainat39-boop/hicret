@if($root)
<a class="btn" href="/panel/bildirim">Bildirimler ve SMTP</a>
<a class="btn" href="/panel/rapor">Raporlar</a>
<a href="/panel/talepler" class="btn">Talepler ve yorumlar</a>
<a class="btn" href="/panel/vitrin">Vitrin ayarları</a>
<a class="btn" href="/panel/roller">Roller ve kullanıcılar</a>
<a class="btn" href="/panel/isletme">Kargo, kupon ve içerikler</a>
<a class="btn" href="/panel/katalog">Yeni ürün ekle ve kataloğu yönet</a>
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
