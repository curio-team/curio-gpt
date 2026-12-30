@extends('layouts.app')

@section('title', __('privacy.title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page :heading="__('privacy.title')" width="max-w-3xl">
        <div class="prose-chat">
            {!! Str::markdown(__('privacy.body')) !!}
        </div>
    </x-page>
@endsection
