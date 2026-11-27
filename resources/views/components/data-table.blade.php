@props([
    'headers' => [],
])

<div {{ $attributes->class(['dt-wrap']) }}>
    @isset($toolbar)
        <div class="dt-toolbar">{{ $toolbar }}</div>
    @endisset

    <div class="overflow-x-auto">
        <table class="dt-table">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @isset($footer)
        <div class="border-t border-slate-100 px-4 py-3">{{ $footer }}</div>
    @endisset
</div>
