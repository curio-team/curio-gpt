@props(['rows', 'emptyLabel'])

@if ($rows->isEmpty())
    <p class="text-muted">{{ $emptyLabel }}</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full min-w-[36rem] tabular-nums">
            <thead class="text-sm text-muted">
                <tr class="border-b border-line">
                    <th scope="col" class="py-2.5 pr-6 text-left font-normal">{{ __('app.common.model') }}</th>
                    <th scope="col" class="py-2.5 pr-6 text-right font-normal">{{ __('app.teacher.usage.input_tokens') }}</th>
                    <th scope="col" class="py-2.5 pr-6 text-right font-normal">{{ __('app.teacher.usage.output_tokens') }}</th>
                    <th scope="col" class="py-2.5 pr-6 text-right font-normal">{{ __('app.teacher.usage.total_tokens') }}</th>
                    <th scope="col" class="py-2.5 text-right font-normal">{{ __('app.teacher.usage.est_cost_usd') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($rows as $row)
                    <tr>
                        <th scope="row" class="py-3 pr-6 text-left font-medium">{{ $row['model'] }}</th>
                        <td class="py-3 pr-6 text-right text-muted">{{ number_format($row['input_tokens']) }}</td>
                        <td class="py-3 pr-6 text-right text-muted">{{ number_format($row['output_tokens']) }}</td>
                        <td class="py-3 pr-6 text-right">{{ number_format($row['total_tokens']) }}</td>
                        <td class="py-3 text-right">
                            @if (is_null($row['estimated_cost_usd']))
                                <span class="text-muted">{{ __('app.common.price_missing') }}</span>
                            @else
                                ${{ number_format($row['estimated_cost_usd'], 4) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
