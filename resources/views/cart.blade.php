@extends('layout')
@section('store','1')
@section('content')
<div class="wrap py-8 basket"><h1>Sepetim</h1>
@if($items)
<div class="basket-grid">
<section class="basket-lines">
@endif
@forelse($items as $i)
<article class="basket-item">
    <div class="basket-product">
        <div class="basket-photo">
            @if(!empty($i['photo']))
                <img src="/storage/{{$i['photo']}}" alt="">
            @else
                @include('symbol',['icon'=>'box'])
            @endif
        </div>
        <div>
            <h2>{{$i['name']}}</h2>
            @if(!empty($i['variant']))<small>{{$i['variant']}}</small>@endif
            <small>%{{$i['vat']}} KDV dahil</small>
            <strong>{{number_format($i['price']/100,2,',','.')}} ₺</strong>
        </div>
    </div>
    <div class="basket-actions">
        <form action="/sepet" method="post">
            @csrf
            <input type="hidden" name="id" value="{{$i['id']}}">
            @if($offer)
                <b>{{$i['qty']}} adet</b>
            @else
                <label>Adet <input type="number" min="1" max="10000" required name="qty" value="{{$i['qty']}}"></label>
                <button>Güncelle</button>
            @endif
        </form>
        <form action="/sepet" method="post">
            @csrf
            <input type="hidden" name="id" value="{{$i['id']}}">
            <button class="remove-line" name="qty" value="0">{{$offer?'Teklifi sepetten çıkar':'Kaldır'}}</button>
        </form>
    </div>
</article>
@empty
    @include('empty-list', [
        'icon' => 'cart', 'title' => 'Sepetiniz boş.',
        'hint' => 'Ürünleri inceleyip ihtiyacınıza uygun ekipmanları sepetinize ekleyebilirsiniz.',
        'action' => 'Alışverişe devam et',
    ])
@endforelse
@if($items)
<a href="/katalog" class="action-link">Alışverişe devam et</a>
</section>
<article class="basket-summary">
<h2>Sipariş özeti</h2>
@if($offer)<p>{{$method}} · Teklif #{{$offer}}</p>@else<form method="post" action="/sepet/secim">@csrf
<label>Teslimat yöntemi<select name="shipping"><option value="0">Depodan teslim · Ücretsiz</option>
@foreach($methods as $m)<option value="{{$m->id}}" @selected($shipping==$m->id)>{{$m->name}} {{$m->city}} {{$m->districts}} {{$m->eta}} @if($m->per_kg) + {{$m->per_kg/100}} ₺/kg @endif · {{number_format($m->fee/100,2,',','.')}} ₺ (Alt sınır {{$m->minimum/100}} ₺)</option>@endforeach
</select></label><div class="coupon-row"><label>Kupon kodu<input placeholder="Kuponunuz varsa" name="coupon" value="{{$automatic?'':$coupon}}" ></label><button>Uygula</button></div><small>En fazla 5 kodu virgülle ayırabilirsiniz.</small></form>@endif
@if($automatic)<p>Otomatik kampanya · {{$coupon}}. Kupon girerseniz kampanya yerine girdiğiniz kodlar uygulanır.</p>@endif
@foreach(['Ara toplam'=>$subtotal,'Teslimat'=>$fee,'İndirim'=>-$discount,'KDV dahil toplam'=>$total] as $k=>$v)
<p class="basket-total">{{$k}}<b>{{number_format($v/100,2,',','.')}} ₺</b></p>
@endforeach</article></div>
@foreach($warnings as $w)<p class="text-red-700">{{$w}}</p>@endforeach
@if(!$warnings)
<article class="basket-checkout"><h2>Teslimat ve fatura bilgileri</h2>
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
<label class="md:col-span-2"><input type="checkbox" name="accepted" required> Ön bilgilendirmeyi okudum, mesafeli satış sözleşmesini ve sipariş özetini kabul ediyorum.</label>
<button class="md:col-span-2">Ödeme yükümlülüğüyle sipariş ver</button></form></article>
@endif
@endif</div>
@endsection
