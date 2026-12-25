<div class="product-panels">
@if($specs->count())
<section class="detail-panel data-sheet">
    <h2>@include('symbol',['icon'=>'filter']) Teknik özellikler</h2>
    <dl>
        <div><dt>Marka</dt><dd>{{$p->brand}}</dd></div>
        @if($p->model)<div><dt>Model</dt><dd>{{$p->model}}</dd></div>@endif
        @foreach($specs as $spec)
            @unless(in_array(Str::lower($spec->name),$p->model?['marka','model']:['marka']))
            <div><dt>{{$spec->name}}</dt><dd>{{$spec->value}}</dd></div>
            @endunless
        @endforeach
    </dl>
</section>
@endif
@if($p->quotable)
<section id="teklif" class="detail-panel quote-panel">
    <h2>@include('symbol',['icon'=>'file']) Kurumsal teklif alın</h2>
    <p>{{$p->name}} için fiyat ve teslimat bilgisi isteyin.</p>
    <form action="/talep" method="post">
        @csrf
        <input type="hidden" name="kind" value="Teklif">
        <input type="hidden" name="product_id" value="{{$p->id}}">
        <label>Firma adı<input name="company" autocomplete="organization" maxlength="160" placeholder="Firma unvanı" value="{{old('company')}}" required></label>
        <label>Yetkili kişi<input name="name" autocomplete="name" maxlength="120" value="{{old('name',auth()->user()?->name)}}" placeholder="Ad soyad" required></label>
        <label>E-posta<input type="email" autocomplete="email" name="email" maxlength="150" required value="{{old('email',auth()->user()?->email)}}" placeholder="isim@firma.com"></label>
        <label>Telefon<input type="tel" name="phone" autocomplete="tel" maxlength="25" placeholder="05xx xxx xx xx" value="{{old('phone')}}" required></label>
        <label>Teslimat ili<select name="city" required><option value="">İl seçin</option>
            @foreach(array_keys(\App\Http\Requests\Checkout::cities()) as $city)
            <option @selected(old('city')===$city)>{{$city}}</option>
            @endforeach
        </select></label>
        <label>Adet<input type="number" name="qty" value="{{old('qty',$p->minimum)}}" min="1" max="10000" required></label>
        <label class="wide"><span>Talep notu <small>(isteğe bağlı)</small></span>
            <textarea name="message" rows="3" maxlength="3000" placeholder="Teslimat veya ürünle ilgili özel istekleriniz">{{old('message')}}</textarea>
        </label>
        <button class="wide">Teklif iste @include('symbol',['icon'=>'arrow'])</button>
    </form>
</section>
@endif
<section class="detail-panel customer-feedback" id="degerlendirmeler">
    <h2>@include('symbol',['icon'=>'chat']) Ürün değerlendirmeleri</h2>
    @if($reviews->total())
        <p><strong>{{number_format($rating,1,',','.')}} / 5</strong> · {{$reviews->total()}} değerlendirme</p>
    @else
        <p>Henüz yorum yok. Bu ürünü kullandıysanız ilk değerlendirmeyi siz yapın.</p>
    @endif
    @auth
    <details @if($errors->hasAny(['rating','body','photo'])) open @endif>
        <summary>Değerlendirme yaz @include('symbol',['icon'=>'plus'])</summary>
        <form enctype="multipart/form-data" action="/yorum/{{$p->id}}" method="post">
            @csrf
            <fieldset>
                <legend>Puanınız</legend>
                <div class="review-stars">
                    @foreach(range(1,5) as $i)
                    <label><input type="radio" name="rating" value="{{$i}}" aria-label="{{$i}} yıldız" @checked(old('rating')==$i) required><span aria-hidden="true">★</span></label>
                    @endforeach
                </div>
            </fieldset>
            <label>Yorumunuz<textarea required name="body" rows="4" maxlength="2000" placeholder="Ürünle ilgili deneyiminizi paylaşın">{{old('body')}}</textarea></label>
            <label class="review-photo" x-data="{filename:''}">
                <input type="file" class="sr-only" name="photo" accept="image/png,image/jpeg,image/webp" @change="filename=$el.files[0]?.name || ''">
                <span x-text="filename || '+ Fotoğraf ekle'">+ Fotoğraf ekle</span>
                <small>İsteğe bağlı · JPG, PNG, WebP · En fazla 4 MB</small>
            </label>
            <button>Yorum gönder</button>
        </form>
    </details>
    @else
    <a class="review-login" href="/giris">Yorum yapmak için giriş yapın @include('symbol',['icon'=>'arrow'])</a>
    @endauth
    @foreach($reviews as $review)
    <div class="review-entry">
        <strong>{{Str::before($review->name,' ')}} · {{$review->rating}}/5</strong>
        @if($review->verified)<small> · Doğrulanmış alışveriş</small>@endif
        <time class="block text-sm">{{date('d.m.Y',strtotime($review->created_at))}}</time>
        <p>{{$review->body}}</p>
        @if($review->photo)<a href="/yorum/{{$review->id}}/fotograf"><img loading="lazy" class="max-w-full max-h-48" src="/yorum/{{$review->id}}/fotograf" alt="{{$p->name}} kullanıcı fotoğrafı"></a>@endif
        @if($review->answer)<p class="border-l-2 pl-4 mt-4">Mağaza yanıtı · {{$review->answer}}</p>@endif
    </div>
    @endforeach
    {{$reviews->fragment('degerlendirmeler')->links()}}
</section>
</div>
