@php($shareDescription = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish((string) $story->synopsis), 200))
<meta name="description" content="{{ $shareDescription }}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="GOBIO Story">
<meta property="og:title" content="{{ $shareTitle }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ $shareUrl }}">
<meta property="og:image" content="{{ $story->coverImageUrl() ?? asset('images/gobio-share.png') }}">
<meta name="twitter:card" content="summary_large_image">
