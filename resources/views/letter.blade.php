<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f4f6f8;color:#17212b;font:16px/1.6 Arial,sans-serif">
<div style="max-width:580px;margin:24px auto;background:white;padding:24px;border-top:5px solid #f97316">
@if($company->logo)<img width="160" alt="{{$company->title}}" src="{{asset('storage/'.$company->logo)}}">@else<strong>{{$company->title}}</strong>@endif
<h2>{{$subject}}</h2><p style="overflow-wrap:anywhere">{!! nl2br(e($body)) !!}</p>
@if($url)<a style="display:inline-block;padding:12px 24px;background:#17212b;color:white" href="{{$url}}">Bağlantıyı aç</a>@endif
@if($preferences)<p><a href="{{url('/hesabim')}}">İletişim tercihlerini değiştir</a></p>@endif
<p style="color:#64748b;font-size:13px">{{$company->company}} · {{$company->address}}</p></div></body></html>
