<form class="py-4" method="get">
<input class="w-36" type="number" min="1" name="number" value="{{request('number')}}" placeholder="Sipariş no">
<select name="status"><option value="">Tüm ödemeler</option>@foreach(['Ödeme Bekleniyor','Dekont Yüklendi','Ödeme İnceleniyor','Ödeme Onaylandı','Ödeme Reddedildi'] as $entry)<option @selected(request('status')===$entry)>{{$entry}}</option>@endforeach</select>
<select name="delivery"><option value="">Tüm teslimatlar</option>@foreach(['Beklemede','Sipariş Hazırlanıyor','Kargoya Verildi','Teslim Edildi','İptal Edildi','İade Talebi Oluşturuldu','İade Edildi'] as $entry)<option @selected(request('delivery')===$entry)>{{$entry}}</option>@endforeach</select>
<button>Filtrele</button></form>
