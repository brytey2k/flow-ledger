<?php

declare(strict_types=1);

namespace App\Http\Inertia;

use Illuminate\Support\Arr;
use Illuminate\Support\ViewErrorBag;

/**
 * Every validation message the last request left in the session for some fields. Inertia's shared `errors` prop keeps
 * only the first message per field, which hides the rest when one field can break several rules at once.
 */
final class SessionErrors
{
    /**
     * @param string ...$keys field names, with `*` wildcards as MessageBag::get() takes them (e.g. "owners.*")
     *
     * @return list<string> without repeats, in the order the keys are given
     */
    public static function for(string ...$keys): array
    {
        $errors = session('errors');
        if (! $errors instanceof ViewErrorBag) {
            return [];
        }

        $bag = $errors->getBag('default');
        $messages = [];
        foreach ($keys as $key) {
            foreach (Arr::flatten($bag->get($key)) as $message) {
                if (is_string($message)) {
                    $messages[] = $message;
                }
            }
        }

        return array_values(array_unique($messages));
    }
}
