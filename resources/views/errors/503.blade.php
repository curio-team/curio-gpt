@php
    $errorCode = '503';
    $title = __('app.errors.service_unavailable');
    $message = __('app.errors.service_unavailable_message');
    $redirectUrl = route('home');
    $redirectLabel = __('app.errors.try_again');
    // The navigation loads the user from the database, which may be what is unavailable.
    $showNavigation = false;
@endphp
@include('errors.error')
