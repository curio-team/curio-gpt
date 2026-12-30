@extends('layouts.app')

@section('title', __('app.teacher.chats.title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page :heading="__('app.teacher.chats.title')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('teacher.usage.index')">{{ __('app.teacher.chats.view_usage') }}</x-button>
        </x-slot:actions>

        <form method="GET" action="{{ route('teacher.chats.index') }}" role="search" class="mb-6">
            <label for="q" class="mb-1.5 block text-[15px] text-muted">{{ __('app.teacher.chats.search_label') }}</label>
            <div class="flex flex-wrap items-center gap-2">
                <x-input type="search" name="q" :value="$search" class="max-w-110 min-w-0 flex-1 basis-40" />
                <x-button variant="secondary" type="submit">{{ __('app.teacher.chats.search') }}</x-button>
                @if ($search !== '')
                    <x-button variant="quiet" :href="route('teacher.chats.index')">{{ __('app.teacher.chats.clear_search') }}</x-button>
                @endif
            </div>
        </form>

        @if ($conversations->isEmpty())
            <x-empty>{{ $search === '' ? __('app.teacher.chats.no_chats_yet') : __('app.teacher.chats.no_chats_found') }}</x-empty>
        @else
            <table class="w-full table-fixed">
                <thead class="text-left text-sm text-muted">
                    <tr class="border-b border-line">
                        <th scope="col" class="w-2/5 py-2.5 pr-4 font-normal md:w-[22%] md:pl-4">{{ __('app.teacher.chats.student') }}</th>
                        <th scope="col" class="py-2.5 pr-4 font-normal">{{ __('app.teacher.chats.conversation') }}</th>
                        <th scope="col" class="w-[22%] py-2.5 pr-4 font-normal max-md:hidden">{{ __('app.teacher.chats.agent') }}</th>
                        <th scope="col" class="w-[22%] py-2.5 pr-4 font-normal max-md:hidden">{{ __('app.teacher.chats.last_active') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($conversations as $conversation)
                        {{-- The link covers the whole row, so that it is an easy target. --}}
                        <tr class="relative align-top transition-colors hover:bg-surface">
                            <th scope="row" class="py-3.5 pr-4 text-left font-medium wrap-anywhere md:pl-4">
                                <a href="{{ route('teacher.chats.show', $conversation->id) }}" class="after:absolute after:inset-0">
                                    <x-highlight :text="$conversation->student_name ?? __('app.common.unknown_student')" :term="$search" />
                                </a>
                            </th>
                            <td class="py-3.5 pr-4 wrap-anywhere">
                                <x-highlight :text="$conversation->title ?? ''" :term="$search" />
                                @if ($conversation->excerpt)
                                    <p class="mt-0.5 text-[15px] text-muted">
                                        <x-highlight :text="$conversation->excerpt" :term="$search" />
                                    </p>
                                @endif
                                <p class="mt-0.5 text-sm text-muted md:hidden">
                                    {{ $conversation->agent_name ?? __('app.common.no_agent') }}<br>
                                    <x-timestamp :date="$conversation->updated_at" />
                                </p>
                            </td>
                            <td class="py-3.5 pr-4 text-muted wrap-anywhere max-md:hidden">
                                <x-highlight :text="$conversation->agent_name ?? __('app.common.no_agent')" :term="$search" />
                            </td>
                            <td class="py-3.5 pr-4 text-muted max-md:hidden">
                                <x-timestamp :date="$conversation->updated_at" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $conversations->links() }}
        @endif

        <x-form-section class="mt-10" :heading="__('app.teacher.chats.wipe.heading')" :help="__('app.teacher.chats.wipe.help')">
            <form method="POST" action="{{ route('teacher.chats.wipe') }}"
                onsubmit="return confirm(@js(__('app.teacher.chats.wipe.confirm')))">
                @csrf
                @method('DELETE')

                <x-field name="days" :label="__('app.teacher.chats.wipe.days')">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-input type="number" name="days" inputmode="numeric" min="1" max="{{ $maxWipeDays }}" step="1" required class="max-w-32"
                            :value="old('days', $defaultWipeDays)" />
                        <x-button variant="secondary" type="submit">{{ __('app.teacher.chats.wipe.submit') }}</x-button>
                    </div>
                </x-field>
            </form>
        </x-form-section>
    </x-page>
@endsection
