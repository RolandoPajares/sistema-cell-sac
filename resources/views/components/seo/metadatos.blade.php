@props(['metadata', 'indexable' => true, 'follow' => false])

<meta name="description" content="{{ $metadata['description'] }}">
<meta name="robots" content="{{ $indexable ? 'index,follow' : ($follow ? 'noindex,follow' : 'noindex,nofollow') }}">
<link rel="canonical" href="{{ $metadata['canonical'] }}">
<meta property="og:type" content="{{ $metadata['type'] }}">
<meta property="og:title" content="{{ $metadata['title'] }}">
<meta property="og:description" content="{{ $metadata['description'] }}">
<meta property="og:url" content="{{ $metadata['canonical'] }}">
@if($metadata['image'])
    <meta property="og:image" content="{{ $metadata['image'] }}">
@endif
<meta name="twitter:card" content="{{ $metadata['image'] ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $metadata['title'] }}">
<meta name="twitter:description" content="{{ $metadata['description'] }}">
@if($metadata['image'])
    <meta name="twitter:image" content="{{ $metadata['image'] }}">
@endif
