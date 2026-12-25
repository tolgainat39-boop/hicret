<form method="get" class="my-6"><label>Başlangıç <input type="date" name="start" value="{{$start->toDateString()}}"></label><label>Bitiş <input type="date" name="end" value="{{$end->toDateString()}}"></label><button>Grafikleri güncelle</button></form>
<div class="grid lg:grid-cols-2 gap-4">
@foreach($graphs as $label=>$values)
<article class="max-h-96 overflow-auto"><h3 class="mb-5">{{$label}}</h3>
@php($peak=max(1,(float)$values->max()))
@forelse($values as $key=>$amount)
<div class="grid grid-cols-[minmax(5rem,1fr)_2fr_auto] gap-3 items-center text-sm mb-2"><span>{{$key?:'Doğrudan'}}</span>
<div class="bg-slate-100"><div class="bg-orange-500 h-3" style="width:{{round($amount/$peak*100,2)}}%"></div></div>
<b>{{number_format($amount,str_contains($label,'₺')?2:0,',','.')}}</b></div>
@empty<p>Seçilen dönemde kayıt yok.</p>@endforelse</article>
@endforeach</div>
