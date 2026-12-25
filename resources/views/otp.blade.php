@if(session('recovery'))
<article><h2>Tek kullanımlık kurtarma kodlarınız</h2>
<p>Bu kodlar yalnızca bir kez gösterilir. Çevrimdışı saklayın. Cihaz kaybında giriş için bir kod, ikinci adımı kapatıp yeniden kurmak için başka bir kod gerekir.</p>
@foreach(decrypt(session('recovery')) as $token)<code class="block">{{$token}}</code>@endforeach</article>
@endif
<article><h2>İki aşamalı doğrulama</h2>
<form method="post" action="/guvenlik">@csrf
<input type="password" name="password" placeholder="Mevcut parola" required>
@if(auth()->user()->otp_secret)
<input name="otp" required placeholder="Kod veya kurtarma kodu"><button name="action" value="disable">İkinci adımı kapat</button>
@elseif(session('setup.id')===auth()->id()&&session('setup.expiry')>time())
<p class="break-all">Doğrulama uygulamanıza zaman tabanlı anahtarı girin ve güvenli saklayın. <strong>{{session('setup.key')}}</strong></p>
<input name="otp" placeholder="Altı haneli kod" inputmode="numeric" required><button name="action" value="enable">Etkinleştir</button>
@else
<button name="action" value="start">Doğrulama uygulaması bağla</button>
@endif</form></article>
