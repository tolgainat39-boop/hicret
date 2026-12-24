<div style="font-family:DejaVu Sans,sans-serif;font-size:14px;color:#17212b;border-top:6px solid #f97316;padding:18px">
<h2>{{$store->company}}</h2><p>{{$store->address}} · {{$store->email}}</p>
<h3>Teklif #{{$item->id}} · Geçerlilik sonu {{$item->expires}}</h3>
<p>{{$item->company}} · {{$item->name}} · {{$item->city}}</p>
<p>{{$product->name}} · {{$product->sku}} · {{$item->qty}} adet</p>
@foreach(['KDV dahil birim fiyat'=>$item->unit,'İndirim'=>$item->discount,'Nakliye'=>$item->fee,'Ödenecek toplam'=>$item->qty*$item->unit-$item->discount+$item->fee] as $label=>$money)<p>{{$label}} · <b>{{number_format($money/100,2,',','.')}} TL</b></p>@endforeach
<p>{{$item->answer}}</p></div>
