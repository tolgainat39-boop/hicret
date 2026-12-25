<nav class="task-tabs" aria-label="Bölümler">
@foreach($tabs as $key=>$name)
<a href="{{url()->current()}}?bolum={{$key}}" @if($active===$key) aria-current="page" @endif>{{$name}}</a>
@endforeach
</nav>
