<article><h2>İki aşamalı doğrulama</h2>
<form method="post" action="/guvenlik">@csrf
<input type="password" name="password" placeholder="Mevcut parola" required>
@if(auth()->user()->otp_secret)
<input name="otp" required placeholder="Altı haneli kod" inputmode="numeric"><button name="action" value="disable">İkinci adımı kapat</button>
@elseif(session('setup.id')===auth()->id()&&session('setup.expiry')>time())
<p class="break-all">Doğrulama uygulamanıza zaman tabanlı anahtarı girin ve güvenli saklayın. <strong>{{session('setup.key')}}</strong></p>
<input name="otp" placeholder="Altı haneli kod" inputmode="numeric" required><button name="action" value="enable">Etkinleştir</button>
@else
<button name="action" value="start">Doğrulama uygulaması bağla</button>
@endif</form></article>
