@props([
    'headers' => [],
    'empty' => false,
    'emptyMessage' => null,
    'paginator' => null,
])

@if ($empty)
    <p class="text-body-secondary mb-0">{{ $emptyMessage ?? __('layout.no_records') }}</p>
@else
    <div class="table-responsive">
        <table {{ $attributes->class(['table', 'table-striped', 'table-hover', 'align-middle']) }}>
            @if ($headers !== [])
                <thead>
                    <tr>
                        @foreach ($headers as $header)
                            <th>{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>
    @if ($paginator)
        <div class="mt-3">
            {{ $paginator->links() }}
        </div>
    @endif
@endif
