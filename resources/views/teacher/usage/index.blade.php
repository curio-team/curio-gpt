@extends('layouts.app')

@section('title', __('app.teacher.usage.title') . ' - ' . config('app.name', 'CurioGPT'))

@section('content')
    <x-page :heading="__('app.teacher.usage.title')" :back="route('teacher.chats.index')" :back-label="__('app.teacher.chats.show.back')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('teacher.usage.limits.index')">{{ __('app.teacher.usage.manage_limits') }}</x-button>
        </x-slot:actions>

        <div class="grid items-start gap-5 lg:grid-cols-2">
            <x-usage.panel :heading="__('app.teacher.usage.estimated_cost_overall')" :help="__('app.teacher.usage.based_on_configured_pricing')" class="lg:col-span-2">
                <x-usage.cost-table :rows="$costsOverall" :empty-label="__('app.teacher.usage.no_usage_yet')" />
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.estimated_cost_today')" :help="__('app.teacher.usage.todays_usage_only')" class="lg:col-span-2">
                <x-usage.cost-table :rows="$costsToday" :empty-label="__('app.teacher.usage.no_usage_today')" />
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.overall_leaderboard')" :help="__('app.teacher.usage.top_users_total')" class="lg:row-span-2">
                <x-usage.leaderboard :rows="$overall" :empty-label="__('app.teacher.usage.no_usage_yet')" with-invoice />
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.today')" :help="__('app.teacher.usage.top_users_today')">
                <x-usage.leaderboard :rows="$today" :empty-label="__('app.teacher.usage.no_usage_today')" />
            </x-usage.panel>

            <x-usage.panel :heading="__('app.teacher.usage.last_14_days_total')" :help="__('app.teacher.usage.total_tokens_per_day')">
                @if ($last14->isEmpty())
                    <p class="text-muted">{{ __('app.teacher.usage.no_recent_usage') }}</p>
                @else
                    <table class="w-full tabular-nums">
                        <thead class="text-sm text-muted">
                            <tr class="border-b border-line">
                                <th scope="col" class="py-2.5 text-left font-normal">{{ __('app.common.date') }}</th>
                                <th scope="col" class="py-2.5 text-right font-normal">{{ __('app.teacher.usage.total_tokens') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($last14 as $row)
                                <tr>
                                    <th scope="row" class="py-2.5 text-left font-normal">{{ \Illuminate\Support\Carbon::parse($row['date'])->isoFormat('dd D MMM') }}</th>
                                    <td @class(['py-2.5 text-right', 'text-muted' => $row['total_tokens'] === 0])>{{ number_format($row['total_tokens']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-usage.panel>
        </div>
    </x-page>
@endsection
