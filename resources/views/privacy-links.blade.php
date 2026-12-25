@php($notices=DB::table('pages')->where('published',true)->whereIn('slug',['kvkk','gizlilik','kullanim'])->orderBy('id')->get(['slug','title']))
@if($notices->isNotEmpty())
<nav class="flex flex-wrap gap-3 text-sm my-3 md:col-span-2" aria-label="Bilgilendirme">
@foreach($notices as $notice)<a class="underline" target="_blank" rel="noopener" href="/bilgi/{{$notice->slug}}">{{$notice->title}}</a>@endforeach
</nav>
@endif
