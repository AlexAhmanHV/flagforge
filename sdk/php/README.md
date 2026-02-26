# FlagForge PHP SDK (Local Cache + Polling)

```php
require __DIR__.'/FlagForgeClient.php';

use FlagForge\SDK\FlagForgeClient;

$client = new FlagForgeClient(
    'http://127.0.0.1:8000',
    'ff_your_api_key',
    'prod',
    30 // poll interval seconds
);

// Real-time evaluate
$results = $client->evaluate('user-123', ['new_checkout'], [
    'country' => 'SE',
    'device' => 'ios',
    'app_version' => '2.4.1',
]);

// Cached/polled config evaluate payload for this user
$allFlags = $client->getFlagsWithPolling('user-123', [
    'country' => 'SE',
]);
```
