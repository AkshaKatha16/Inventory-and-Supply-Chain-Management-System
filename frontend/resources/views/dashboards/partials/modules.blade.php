<section class="module-grid" aria-label="Modules">
    @foreach ($navigation['sections'] as $section)
        <article class="module-card" id="{{ $section['id'] }}">
            <h2>{{ $section['label'] }}</h2>
            <p>{{ $section['text'] }}</p>
            <span>Template for a later sprint</span>
        </article>
    @endforeach
</section>
