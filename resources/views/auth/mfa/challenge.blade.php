{{-- The code step of a password sign-in. Expects $verifyRoute and $cancelRoute; $lostAccessHint, if given, tells someone
     with neither their phone nor a recovery code whom to ask, under the recovery code field. --}}
<div x-data="{ recovery: {{ old('recovery_code') ? 'true' : 'false' }} }">
    <h1 class="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{{ __('two_step.title') }}</h1>
    <p class="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">
        <span x-show="! recovery">{{ __('two_step.challenge_intro') }}</span>
        <span x-show="recovery" x-cloak>{{ __('two_step.challenge_intro_recovery') }}</span>
    </p>

    @if (session('success'))
        <div class="sgh-alert sgh-alert-success mb-5" role="status">
            <x-tabler-circle-check-filled class="size-4 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="sgh-alert sgh-alert-danger mb-5" role="alert">
            <x-tabler-info-circle-filled class="size-4 shrink-0" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route($verifyRoute) }}" class="flex flex-col gap-5" method="POST">
        @csrf

        <div class="flex flex-col gap-1" x-show="! recovery">
            <label class="sgh-label" for="code">{{ __('two_step.code_label') }}</label>
            <input
                class="sgh-input tracking-widest"
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                pattern="[0-9 ]*"
                maxlength="7"
                autocomplete="one-time-code"
                autofocus
                x-bind:disabled="recovery"
            />
        </div>

        <div class="flex flex-col gap-1" x-show="recovery" x-cloak>
            <label class="sgh-label" for="recovery_code">{{ __('two_step.recovery_code_label') }}</label>
            <input
                class="sgh-input uppercase tracking-widest"
                id="recovery_code"
                name="recovery_code"
                type="text"
                autocomplete="off"
                placeholder="XXXX-XXXX"
                value="{{ old('recovery_code') }}"
                x-bind:disabled="! recovery"
            />
            <span class="text-xs text-muted-foreground">{{ __('two_step.recovery_code_once') }}</span>
        </div>

        <button class="sgh-btn sgh-btn-primary flex justify-center" type="submit">{{ __('two_step.verify') }}</button>
    </form>

    <div class="mt-5 flex items-center justify-between text-sm">
        <button type="button" class="sgh-link" x-on:click="recovery = ! recovery">
            <span x-show="! recovery">{{ __('two_step.use_recovery_code') }}</span>
            <span x-show="recovery" x-cloak>{{ __('two_step.use_app_code') }}</span>
        </button>
        <form action="{{ route($cancelRoute) }}" method="POST">
            @csrf
            <button type="submit" class="text-muted-foreground underline">{{ __('two_step.cancel') }}</button>
        </form>
    </div>

    @isset($lostAccessHint)
        <p class="mt-6 border-t border-border pt-5 text-sm text-muted-foreground" x-show="recovery" x-cloak>{{ $lostAccessHint }}</p>
    @endisset
</div>
