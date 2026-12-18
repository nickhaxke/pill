@php
    $statusCode = 419;
    $errorTitle = __('shms.error_419_title');
    $errorMessage = __('shms.error_419_message');
    $showSupport = false;
@endphp

@include('partials.error-shell', compact('statusCode', 'errorTitle', 'errorMessage', 'showSupport'))
