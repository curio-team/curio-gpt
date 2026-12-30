@php
    $errorCode = '419';
    $title = __('app.errors.page_expired');
    $message = __('app.errors.page_expired_message');
    $redirectUrl = route('home');
    $redirectLabel = __('app.errors.go_back_home');
@endphp
@include('errors.error')
