@if (session('status'))
    <div class="alert-success"><x-icon name="check" class="h-5 w-5 shrink-0 mt-px" /><span>{{ session('status') }}</span></div>
@endif
@if (session('warning'))
    <div class="alert-warning"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span>{{ session('warning') }}</span></div>
@endif
@if (session('error'))
    <div class="alert-error"><x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" /><span>{{ session('error') }}</span></div>
@endif
@if ($errors->any())
    <div class="alert-error">
        <x-icon name="alert" class="h-5 w-5 shrink-0 mt-px" />
        <div class="space-y-0.5">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
