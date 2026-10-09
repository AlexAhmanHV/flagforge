@props(['summary' => 'Show JSON', 'data' => null])

<details {{ $attributes->merge(['class' => 'code-block']) }}>
    <summary>{{ $summary }}</summary>
    <pre>{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
</details>
