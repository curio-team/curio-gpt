@extends('layouts.app')

@section('title', __('app.teacher.agents.edit.title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page width="max-w-3xl" :heading="$agent->name" :back="route('teacher.agents.index')"
        :back-label="__('app.teacher.agents.edit.back')">
        <form method="POST" action="{{ route('teacher.agents.update', $agent) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('teacher.agents.form')

            <div class="border-t border-line pt-6">
                <x-button type="submit">{{ __('app.teacher.agents.edit.submit') }}</x-button>
            </div>
        </form>
    </x-page>
@endsection

{{-- Forms cannot be nested, so the attachment controls in the form refer to these by id. --}}
@push('scripts')
    <form id="agent-attachments-upload" method="POST" action="{{ route('teacher.agents.attachments.store', $agent) }}"
        enctype="multipart/form-data" class="hidden">
        @csrf
    </form>
    @foreach ($agent->attachments ?? [] as $attachment)
        <form id="agent-attachment-delete-{{ $attachment['id'] ?? '' }}" method="POST"
            action="{{ route('teacher.agents.attachments.destroy', [$agent, $attachment['id'] ?? '']) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
@endpush
