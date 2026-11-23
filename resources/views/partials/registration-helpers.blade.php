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
