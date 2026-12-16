@props(['exception'])

@php
    $statusCode = 403;
    $errorTitle = __('shms.error_403_title');
    $errorMessage = __('shms.error_403_message');
@endphp

@include('partials.error-shell', [
    'statusCode' => $statusCode,
    'errorTitle' => $errorTitle,
    'errorMessage' => $errorMessage,
    'showSupport' => false,
])
