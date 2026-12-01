{{--
    The signed-in person's two-step verification. Expects $managedExternally (with $idpUrl when true); otherwise
    $enabled and $routes, plus $setup when off, or $remaining and $mayDisable when on.
--}}
@if ($managedExternally)
    <div class="sgh-card max-w-2xl">
        <div class="sgh-card-body flex flex-col items-start gap-4">
            <div class="flex items-center gap-2">
                <x-tabler-shield-check-filled class="size-5 text-primary" />
                <h3 class="text-base font-semibold text-foreground">{{ __('two_step.managed_externally_title') }}</h3>
            </div>
            <p class="text-sm text-muted-foreground">{{ __('two_step.managed_externally') }}</p>
            @if ($idpUrl)
                <a href="{{ $idpUrl }}" target="_blank" rel="noopener noreferrer" class="sgh-btn sgh-btn-primary">
                    {{ __('two_step.go_to_sso_account') }}
                </a>
            @endif
        </div>
    </div>
@elseif (! $enabled)
    <div class="sgh-card max-w-2xl">
        <div class="sgh-card-body flex flex-col gap-5">
            <div>
                <h2 class="text-lg font-medium text-foreground">{{ __('two_step.setup_title') }}</h2>
                <p class="mt-1 text-sm text-muted-foreground">{{ __('two_step.setup_intro') }}</p>
            </div>

            <ol class="flex list-inside list-decimal flex-col gap-4 text-sm text-muted-foreground">
                <li>
                    {{ __('two_step.setup_scan') }}
                    <div class="mt-3 block w-fit rounded-md bg-white p-2">{!! $setup['qrSvg'] !!}</div>
                    <p class="mt-2">
                        {{ __('two_step.setup_cant_scan') }}
                        <code class="break-all font-mono tracking-wider text-foreground">{{ trim(chunk_split($setup['secret'], 4, ' ')) }}</code>
                    </p>
                </li>
                <li>
                    {{ __('two_step.setup_enter_code') }}
                    <form action="{{ route($routes . '.confirm') }}" method="POST" class="mt-3 flex flex-wrap items-start gap-3">
                        @csrf
                        <div>
                            <input
                                class="sgh-input w-40 tracking-widest"
                                name="code"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9 ]*"
                                maxlength="7"
                                autocomplete="one-time-code"
                                aria-label="{{ __('two_step.code_label') }}"
                                required
                            />
                            @error('code')
                                <p class="mt-1 text-sm text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                        <button class="sgh-btn sgh-btn-primary" type="submit">{{ __('two_step.turn_on') }}</button>
                    </form>
                </li>
            </ol>
        </div>
    </div>
@else
    <div class="sgh-card max-w-2xl">
        <div class="sgh-card-body flex flex-col gap-5">
            <div>
                <h2 class="text-lg font-medium text-foreground">{{ __('two_step.on_title') }}</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ trans_choice('two_step.on_body', $remaining, ['count' => $remaining]) }}
                </p>
            </div>

            @error('code')
                <div class="sgh-alert sgh-alert-danger" role="alert">
                    <x-tabler-info-circle-filled class="size-4 shrink-0" />
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <form action="{{ route($routes . '.regenerate') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex flex-col gap-1">
                    <label class="sgh-label" for="regenerate_code">{{ __('two_step.current_code_label') }}</label>
                    <input class="sgh-input w-40 tracking-widest" id="regenerate_code" name="code" type="text" maxlength="9" autocomplete="one-time-code" required />
                </div>
                <button class="sgh-btn sgh-btn-outline" type="submit">{{ __('two_step.new_codes') }}</button>
            </form>
            <p class="-mt-2 text-xs text-muted-foreground">{{ __('two_step.new_codes_hint') }}</p>

            @if ($mayDisable)
                <form action="{{ route($routes . '.disable') }}" method="POST" class="flex flex-wrap items-end gap-3 border-t border-border pt-5">
                    @csrf
                    @method('DELETE')
                    <div class="flex flex-col gap-1">
                        <label class="sgh-label" for="disable_code">{{ __('two_step.current_code_label') }}</label>
                        <input class="sgh-input w-40 tracking-widest" id="disable_code" name="code" type="text" maxlength="9" autocomplete="one-time-code" required />
                    </div>
                    <button class="sgh-btn sgh-btn-outline text-destructive" type="submit">{{ __('two_step.turn_off') }}</button>
                </form>
            @else
                <p class="border-t border-border pt-5 text-sm text-muted-foreground">{{ __('two_step.required_cannot_disable') }}</p>
            @endif
        </div>
    </div>
@endif
