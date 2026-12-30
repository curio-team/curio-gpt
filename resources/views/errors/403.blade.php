@php
    $errorCode = '403';
    $title = __('app.errors.forbidden');
    $message = __('app.errors.forbidden_message');
    $redirectUrl = route('home');
    $redirectLabel = __('app.errors.go_back_home');
@endphp
@include('errors.error')
