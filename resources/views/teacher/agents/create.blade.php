@extends('layouts.app')

@section('title', __('app.teacher.agents.create.title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page width="max-w-3xl" :heading="__('app.teacher.agents.create.title')" :back="route('teacher.agents.index')"
        :back-label="__('app.teacher.agents.create.back')">
        <form method="POST" action="{{ route('teacher.agents.store') }}" enctype="multipart/form-data">
            @csrf
            @include('teacher.agents.form')

            <div class="border-t border-line pt-6">
                <x-button type="submit">{{ __('app.teacher.agents.create.submit') }}</x-button>
            </div>
        </form>
    </x-page>
@endsection
