@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8"><h1>Sepetim</h1>
@forelse($items as $i)
<article><form action="/sepet" method="post">@csrf<input type="hidden" name="id" value="{{$i['id']}}">@if(!empty($i['photo']))<img class="w-16 h-16 object-contain" src="/storage/{{$i['photo']}}" alt="">@endif
{{$i['brand']??''}} {{$i['name']}} {{$i['variant']??''}} · %{{$i['vat']}} KDV dahil · {{number_format($i['price']/100,2,',','.')}} ₺@if($offer)<b>{{$i['qty']}} adet</b>@else<input type="number" min="0" name="qty" value="{{$i['qty']}}" aria-label="Adet"><button>Güncelle</button>@endif<button name="qty" value="0">{{$offer?'Teklifi sepetten çıkar':'Kaldır'}}</button></form></article>
@empty
    @include('empty-list', [
        'icon' => 'cart', 'title' => 'Sepetiniz boş.',
        'hint' => 'Ürünleri inceleyip ihtiyacınıza uygun ekipmanları sepetinize ekleyebilirsiniz.',
        'action' => 'Alışverişe devam et',
    ])
@endforelse
@if($items)
<a href="/katalog" class="action-link">Alışverişe devam et</a>
<article>@if($offer)<p>{{$method}} · Teklif #{{$offer}}</p>@else<form method="post" action="/sepet/secim">@csrf
<label>Teslimat <select name="shipping"><option value="0">Depodan teslim · Ücretsiz</option>
@foreach($methods as $m)<option value="{{$m->id}}" @selected($shipping==$m->id)>{{$m->name}} {{$m->city}} {{$m->districts}} {{$m->eta}} @if($m->per_kg) + {{$m->per_kg/100}} ₺/kg @endif · {{number_format($m->fee/100,2,',','.')}} ₺ (Alt sınır {{$m->minimum/100}} ₺)</option>@endforeach
</select></label><label>Kupon (virgülle en fazla 5 kod) <input name="coupon" value="{{$automatic?'':$coupon}}" ></label><button>Uygula</button></form>@endif
@if($automatic)<p>Otomatik kampanya · {{$coupon}}. Kupon girerseniz kampanya yerine girdiğiniz kodlar uygulanır.</p>@endif
@foreach(['Ara toplam'=>$subtotal,'Teslimat'=>$fee,'İndirim'=>-$discount,'KDV dahil toplam'=>$total] as $k=>$v)
<p class="flex justify-between py-2 border-b border-gray-200">{{$k}}<b>{{number_format($v/100,2,',','.')}} ₺</b></p>
@endforeach</article>
@foreach($warnings as $w)<p class="text-red-700">{{$w}}</p>@endforeach
@if(!$warnings)
<article><h2>Teslimat ve fatura bilgileri</h2>
<form action="/siparis" method="post" class="grid md:grid-cols-2" x-data="{cities:@js($cities),city:@js(old('city','')),invoice:@js(old('invoice','Bireysel'))}">@csrf
@if($addresses->count())
<div class="md:col-span-2 flex gap-2 flex-wrap">@foreach($addresses as $saved)
<button type="button" @click="city=@js($saved->city); $nextTick(()=>{const f=$el.form;const a=@js($saved);for(const k of ['phone','address','neighborhood','postal','district'])f.elements[k].value=a[k]})">{{$saved->label}} adresini kullan</button>
@endforeach</div>
@endif
<input type="hidden" name="checkout_id"  value="{{session('checkout_id')}}">
@foreach(['customer'=>'Ad soyad','email'=>'E-posta','phone'=>'Telefon','neighborhood'=>'Mahalle','address'=>'Açık adres','postal'=>'Posta kodu'] as $k=>$title)
<label class="grid">{{$title}}<input name="{{$k}}" required value="{{old($k,$k==='email'?auth()->user()?->email:($k==='customer'?auth()->user()?->name:''))}}"></label>
@endforeach
<label class="grid">İl<select required name="city" x-model="city"><option value="">Seçiniz</option>@foreach(array_keys($cities) as $city)<option>{{$city}}</option>@endforeach</select></label>
<label class="grid">İlçe<select name="district" required><option value="">Seçiniz</option><template x-for="d in cities[city]||[]"><option x-text="d" :value="d"></option></template></select></label>
<label class="grid">Fatura türü<select name="invoice" x-model="invoice"><option>Bireysel</option><option>Kurumsal</option></select></label>
@foreach(['business'=>'Firma unvanı','tax_office'=>'Vergi dairesi','tax_no'=>'Vergi numarası'] as $k=>$title)
<label x-cloak x-show="invoice==='Kurumsal'" class="grid">{{$title}}<input name="{{$k}}" value="{{old($k)}}" :required="invoice==='Kurumsal'"></label>
@endforeach
<label class="grid">Fatura adresi (farklıysa veya kurumsal)<textarea name="billing" :required="invoice==='Kurumsal'">{{old('billing')}}</textarea></label>
<label class="grid">Sipariş notu<textarea name="note">{{old('note')}}</textarea></label>
@include('privacy-links')
@foreach($terms as $term)<details class="md:col-span-2"><summary class="cursor-pointer underline">{{$term->title}}</summary><p class="whitespace-pre-line">{{$term->body}}</p></details>@endforeach
<label><input type="checkbox" name="accepted" required> Ön bilgilendirmeyi okudum, mesafeli satış sözleşmesini ve sipariş özetini kabul ediyorum.</label>
<button>Ödeme yükümlülüğüyle sipariş ver</button></form></article>
@endif
@endif</div>
@endsection
