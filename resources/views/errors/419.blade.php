@props(['exception'])

@php
    $statusCode = 419;
    $errorTitle = __('shms.error_419_title');
    $errorMessage = __('shms.error_419_message');
@endphp

@include('partials.error-shell', [
    'statusCode' => $statusCode,
    'errorTitle' => $errorTitle,
    'errorMessage' => $errorMessage,
    'showSupport' => false,
])
