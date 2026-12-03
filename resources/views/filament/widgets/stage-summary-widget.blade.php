<x-filament-widgets::widget>
    <style>
        .vgip-stage-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 12px;
        }
        .vgip-stage-card {
            display: block;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            padding: 12px 14px;
            text-decoration: none;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.15s ease;
        }
        .vgip-stage-card:hover {
            border-color: #0b3b75;
            background: #eff6ff;
            transform: translateY(-1px);
        }
    </style>
    <x-filament::section heading="Files per Stage (Click any stage to view matching files)">
        <div class="vgip-stage-grid">
            @foreach($this->getStageCards() as $card)
                <a href="{{ $card['url'] }}" class="vgip-stage-card">
                    <div style="font-size: 11px; font-weight: 800; color: #0b3b75;">{{ $card['code'] }}</div>
                    <div style="margin-top: 2px; font-size: 12px; font-weight: 600; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $card['name'] }}">
                        {{ $card['name'] }}
                    </div>
                    <div style="margin-top: 10px; display: flex; align-items: baseline; justify-content: space-between;">
                        <span style="font-size: 22px; font-weight: 800; color: #0f172a;">{{ $card['count'] }}</span>
                        <span style="font-size: 11px; font-weight: 600; color: #64748b;">₹{{ $card['efci_cr'] }} Cr</span>
                    </div>
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
