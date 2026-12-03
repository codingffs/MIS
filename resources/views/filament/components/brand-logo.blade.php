@if(request()->routeIs('filament.admin.auth.*'))
    <div style="display: flex; flex-direction: column; align-items: center; gap: 6px;">
        <img
            src="{{ asset('images/phoenix-logo.png') }}"
            alt="Phoenix Consultancy"
            style="height: 88px; width: auto; max-width: 240px; object-fit: contain; display: block;"
        />
    </div>
@else
    <div style="display: flex; align-items: center; gap: 10px;">
        <img
            src="{{ asset('images/phoenix-emblem.png') }}"
            alt="Phoenix Consultancy"
            style="height: 36px; width: 36px; object-fit: contain; flex-shrink: 0; display: block;"
        />
    </div>
@endif
