@if($p->quotable)
<article id="teklif"><h2>Kurumsal teklif alın</h2>
<form action="/talep" method="post">@csrf<input type="hidden" name="kind" value="Teklif"><input type="hidden" name="product_id" value="{{$p->id}}">
<input name="company" placeholder="Firma adı" required><input name="name" placeholder="Yetkili kişi" required><input type="email" name="email" required value="{{auth()->user()?->email}}" placeholder="E-posta"><input name="phone" placeholder="Telefon" required><label>Adet <input type="number" name="qty" value="{{$p->minimum}}" min="1" max="10000" required></label>
<select name="city" required><option value="">Teslimat ili</option>@foreach(array_keys(\App\Http\Requests\Checkout::cities()) as $city)<option>{{$city}}</option>@endforeach</select><textarea name="message" placeholder="Açıklama"></textarea><button>Teklif iste</button></form></article>
@endif
<h2>Ürün değerlendirmeleri</h2>
@forelse($reviews as $review)<article><b>{{Str::before($review->name,' ')}} · {{$review->rating}}/5</b> @if($review->verified) · Doğrulanmış alışveriş @endif<time class="block text-sm">{{$review->created_at}}</time><p>{{$review->body}}</p>
@if($review->photo)<a href="/yorum/{{$review->id}}/fotograf"><img loading="lazy" class="max-w-full max-h-48" src="/yorum/{{$review->id}}/fotograf" alt="{{$p->name}} kullanıcı fotoğrafı"></a>@endif
@if($review->answer)<p class="border-l-2 pl-4 mt-4">Mağaza yanıtı · {{$review->answer}}</p>@endif</article>
@empty<p>Henüz yayımlanan yorum yok.</p>@endforelse
{{$reviews->links()}}
@auth<form enctype="multipart/form-data" action="/yorum/{{$p->id}}" class="py-5" method="post">@csrf<label>Puan <select name="rating">@foreach(range(5,1) as $i)<option>{{$i}}</option>@endforeach</select></label><textarea required name="body" placeholder="Ürün deneyiminiz"></textarea><label>Ürün fotoğrafı (isteğe bağlı, en fazla 4 MB)<input type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label><button>Yorum gönder</button></form>
@else<a class="underline" href="/giris">Yorum yapmak için giriş yapın</a>@endauth
