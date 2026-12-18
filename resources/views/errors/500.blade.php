@php
    $statusCode = 500;
    $errorTitle = __('shms.error_500_title');
    $errorMessage = __('shms.error_500_message');
    $showSupport = true;
@endphp

@include('partials.error-shell', compact('statusCode', 'errorTitle', 'errorMessage', 'showSupport'))
