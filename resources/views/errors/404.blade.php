@props(['exception'])

@php
    $statusCode = 404;
    $errorTitle = __('shms.error_404_title');
    $errorMessage = __('shms.error_404_message');
@endphp

@include('partials.error-shell', [
    'statusCode' => $statusCode,
    'errorTitle' => $errorTitle,
    'errorMessage' => $errorMessage,
    'showSupport' => false,
])
