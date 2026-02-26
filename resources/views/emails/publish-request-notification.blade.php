<x-mail::message>
# {{ $headline }}

{{ $body }}

@if($actionUrl && $actionText)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endif

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
