<div class="empty">
    <div class="glyph"><i class="bi bi-{{ $icon ?? 'inbox' }}"></i></div>
    <h3>{{ $title }}</h3>
    @isset($text)<p>{{ $text }}</p>@endisset
    @isset($action){!! $action !!}@endisset
</div>
