<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Trusted proxies
|--------------------------------------------------------------------------
|
| The proxies whose X-Forwarded-* headers are believed (see bootstrap/app.php), as comma-separated addresses or ranges.
| None by default: a client's own X-Forwarded-For would otherwise set the address that rate limits count by.
|
*/

return [

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
