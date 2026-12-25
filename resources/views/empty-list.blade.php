<section class="empty collection-empty">
    <span class="stamp">@include('symbol', ['icon' => $icon])</span>
    <h2>{{ $title }}</h2>
    <p>{{ $hint }}</p>
    <a href="/katalog" class="btn catalog-action">
        {{ $action }} @include('symbol', ['icon' => 'arrow'])
    </a>
</section>
