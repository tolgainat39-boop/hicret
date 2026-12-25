<div style="font-family:DejaVu Sans,sans-serif;font-size:13px;color:#17212b;border-top:6px solid #f97316;padding:14px">
<h2>{{$store->company}}</h2><p>{{$store->address}} · {{$store->email}}</p>
<h3>Teklif #{{$item->id}} · Geçerlilik sonu {{$item->expires}}</h3>
<p>{{$item->company}} · {{$item->name}} · {{$item->city}}</p>
<div style="overflow:auto"><table style="width:100%;border-collapse:collapse">
<thead><tr style="background:#17212b;color:white">@foreach(['Ürün','Adet','Birim (TL)','Tutar (TL)'] as $label)<th style="padding:7px;text-align:left">{{$label}}</th>@endforeach</tr></thead>
<tbody>
@foreach($lines as $line)
<tr style="page-break-inside:avoid;border-bottom:1px solid #d1d5db">
<td style="padding:7px">{{$line['name']}} {{$line['variant']}}<br><small>{{$line['sku']}} · %{{$line['vat']}} KDV dahil</small></td>
<td>{{$line['qty']}}</td><td>{{number_format($line['unit']/100,2,',','.')}}</td>
<td>{{number_format($line['qty']*$line['unit']/100,2,',','.')}}</td>
</tr>
@endforeach
</tbody></table></div>
@php($subtotal=\App\Services\Offer::subtotal($lines))
@foreach(['Ara toplam'=>$subtotal,'İndirim'=>-$item->discount,'Nakliye'=>$item->fee,'Ödenecek toplam'=>$subtotal-$item->discount+$item->fee] as $label=>$money)<p>{{$label}} · <b>{{number_format($money/100,2,',','.')}} TL</b></p>@endforeach
<p>{{$item->answer}}</p></div>
