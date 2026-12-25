@php
$listing=request()->is('kategori/*','marka/*','katalog','rehber');
$number=$listing?max(1,request()->integer('page')):1;
$indexable=request()->is('/','urun/*','bilgi/*','iletisim') || ($listing && (!request()->getQueryString() || preg_match('~^page=[1-9][0-9]*$~D', request()->getQueryString())));
$canonical=url()->current().($number>1?'?page='.$number:'');
$title=html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5,'UTF-8');
$description=html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES | ENT_HTML5,'UTF-8');
if(request()->is('/')){
    $title=(string) ($company->home_title ?: 'Jeneratör, Hava Kompresörü ve Endüstriyel Ekipman');
    $description=(string) ($company->home_meta ?: 'Dizel ve benzinli jeneratörler, vidalı ve pistonlu hava kompresörleri. Modelleri, fiyatları ve teknik özellikleri karşılaştırın, işletmeniz için teklif alın.');
}
if($number>1) $title.=' · Sayfa '.$number;
@endphp
<title>@if($title){{$title}} | @endif{{$company->title}}</title>
@if($description)<meta name="description" content="{{$description}}">@endif
@if($indexable)
<link rel="canonical" href="{{$canonical}}">
<meta property="og:locale" content="tr_TR">
<meta property="og:url" content="{{$canonical}}">
<meta property="og:site_name" content="{{$company->title}}">
<meta property="og:title" content="{{$title}}">
<meta property="og:type" content="{{request()->is('urun/*')?'product':'website'}}">
<meta property="og:description" content="{{$description}}">
<meta property="og:image" content="{{request()->is('urun/*') && $p->photo?asset('storage/'.$p->photo):asset('industrial.webp')}}">
@else<meta name="robots" content="noindex,follow">@endif
