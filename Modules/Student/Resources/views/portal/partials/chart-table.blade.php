{{--
    The table twin every chart ships with.

    A tooltip enhances but must never gate: this keeps every plotted value
    reachable without hovering, and gives keyboard and screen-reader users the
    full series. Collapsed by default so it never competes with the chart.

    @param array  $rows  list of [label, value] pairs, already formatted
    @param array  $head  [column 1 heading, column 2 heading]
    @param string $id    unique suffix, used for the aria-label
--}}
<details class="mt-3">
    <summary class="text-xs text-slate-500 hover:text-brand-600 cursor-pointer select-none marker:text-slate-300">
        {{ __('View as table') }}
    </summary>
    <div class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-slate-100">
        <table class="w-full text-sm" aria-label="{{ $head[0] }} / {{ $head[1] }}">
            <thead class="sticky top-0 bg-slate-50 text-slate-500">
                <tr>
                    <th scope="col" class="text-left font-semibold px-3 py-2">{{ $head[0] }}</th>
                    <th scope="col" class="text-right font-semibold px-3 py-2">{{ $head[1] }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-1.5 text-slate-600">{{ $row[0] }}</td>
                        <td class="px-3 py-1.5 text-right tabular-nums text-slate-900">{{ $row[1] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
