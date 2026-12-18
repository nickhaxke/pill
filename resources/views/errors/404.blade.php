@php
    $statusCode = 404;
    $errorTitle = __('shms.error_404_title');
    $errorMessage = __('shms.error_404_message');
    $showSupport = false;
@endphp

@include('partials.error-shell', compact('statusCode', 'errorTitle', 'errorMessage', 'showSupport'))
