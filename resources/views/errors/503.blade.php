@php
    $statusCode = 503;
    $errorTitle = __('shms.error_503_title');
    $errorMessage = __('shms.error_503_message');
    $showSupport = true;
@endphp

@include('partials.error-shell', compact('statusCode', 'errorTitle', 'errorMessage', 'showSupport'))
