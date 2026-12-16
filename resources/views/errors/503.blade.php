@props(['exception'])

@php
    $statusCode = 503;
    $errorTitle = __('shms.error');
    $errorMessage = __('shms.error_500_message');
    $showSupport = true;
@endphp

@include('partials.error-shell', [
    'statusCode' => $statusCode,
    'errorTitle' => $errorTitle,
    'errorMessage' => $errorMessage,
    'showSupport' => $showSupport,
])
