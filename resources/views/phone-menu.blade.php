<dialog id="shop-menu" aria-label="Mağaza menüsü" onclick="if(event.target===this)this.close()">
<div class="phone-menu-body">
    <div class="flex items-center justify-between">
        @include('brand')
        <form method="dialog"><button autofocus aria-label="Menüyü kapat">@include('symbol',['icon'=>'close'])</button></form>
    </div>
    <a href="/katalog">@include('symbol',['icon'=>'grid']) Tüm ürünler</a>
    @foreach($menu->whereNull('parent_id') as $item)
    <details>
        <summary>{{$item->name}} @include('symbol',['icon'=>'plus'])</summary>
        <a href="/kategori/{{$item->slug}}">Tümünü incele</a>
        @foreach($menu->where('parent_id',$item->id) as $sub)
            <a href="/kategori/{{$sub->slug}}">{{$sub->name}}</a>
        @endforeach
    </details>
    @endforeach
    @foreach(($customLinks['üst']??[])+($customLinks['menü']??[]) as $href=>$label)
        <a href="{{$href}}">{{$label}}</a>
    @endforeach
    @foreach($links->where('show_menu',true) as $link)
        <a href="/bilgi/{{$link->slug}}">{{$link->title}}</a>
    @endforeach
    <a href="{{auth()->check()?'/hesabim':'/giris'}}">@include('symbol',['icon'=>'user']) Hesabım</a>
    <a href="/liste/favorites">@include('symbol',['icon'=>'heart']) Favoriler</a>
    <a href="/liste/compare">@include('symbol',['icon'=>'compare']) Karşılaştır</a>
    <a href="/sepet">@include('symbol',['icon'=>'cart']) Sepet</a>
    <a href="/takip">@include('symbol',['icon'=>'box']) Sipariş takibi</a>
    <a href="/iletisim">@include('symbol',['icon'=>'chat']) İletişim</a>
    @auth
    @if(auth()->user()->role!=='Müşteri')
    <a href="/panel">@include('symbol',['icon'=>'store']) Yönetim paneli</a>
    @endif
    <form action="/cikis" method="post">@csrf<button>@include('symbol',['icon'=>'logout']) Çıkış yap</button></form>
    @endauth
</div>
</dialog>
