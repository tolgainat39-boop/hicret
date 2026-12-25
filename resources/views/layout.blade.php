<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
@include('search-head')
@if($company->verification)<meta name="google-site-verification" content="{{$company->verification}}">@endif
@yield('meta')
@if(request()->is('/'))
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Organization','name'=>$company->company,'url'=>url('/'),'address'=>$company->address],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}</script>
@endif
<link rel="icon"  href="{{$company->favicon?asset('storage/'.$company->favicon):'/mark.svg'}}" >
@vite(['resources/css/app.css','resources/js/app.js'])</head>
@php($panel=request()->is('panel','panel/*')&&auth()->check()&&auth()->user()->role!=='Müşteri')
@php($customLinks=\App\Services\Navigation::parse($company->navigation,false))
<body>
@hasSection('access')
<header class="access-head"><div class="wrap line">@include('brand')<a href="/">← Mağazaya dön</a></div></header>
<main class="access wrap">
<aside><div><i></i><strong>{{$company->slogan}}</strong></div></aside>
<section><div>
@if($errors->any())<p class="notice" role="alert">{{$errors->first()}}</p>@endif
@if(session('ok'))<p class="notice success" role="status">{{session('ok')}}</p>@endif
@yield('content')
</div></section>
</main>
@else
@if($panel)
<div class="dashboard" x-data="{menu:window.innerWidth>=1024}" @keydown.escape.window="menu=false">
<button x-cloak x-show="menu" aria-label="Menüyü kapat" class="shade lg:hidden" @click="menu=false"></button>
@include('side')
<div class="min-w-0 grow">
<header class="bg-white flex flex-wrap gap-3 items-center border-b border-gray-200 px-5 py-3">
<button aria-label="Menü" aria-controls="side-menu" :aria-expanded="menu" class="side-toggle" @click="menu=!menu">@include('symbol',['icon'=>'list'])</button>
<a href="/" class="font-bold">Mağazaya git →</a>
<a href="/hesabim" class="ml-auto text-sm max-sm:hidden">{{auth()->user()->name}}</a>
<form class="ml-auto sm:ml-0" method="post" action="/cikis">@csrf<button>Çıkış</button></form>
</header>
@else
<div class="bg-[#17212b] text-white text-xs"><div class="wrap py-2 flex gap-6 max-sm:hidden"><span>{{$company->slogan}}</span><a class="ml-auto" href="/takip">Sipariş takibi</a><a href="/iletisim">İletişim</a>@if($company->phone)<span>{{$company->phone}}</span>@endif</div></div>
<header class="shop-head bg-white sticky top-0 z-10 border-b border-gray-200">
<div class="wrap flex items-center gap-3 py-4 flex-wrap">
<button class="phone-action md:hidden" aria-label="Menüyü aç" aria-controls="shop-menu" aria-haspopup="dialog" onclick="document.getElementById('shop-menu').showModal()">@include('symbol',['icon'=>'menu'])</button>
@include('brand')
@hasSection('store')
<form x-data="{q:'',results:[]}" @click.outside="results=[]" @keydown.escape="results=[]" class="shop-search relative grow max-md:order-last basis-1/3 max-md:basis-full" action="/katalog"><input class="grow min-w-0" type="search" aria-label="Ürün ara" placeholder="Ürün, model veya SKU ara" name="q" x-model="q" @input.debounce.300ms="let term=$event.target.value;if(term.length<2){results=[];return}fetch('/oneri?q='+encodeURIComponent(term)).then(r=>r.ok?r.json():[]).then(data=>{if(term===q)results=data})"><button aria-label="Ara"><span class="max-md:hidden">Ara</span><span class="md:hidden">@include('symbol',['icon'=>'search'])</span></button>
<div class="absolute bg-white shadow-lg w-full top-full z-20"><template x-for="item in results"><a :href="'/urun/'+item.slug" class="flex items-center gap-3 p-3 hover:bg-gray-100"><img width="48" :src="'/storage/'+item.photo" alt=""><span x-text="item.name"></span><b class="ml-auto" x-text="item.price"></b></a></template></div></form>
<a href="/liste/compare" class="phone-action ml-auto md:hidden" aria-label="Karşılaştır">@include('symbol',['icon'=>'compare'])</a>
<a href="/sepet" class="phone-action phone-cart md:ml-auto font-bold text-sm" aria-label="Sepet, {{array_sum(session('cart',[]))}} ürün">
<span class="md:hidden">@include('symbol',['icon'=>'cart'])</span>
<span class="max-md:hidden">Sepet ({{array_sum(session('cart',[]))}})</span>
@if(array_sum(session('cart',[])))<span class="cart-count md:hidden">{{array_sum(session('cart',[]))}}</span>@endif
</a>
@endif
@auth<form class="max-md:hidden" action="/cikis" method="post">@csrf<button>Çıkış</button></form>@endauth
</div>
<nav class="wrap max-md:hidden flex items-center flex-wrap gap-4 pb-3 text-sm font-bold relative" x-data="{open:false}" @keydown.escape="open=false" @click.outside="open=false">
<button @click="open=!open" :aria-expanded="open" class="py-2 px-3">☰ Kategoriler</button>
<div x-cloak x-show="open" class="absolute top-full w-full bg-white shadow-lg grid md:grid-cols-3 gap-6 p-6 max-h-[60vh] overflow-y-auto">
@foreach($menu->whereNull('parent_id') as $item)<div><a href="/kategori/{{$item->slug}}">{{$item->name}}</a>@foreach($menu->where('parent_id',$item->id) as $sub)<a class="block py-2 font-normal" href="/kategori/{{$sub->slug}}">{{$sub->name}}</a>@endforeach</div>@endforeach
@foreach($customLinks['menü']??[] as $href=>$label)<a class="block py-2" href="{{$href}}">{{$label}}</a>@endforeach
@foreach($links->where('show_menu',true) as $link)<a href="/bilgi/{{$link->slug}}">{{$link->title}}</a>@endforeach
</div>
@if(isset($customLinks['üst']))
@foreach($customLinks['üst']??[] as $href=>$label)<a class="max-md:hidden" href="{{$href}}">{{$label}}</a>@endforeach
@else
<a class="max-md:hidden"  href="/katalog">Tüm ürünler</a>
@foreach($menu->whereNull('parent_id')->take(3) as $item)<a class="max-lg:hidden" href="/kategori/{{$item->slug}}">{{$item->name}}</a>@endforeach
@endif
<a class="ml-auto" href="/liste/favorites">Favoriler</a><a href="/liste/compare">Karşılaştır</a><a href="{{auth()->check()?'/hesabim':'/giris'}}">Hesabım</a>@if(auth()->check()&&auth()->user()->role!=='Müşteri')<a href="/panel">Yönetim</a>@endif
</nav>
@include('phone-menu')
</header>
@endif
<main class="min-h-[62vh]">
@if($errors->any())<p class="wrap py-4 text-red-700">{{$errors->first()}}</p>@endif
@if(session('ok'))<p class="wrap py-4 text-green-700">{{session('ok')}}</p>@endif
@yield('content')
</main>
@if($panel)</div></div>@else
<footer id="iletisim" class="mt-16 bg-[#17212b] text-white pb-16"><div class="wrap py-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
<div>@if($company->white_logo)<img class="max-h-16" src="/storage/{{$company->white_logo}}" alt="{{$company->title}}">@else<strong class="text-xl">{{$company->title}}</strong>@endif<p class="mt-4">{{$company->footer_text?:$company->slogan}}</p>
@foreach(['instagram'=>'Instagram','linkedin'=>'LinkedIn','maps'=>'Harita'] as $key=>$label)@if($company->$key)<a class="block my-2" href="{{$company->$key}}" rel="noopener" target="_blank">{{$label}}</a>@endif @endforeach</div>
<div><h3>Ürünler</h3>
@if(isset($customLinks['ürünler']))
@foreach($customLinks['ürünler'] as $href=>$label)<a class="block mt-3" href="{{$href}}">{{$label}}</a>@endforeach
@else
@foreach($menu->whereNull('parent_id') as $item)<a class="block mt-3" href="/kategori/{{$item->slug}}">{{$item->name}}</a>@endforeach<a class="block mt-3" href="/katalog?sale=1">Kampanyalar</a>@endif</div>
<div><h3>Kurumsal</h3>@foreach($customLinks['alt']??[] as $href=>$label)<a class="block mt-3" href="{{$href}}">{{$label}}</a>@endforeach
<a class="block mt-3" href="/takip">Sipariş takibi</a>@if($links->whereNotNull('topic')->count())<a class="block mt-3" href="/rehber">Satın alma rehberleri</a>@endif
@foreach($links->where('show_footer',true)->whereNotIn('slug',App\Services\SiteContent::LEGAL) as $link)<a class="block mt-3" href="/bilgi/{{$link->slug}}">{{$link->title}}</a>@endforeach</div>
<div class="grid gap-3 content-start"><a href="/iletisim">İletişim ve destek</a><p>{{$company->address}}</p><p>{{$company->hours}}</p><p>{{$company->email}} {{$company->phone}}</p>@if($company->whatsapp)<a href="https://wa.me/{{$company->whatsapp}}">WhatsApp</a>@endif</div></div>
<nav aria-label="Politikalar ve satış koşulları" class="wrap flex flex-wrap gap-4 text-sm py-4">
@foreach($links->where('show_footer',true)->whereIn('slug',App\Services\SiteContent::LEGAL) as $link)
<a href="/bilgi/{{$link->slug}}">{{$link->title}}</a>
@endforeach
</nav>
<div class="wrap border-t border-slate-600 py-6 text-xs">© {{date('Y')}} {{$company->company}} · Vergi dairesi ve no {{$company->tax}} · MERSİS {{$company->mersis}}</div>@include('metrics')
</footer>
@if($company->whatsapp&&($company->support_mobile||$company->support_desktop))
<a @class(['fixed right-4 bottom-20 md:bottom-5 z-10 bg-green-700 text-white rounded-full px-4 py-3 font-bold text-sm','max-md:hidden'=>!$company->support_mobile,'md:hidden'=>!$company->support_desktop]) href="https://wa.me/{{$company->whatsapp}}?text={{rawurlencode($company->support_message??'')}}">WhatsApp</a>
@endif
@if($company->mobile_nav)
<nav class="mobile-bar md:hidden" aria-label="Alt menü">
@php($accountUrl=auth()->check()?'/hesabim':'/giris')
@foreach($customLinks['mobil']??['/'=>'Ana sayfa','/katalog'=>'Kategoriler','/liste/favorites'=>'Favoriler',$accountUrl=>'Hesabım','/sepet'=>'Sepet'] as $href=>$label)
<a href="{{$href}}" @if(request()->getPathInfo()===$href || ($href==='/katalog' && request()->is('kategori/*','urun/*','marka/*'))) aria-current="location" @endif>
@include('symbol',['icon'=>match($href){'/'=>'home','/katalog'=>'grid','/liste/favorites'=>'heart','/liste/compare'=>'compare','/hesabim','/giris'=>'user','/sepet'=>'cart','/iletisim'=>'chat','/takip'=>'box',default=>'file'}])
{{$label}}</a>
@endforeach
</nav>@endif
@endif
@endif
</body></html>
