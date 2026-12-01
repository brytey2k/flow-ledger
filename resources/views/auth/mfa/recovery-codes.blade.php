{{-- New recovery codes, shown once. Expects $codes and $home. --}}
<div class="sgh-card max-w-2xl">
    <div class="sgh-card-body flex flex-col gap-5">
        <div>
            <h2 class="text-lg font-medium text-foreground">{{ __('two_step.save_codes_title') }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">{{ __('two_step.save_codes_body') }}</p>
        </div>

        <ul class="grid max-w-sm grid-cols-2 gap-2 font-mono text-base tracking-wider">
            @foreach ($codes as $code)
                <li class="rounded bg-muted px-3 py-1.5 text-center">{{ $code }}</li>
            @endforeach
        </ul>

        <div>
            <a class="sgh-btn sgh-btn-primary" href="{{ $home }}">{{ __('two_step.codes_saved') }}</a>
        </div>
    </div>
</div>
