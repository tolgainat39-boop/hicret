<h2>Adres defteri</h2>
<div x-data="{cities:@js(\App\Http\Requests\Checkout::cities())}">
@foreach($addresses->push(null) as $a)
<article><details><summary class="cursor-pointer">{{$a?->label??'Yeni adres'}}</summary>
<form class="my-4" x-data="{city:@js($a?->city??'')}" action="/adres{{$a?'/'.$a->id:''}}" method="post">@csrf
@foreach(['label'=>'Adres adı','phone'=>'Telefon','neighborhood'=>'Mahalle','address'=>'Açık adres','postal'=>'Posta kodu'] as $k=>$title)
<label class="grid">{{$title}}<input required name="{{$k}}" value="{{$a?->$k}}"></label>@endforeach
<select required name="city" x-model="city"><option value="">İl seç</option><template x-for="c in Object.keys(cities)"><option :value="c" x-text="c" :selected="city===c"></option></template></select>
<select name="district" required><option value="">İlçe seç</option><template x-for="d in cities[city]||[]"><option :value="d" x-text="d" :selected="d===@js($a?->district)"></option></template></select>
<button>Kaydet</button></form>
@if($a)<form method="post" action="/adres/{{$a->id}}">@csrf @method('delete')<button>Adresi sil</button></form>@endif
</details></article>
@endforeach</div>
