<?php

declare(strict_types=1);

namespace App\Providers;

use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;
use Spatie\LaravelTypeScriptTransformer\TypeScriptTransformerApplicationServiceProvider;
use Spatie\TypeScriptTransformer\Transformers\EnumTransformer;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfigFactory;
use Spatie\TypeScriptTransformer\Writers\FlatModuleWriter;

/**
 * Writes TypeScript types for the props of the Inertia pages (the laravel-data classes in app/Http/Inertia/Data) to
 * resources/js/generated/data.ts: `php artisan typescript:transform`, which `npm run types` runs. The tenant enums
 * those props use become string unions there too.
 *
 * The package is a dev dependency, so AppServiceProvider registers this only where it is installed.
 */
final class TypeScriptTransformerServiceProvider extends TypeScriptTransformerApplicationServiceProvider
{
    protected function configure(TypeScriptTransformerConfigFactory $config): void
    {
        $config
            ->extension(new LaravelDataTypeScriptTransformerExtension())
            ->transformer(new EnumTransformer())
            ->transformDirectories(app_path('Http/Inertia/Data'), app_path('Enums/Tenant'))
            ->writer(new FlatModuleWriter('data.ts'));
    }
}
