<x-filament-panels::page>
    <div wire:poll.30s style="display: grid; gap: 1.5rem;">
        <x-filament::tabs>
            @foreach ($days as $day)
                <x-filament::tabs.item :active="$day['is_selected']" wire:click="showDay('{{ $day['date'] }}')">
                    {{ $day['label'] }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 1rem;">
            <span>Порций: <strong>{{ $summary['portions'] }}</strong>, на сумму <strong>{{ number_format($summary['total'], 0, ',', ' ') }} ₽</strong></span>
            @if ($summary['is_closed'])
                <x-filament::badge color="success">Приём закрыт, можно готовить</x-filament::badge>
            @else
                <x-filament::badge color="warning">До {{ $cutoff }} этого дня количество может измениться</x-filament::badge>
            @endif
        </div>

        @if ($summary['portions'] === 0)
            <x-filament::section>На этот день обедов нет.</x-filament::section>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr)); align-items: start; gap: 1.5rem;">
                <x-filament::section heading="Приготовить">
                    @foreach ($summary['dishes'] as $name => $quantity)
                        <div style="display: flex; justify-content: space-between; gap: 1rem; padding-block: 0.5rem;">
                            <span>{{ $name }}</span>
                            <strong>{{ $quantity }}</strong>
                        </div>
                    @endforeach
                </x-filament::section>

                <x-filament::section heading="Развезти">
                    <div style="display: grid; gap: 1.5rem;">
                        @foreach ($summary['stops'] as $stop)
                            <div>
                                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.25rem 1rem;">
                                    <strong>{{ $stop['slot'] }}@if ($stop['company']), {{ $stop['company'] }}@endif</strong>
                                    <span>Порций: {{ $stop['portions'] }}, {{ number_format($stop['total'], 0, ',', ' ') }} ₽</span>
                                </div>
                                <div>{{ $stop['place'] }}</div>
                                @foreach ($stop['people'] as $person)
                                    <div style="padding-top: 0.5rem; font-size: 0.875rem;">
                                        {{ $person['name'] }}, {{ $person['phone'] }}: {{ $person['quantity'] }} × {{ $person['combo'] }}, {{ number_format($person['total'], 0, ',', ' ') }} ₽@if ($person['order_number']), заказ {{ $person['order_number'] }}@endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            </div>
        @endif
    </div>
</x-filament-panels::page>
