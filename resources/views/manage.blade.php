@include('filters')
@if(request('incele'))<p class="helper">İnceleme bekleyen dekontlar · <a class="action-link" href="/panel">Tüm siparişler</a></p>@endif
@forelse($orders as $o)
<details class="order-row" @if(request('number')==$o->id) open @endif>
<summary><b>HE-{{$o->id}}</b><span>{{$o->customer}}<small>{{date('d.m.Y H:i',strtotime($o->created_at))}}</small></span>
<span class="badge">{{$o->status}}</span><b>{{number_format($o->total/100,2,',','.')}} ₺</b></summary>
<div><p>{{$o->email}} · {{$o->phone}} · {{$o->address}}</p>
@foreach(json_decode($o->items) as $item)<p>{{$item->qty}} × {{$item->name}}</p>@endforeach
@include('shipment',['root'=>auth()->user()->can('shipping')])
@if($o->receipt)<a class="action-link" href="/panel/dekont/{{$o->id}}">Dekontu indir</a> · <a class="action-link" href="/panel/dekont/{{$o->id}}?history=1">Görüntüle ve geçmişi incele</a>@endif
@if($o->status==='Ödeme Onaylandı'&&!$o->invoice_file)
<form action="/panel/fatura/{{$o->id}}" enctype="multipart/form-data" method="post">@csrf<input type="file" required name="invoice_file" accept="application/pdf"><button>Fatura PDF yükle</button></form>
@endif
@if(in_array($o->status,['Dekont Yüklendi','Ödeme İnceleniyor']))
<form action="/panel/dekont/{{$o->id}}" method="post">@csrf<input type="hidden" name="version" value="{{hash('sha256',$o->receipt)}}"><input name="note" placeholder="İç not"><input name="reason" placeholder="Red nedeni">@if($o->status==='Dekont Yüklendi')<button name="decision" value="review">İncelemeye al</button>@endif<button name="decision" value="reject">Reddet</button><button name="decision" value="approve">Banka hareketini doğruladım, onayla</button></form>@endif</div></details>
@empty<div class="empty"><span class="stamp">@include('symbol',['icon'=>'box'])</span><h2>Sipariş bulunamadı</h2>@if(request()->hasAny(['number','status','delivery','incele']))<a class="action-link" href="/panel">Filtreleri temizle</a>@else<p>Yeni siparişler burada listelenecek.</p>@endif</div>@endforelse
{{$orders->links()}}
