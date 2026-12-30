@php
    $errorCode = '401';
    $title = __('app.errors.unauthorized');
    $message = __('app.errors.unauthorized_message');
    $redirectUrl = route('login');
    $redirectLabel = __('app.nav.log_in');
@endphp
@include('errors.error')
