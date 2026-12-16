@props(['exception'])

@php
    $statusCode = 500;
    $errorTitle = __('shms.error_500_title');
    $errorMessage = __('shms.error_500_message');
@endphp

@include('partials.error-shell', [
    'statusCode' => $statusCode,
    'errorTitle' => $errorTitle,
    'errorMessage' => $errorMessage,
    'showSupport' => false,
])
