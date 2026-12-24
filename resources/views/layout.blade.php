<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title',$company->title) | {{$company->title}}</title>
<link rel="icon" href="/mark.svg">
@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<div class="bg-[#17212b] text-white text-xs"><div class="wrap py-2 flex gap-6"><span>Endüstrinin Gücüne Güç Katıyoruz.</span><a class="ml-auto" href="/takip">Sipariş takibi</a><a href="#iletisim">İletişim</a>@if($company->phone)<span>{{$company->phone}}</span>@endif</div></div>
<header class="bg-white sticky top-0 z-10 border-b border-gray-200"><div class="wrap flex items-center gap-5 py-4 flex-wrap">
<a href="/" class="flex gap-2 items-center"><img width="44" src="/mark.svg" alt=""><b class="text-xl font-extrabold uppercase tracking-tight">{{$company->title}}</b></a>
@hasSection('store')
<form class="grow max-md:order-last basis-1/3 max-md:basis-full" action="/katalog"><input class="grow min-w-0" type="search" placeholder="Ürün, model veya SKU ara" name="q"><button>Ara</button></form>
<a href="/sepet" class="ml-auto font-bold">Sepet ({{array_sum(session('cart',[]))}})</a>
@endif
@auth<form action="/cikis" method="post">@csrf<button>Çıkış</button></form>@endauth
</div><nav class="wrap flex flex-wrap gap-4 pb-3 text-sm font-bold"><a href="/katalog">Katalog</a><a href="/liste/favorites">Favoriler</a><a href="/liste/compare">Karşılaştır</a><a class="ml-auto" href="{{auth()->check()?'/hesabim':'/giris'}}">Hesabım</a>@if(auth()->check()&&auth()->user()->role!=='Müşteri')<a href="/panel">Yönetim</a>@endif</nav></header>
<main class="min-h-[62vh]">
@if($errors->any())<p class="wrap py-4 text-red-700">{{$errors->first()}}</p>@endif
@if(session('ok'))<p class="wrap py-4 text-green-700">{{session('ok')}}</p>@endif
@yield('content')
</main>
<nav class="wrap flex gap-4 flex-wrap py-5">@foreach($links as $link)<a href="/bilgi/{{$link->slug}}">{{$link->title}}</a>@endforeach</nav>
<footer id="iletisim" class="mt-16 bg-[#17212b] text-white"><div class="wrap py-12 grid md:grid-cols-2 gap-6"><div><strong>{{$company->company}}</strong><p>{{$company->address}}</p><p>{{$company->email}} {{$company->phone}}</p></div><div>Vergi dairesi ve no · {{$company->tax}}<br>MERSİS · {{$company->mersis}}
@if($company->whatsapp)<br><a href="https://wa.me/{{$company->whatsapp}}">WhatsApp</a>@endif</div></div></footer></body></html>
