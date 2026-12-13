<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
    <channel>
        <title>{{ config('app.name') }}</title>
        <link>{{ route('home') }}</link>
        <description>Productos activos disponibles en {{ config('app.name') }}</description>
        @foreach ($products as $product)
        @php($image = $product->url_imagen_principal)
        <item>
            <g:id>{{ $product->id }}</g:id>
            <g:title>{{ trim(($product->marca ? $product->marca . ' ' : '') . $product->nombre) }}</g:title>
            <g:description>
                {{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->descripcion)), 5000, '') }}
            </g:description>
            <g:link>{{ route('catalog.show', $product) }}</g:link>
            @if ($image)
            <g:image_link>{{ $image }}</g:image_link>@endif
            <g:availability>{{ (int) ($product->existencias_disponibles ?? 0) > 0 ? 'in_stock' : 'out_of_stock' }}
            </g:availability>
            <g:condition>new</g:condition>
            <g:price>{{ $product->effective_price }} PEN</g:price>
        </item>
        @endforeach
    </channel>
</rss>