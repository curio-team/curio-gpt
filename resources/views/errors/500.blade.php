@php
    $errorCode = '500';
    $title = __('app.errors.something_wrong');
    $message = __('app.errors.unexpected_error');
    $redirectUrl = route('home');
    $redirectLabel = __('app.errors.go_back_home');
    // The navigation loads the user from the database, which may be what is unavailable.
    $showNavigation = false;
@endphp
@include('errors.error')
