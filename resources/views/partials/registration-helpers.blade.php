{{-- Registration forms (buyer + seller): upload messages for image-compress.js,
     the photos kept from a failed attempt (App\Support\RegistrationUploads →
     resources/js/registration-restore.js), and the matching notices.
     $form = 'buyer' | 'seller'. --}}
@php
    $restoreFiles = \App\Support\RegistrationUploads::forPage(request(), $form);
    $uploadText = [
        'too_large' => __('auth.upload_too_large_file'),
        'heic' => __('auth.upload_heic'),
        'wait' => __('auth.upload_wait'),
    ];
    $restoreData = $restoreFiles
        ? ['files' => $restoreFiles, 'livenessResult' => old('liveness_result') ?: \App\Support\RegistrationUploads::livenessResult(request(), $form)]
        : null;
@endphp
<script>
    window.smUploadText = @json($uploadText);
    @if($restoreData)
        window.smRegistrationRestore = @json($restoreData);
    @endif
</script>

@if(request('upload') === 'too_large')
    <x-ui.flash type="error" class="mb-5" data-upload-too-large>{{ __('auth.upload_form_too_large') }}</x-ui.flash>
@endif
@if($restoreFiles)
    <x-ui.flash type="info" class="mb-5" data-restored-note hidden>{{ __('auth.restored_note') }}</x-ui.flash>
@endif

{{-- Details another account already uses (WebAuthController::registrationFailed → registration_taken). --}}
@if($takenList = session('registration_taken'))
    <div data-taken-note role="alert" class="mb-5 rounded-2xl border border-danger-200 bg-danger-50 p-4">
        <p class="flex items-center gap-2 text-sm font-bold text-danger-800">
            <span aria-hidden="true">⚠️</span> {{ __('auth.taken_title') }}
        </p>
        <ul class="mt-3 space-y-2">
            @foreach($takenList as $item)
                <li class="rounded-xl bg-white border border-danger-100 px-3 py-2">
                    <span class="block text-[11px] font-semibold uppercase tracking-wide text-danger-700">{{ $item['label'] }}</span>
                    <span class="block text-sm font-semibold text-stone-900 break-all">{{ $item['value'] }}</span>
                    <span class="block text-[11px] text-stone-500">{{ __('auth.taken_used') }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-danger-800 leading-relaxed">{{ __('auth.taken_hint') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl bg-stone-900 text-white text-sm font-semibold hover:bg-stone-800 transition-colors">{{ __('auth.taken_login') }}</a>
            <a href="{{ route('password.forgot') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 rounded-xl border border-stone-300 bg-white text-sm font-semibold text-stone-700 hover:bg-stone-50 transition-colors">{{ __('auth.taken_forgot') }}</a>
        </div>
    </div>
@endif

{{-- Progress screen while the form is sent (resources/js/registration-submit.js). --}}
@php
    $submitText = collect(['preparing', 'uploading', 'checking', 'created', 'opening', 'fix', 'error', 'offline'])
        ->mapWithKeys(fn ($k) => [$k => __('auth.submit_' . $k)])->all()
        + ['taken_used' => __('auth.taken_used'), 'not_yet' => __('auth.submit_not_yet'), 'not_yet_sub' => __('auth.submit_not_yet_sub'),
           'title' => __('auth.submit_title'), 'keep_open' => __('auth.submit_keep_open')];
    $checkUrl = route('register.check');
@endphp
<script>
    window.smRegisterText = @json($submitText);
    window.smRegisterCheckUrl = @json($checkUrl);
</script>
<div data-register-progress hidden role="dialog" aria-modal="true" aria-labelledby="register-progress-title"
     class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center bg-stone-900/60 backdrop-blur-sm p-0 sm:p-4">
    <div class="w-full sm:max-w-sm bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))]">
        <div class="flex items-center gap-3">
            <span data-progress-icon class="w-12 h-12 rounded-full bg-brand-100 text-brand-600 flex items-center justify-center shrink-0" aria-hidden="true">
                <span class="w-6 h-6 rounded-full border-[3px] border-current border-t-transparent animate-spin"></span>
            </span>
            <div class="min-w-0">
                <h2 id="register-progress-title" data-progress-heading class="text-base font-bold text-stone-900">{{ __('auth.submit_title') }}</h2>
                <p data-progress-sub class="text-xs text-stone-500">{{ __('auth.submit_keep_open') }}</p>
            </div>
        </div>

        <ol class="mt-5 space-y-3 text-sm" aria-live="polite">
            @foreach(['upload' => 'uploading', 'check' => 'checking', 'done' => 'created'] as $step => $key)
                <li data-progress-step="{{ $step }}" data-state="pending" class="flex items-center gap-3 text-stone-400 data-[state=active]:text-stone-900 data-[state=active]:font-semibold data-[state=done]:text-success-700">
                    <span class="w-6 h-6 rounded-full border-2 border-current flex items-center justify-center text-[11px] font-bold shrink-0" data-step-dot>{{ $loop->iteration }}</span>
                    <span class="flex-1" data-step-label>{{ __('auth.submit_' . $key) }}</span>
                    @if($step === 'upload')<span data-progress-percent class="tabular-nums text-xs"></span>@endif
                </li>
            @endforeach
        </ol>

        <div class="mt-4 h-2 rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
            <div data-progress-bar class="h-full w-0 rounded-full bg-brand-500 transition-[width] duration-200"></div>
        </div>

        <p data-progress-message class="mt-4 text-sm text-stone-600" hidden></p>

        {{-- Details another account already uses: shown here, with what to do next. --}}
        <div data-progress-taken class="mt-4" hidden>
            <p class="text-sm font-bold text-danger-800">{{ __('auth.taken_title') }}</p>
            <ul data-taken-list class="mt-2 space-y-2 max-h-56 overflow-y-auto"></ul>
            <p class="mt-2 text-xs text-stone-600 leading-relaxed">{{ __('auth.taken_hint') }}</p>
            <div class="mt-4 flex flex-col gap-2">
                <button type="button" data-taken-fix class="min-h-[44px] rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">{{ __('auth.taken_fix') }}</button>
                <a href="{{ route('login') }}" data-taken-login class="inline-flex items-center justify-center min-h-[44px] rounded-xl border border-stone-300 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition-colors">{{ __('auth.taken_login') }}</a>
            </div>
        </div>
        <div data-progress-actions class="mt-4 flex gap-2" hidden>
            <button type="button" data-progress-retry class="flex-1 min-h-[44px] rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">{{ __('auth.submit_retry') }}</button>
            <button type="button" data-progress-close class="flex-1 min-h-[44px] rounded-xl border border-stone-300 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition-colors">{{ __('auth.submit_close') }}</button>
        </div>
    </div>
</div>
