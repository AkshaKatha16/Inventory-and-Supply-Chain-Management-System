<section class="stat-grid" aria-label="Summary">
    @foreach ($cards as $card)
        <article class="stat-card">
            <p>{{ $card['label'] }}</p>
            <strong>{{ $card['value'] }}</strong>
        </article>
    @endforeach
</section>
