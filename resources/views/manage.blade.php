@include('filters')
<h2>Siparişler</h2>
@forelse($orders as $o)
<article>#{{$o->id}} · {{$o->customer}} · {{$o->email}} · {{$o->phone}} · {{$o->address}} · {{$o->status}} · {{number_format($o->total/100,2,',','.')}} ₺
@foreach(json_decode($o->items) as $item)<p>{{$item->qty}} × {{$item->name}}</p>@endforeach
@include('shipment',['root'=>auth()->user()->can('shipping')])
@if($o->receipt)<a class="underline" href="/panel/dekont/{{$o->id}}">Dekontu indir</a> · <a class="underline" href="/panel/dekont/{{$o->id}}?history=1">Görüntüle ve geçmişi incele</a>@endif
@if($o->status==='Ödeme Onaylandı'&&!$o->invoice_file)
<form action="/panel/fatura/{{$o->id}}" enctype="multipart/form-data" method="post">@csrf<input type="file" required name="invoice_file" accept="application/pdf"><input required type="password" name="password" placeholder="Parola"><button>Fatura PDF yükle</button></form>
@endif
@if(in_array($o->status,['Dekont Yüklendi','Ödeme İnceleniyor']))
<form action="/panel/dekont/{{$o->id}}" method="post">@csrf<input type="hidden" name="version" value="{{hash('sha256',$o->receipt)}}"><input name="note" placeholder="İç not"><input type="password" name="password" required placeholder="Yönetici parolası"><input name="reason" placeholder="Red nedeni">@if($o->status==='Dekont Yüklendi')<button name="decision" value="review">İncelemeye al</button>@endif<button name="decision" value="reject">Reddet</button><button name="decision" value="approve">Banka hareketini doğruladım, onayla</button></form>@endif</article>
@empty<p>Henüz sipariş yok.</p>@endforelse
{{$orders->links()}}
