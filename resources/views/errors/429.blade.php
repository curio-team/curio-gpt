@php
    $errorCode = '429';
    $title = __('app.errors.too_many_requests');
    $message = __('app.errors.too_many_requests_message');
    $redirectUrl = route('home');
    $redirectLabel = __('app.errors.go_back_home');
@endphp
@include('errors.error')
