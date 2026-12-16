<article class="equipment-card panel">
    @php
        $categoryClass = str_contains(strtolower($equipment->category), 'iot') ? 'green-art' : (str_contains(strtolower($equipment->category), 'multi') ? 'orange-art' : '');
    @endphp
    <div class="equipment-art {{ $categoryClass }}">
        <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2">
            @if(str_contains(strtolower($equipment->category), 'jaringan'))
                <rect x="13" y="17" width="38" height="27" rx="4"/><path d="M20 25h4m5 0h4m5 0h4m-22 8h4m5 0h4m5 0h4M25 51h14m-7-7v7"/>
            @elseif(str_contains(strtolower($equipment->category), 'multi'))
                <rect x="12" y="18" width="40" height="27" rx="3"/><path d="m25 45-5 8h24l-5-8M30 27l8 5-8 5z"/>
            @elseif(str_contains(strtolower($equipment->category), 'iot'))
                <rect x="18" y="17" width="28" height="31" rx="5"/><path d="M25 24h14v14H25zM13 25h5m-5 8h5m-5 8h5m28-16h5m-5 8h5m-5 8h5M26 12v5m12-5v5M26 48v5m12-5v5"/>
            @else
                <rect x="18" y="13" width="28" height="38" rx="5"/><path d="M25 21h14v15H25zM26 43h2m8 0h2"/>
            @endif
        </svg>
    </div>
    <div class="equipment-body">
        <div class="equipment-topline">
            <span class="category-tag">{{ $equipment->category }}</span>
            <span class="condition {{ $equipment->condition === 'baik' ? 'condition-good' : 'condition-maintenance' }}">{{ $equipment->condition === 'baik' ? 'Kondisi baik' : 'Perlu perhatian' }}</span>
        </div>
        <h3>{{ $equipment->name }}</h3>
        <div class="equipment-code">{{ $equipment->code }}</div>
        <div class="equipment-footer">
            <div class="stock-copy"><strong>{{ $equipment->available_stock ?? $equipment->total_stock }}</strong> tersedia <span style="color:#9aa5b3">/ {{ $equipment->total_stock }} unit</span></div>
            @if(request()->routeIs('admin.*'))
                <a class="btn btn-light btn-small" href="{{ route('admin.equipments.edit', $equipment) }}">Kelola</a>
            @else
                <a class="btn btn-primary btn-small" href="{{ route('equipments.show', $equipment) }}">Lihat alat <span>→</span></a>
            @endif
        </div>
    </div>
</article>
