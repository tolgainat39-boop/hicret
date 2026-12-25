@extends('layout')
@section('content')
<div class="wrap py-8"><h1>Sistem sağlığı</h1>
<div class="grid md:grid-cols-3 gap-3">@foreach($health as $label=>$value)<article>{{$label}}<h3>{{$value}}</h3></article>@endforeach</div>
<article><h2>Mağaza ve yedek ayarları</h2><form method="post">@csrf
@foreach(['sales_enabled'=>'Sipariş al','guest_orders'=>'Misafir siparişi','registration'=>'Üyelik kaydı','maintenance'=>'Mağaza bakımda','daily_backup'=>'Her gün 03.15’te yedekle'] as $field=>$label)
<label><input type="checkbox" name="{{$field}}" value="1" @checked($settings->$field)> {{$label}}</label>@endforeach
<label class="grid">Yedek saklama günü (boş bırakılırsa silinmez)<input type="number" name="keep_days" value="{{$settings->keep_days}}" min="7" max="3650"></label>
<label class="grid">Search Console doğrulama kodu<input name="verification" value="{{$settings->verification}}"></label>
<input name="password" type="password" required placeholder="Yönetici parolası"><button name="action" value="save">Kaydet</button></form>
<p class="mt-4">Saklama süresi girilirse başarılı yeni yedekten sonra süresi geçen panel yedekleri silinir. Bakımda mevcut siparişlere erişim devam eder.</p></article>
<article><h2>Yedekler</h2>
@if($ready)<form method="post">@csrf<input name="password" type="password" required placeholder="Yönetici parolası"><button name="action" value="backup">Yedek al</button></form>
@else<p>Sunucuda BACKUP_DIR ve MYSQL_CNF ayarları gereklidir.</p>@endif
@foreach($backups as $b)<p>{{$b->created_at}} · {{$b->folder}} · {{$b->status}} · {{number_format($b->bytes/1048576,2)}} MB · {{$b->restore_state}}</p>
@if($b->status==='Hazır' && $b->manifest && \App\Jobs\Restore::ready())
<form method="post">@csrf<input type="hidden" name="id" value="{{$b->id}}"><label><input type="checkbox" name="confirm" required> Ayrı ve boş {{config('hicret.restore_database')}} veritabanına geri yükle</label>
<input required type="password" name="password" placeholder="Yönetici parolası"><button name="action" value="restore">Kopyayı oluştur</button></form>
@endif
@endforeach{{$backups->links()}}</article>
<article><h2>301 yönlendirmeleri</h2>
<p>Yalnızca bulunamayan eski yollar yönlendirilir. Başlangıç eğik çizgisini yazmayın.</p>
<form method="post">@csrf<input name="source" required placeholder="eski-urun"><input name="destination" required placeholder="urun/yeni-urun"><input name="password" type="password" required placeholder="Parola"><button name="action" value="redirect">Ekle</button></form>
@foreach($redirects as $link)<form class="my-3" method="post">@csrf<input type="hidden" name="id" value="{{$link->id}}">{{$link->source}} → {{$link->destination}}<input type="password" required name="password" placeholder="Parola"><button name="action" value="remove">Kaldır</button></form>@endforeach</article>
</div>
@endsection
