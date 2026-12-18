@php
    $statusCode = 403;
    $errorTitle = __('shms.error_403_title');
    $errorMessage = __('shms.error_403_message');
    $showSupport = true;
@endphp

@include('partials.error-shell', compact('statusCode', 'errorTitle', 'errorMessage', 'showSupport'))
