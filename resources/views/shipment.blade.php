@php($info=json_decode($o->details??'{}'))
<p>{{$o->delivery}} · {{$info->method??'Depodan teslim'}} · {{$info->city??''}} {{$info->district??''}} {{$info->neighborhood??''}} {{$info->postal??''}}</p>
@if($o->tracking&&!empty($info->trackingUrl))<a class="underline" rel="noopener" target="_blank" href="{{str_replace('{code}',rawurlencode($o->tracking),$info->trackingUrl)}}">Kargoyu takip et</a>@endif
<p>{{$o->carrier}} {{$o->tracking}}</p>
@if($root)
<p>{{$info->invoice??''}} {{$info->business??''}} {{$info->tax_office??''}} {{$info->tax_no??''}} {{$info->billing??''}}</p><p>{{$info->note??''}}</p>
@php($next=\App\Services\Fulfillment::next($o))
@if($next)
<form method="post" action="/panel/siparis/{{$o->id}}" class="mt-4">@csrf
<select name="delivery">@foreach($next as $step)<option>{{$step}}</option>@endforeach</select>
@if(in_array('Kargoya Verildi',$next))<input name="carrier" placeholder="Kargo firması"><input name="tracking" placeholder="Takip numarası">@endif
<input name="note" placeholder="İşlem notu"><input type="password" name="password" placeholder="Parola" required><button>Durumu güncelle</button></form>
@endif
@endif
