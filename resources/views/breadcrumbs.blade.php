@php
$crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Ana sayfa','item'=>url('/')]];
foreach($trail as $name=>$link){
    $crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>(string)$name,'item'=>$link];
}
@endphp
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbs],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}</script>
