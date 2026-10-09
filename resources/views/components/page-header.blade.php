@props(['title', 'description' => null, 'breadcrumbs' => []])

<header {{ $attributes->merge(['class' => 'page-header']) }}>
    <div class="page-header-text">
        @if(count($breadcrumbs))
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                @foreach($breadcrumbs as $label => $url)
                    @if($url)
                        <a href="{{ $url }}">{{ $label }}</a>
                    @else
                        <span aria-current="page">{{ $label }}</span>
                    @endif
                    @unless($loop->last)<span class="breadcrumb-sep" aria-hidden="true">/</span>@endunless
                @endforeach
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if($description)
            <p class="page-description">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>
    @isset($actions)
        <div class="page-actions">{{ $actions }}</div>
    @endisset
</header>
