@props(['rows', 'emptyLabel', 'withInvoice' => false])

@if ($rows->isEmpty())
    <p class="text-muted">{{ $emptyLabel }}</p>
@else
    <ol class="divide-y divide-line">
        @foreach ($rows as $row)
            <li class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 py-2">
                <span class="min-w-0 flex-1 truncate font-medium">{{ $row['name'] }}</span>
                @if ($withInvoice)
                    <a href="{{ route('teacher.usage.invoice', ['userId' => $row['user_id']]) }}"
                        class="inline-flex min-h-11 items-center text-[15px] text-muted transition-colors hover:text-ink">
                        {{ __('app.teacher.usage.export_invoice_pdf') }}
                    </a>
                @endif
                <span class="min-h-7 min-w-32 text-right tabular-nums">
                    {{ number_format($row['total_tokens']) }}
                    <span class="text-sm text-muted">{{ __('app.common.tokens') }}</span>
                </span>
            </li>
        @endforeach
    </ol>
@endif
