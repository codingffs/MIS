<div style="font-size: 13px; color: #1e293b;">
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px;">
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px;">
            <div style="font-size: 11px; color: #64748b;">Final EFCI</div>
            <div style="font-size: 16px; font-weight: 800; color: #0f172a;">₹{{ number_format($result['final_efci'] / 10_000_000, 2) }} Cr</div>
        </div>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px;">
            <div style="font-size: 11px; color: #64748b;">Gross Claims</div>
            <div style="font-size: 16px; font-weight: 800; color: #0f172a;">₹{{ number_format($result['totals']['gross_claims'] / 10_000_000, 2) }} Cr</div>
        </div>
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 10px;">
            <div style="font-size: 11px; color: #065f46;">Total Payable</div>
            <div style="font-size: 16px; font-weight: 800; color: #065f46;">₹{{ number_format($result['totals']['total_payable'] / 10_000_000, 2) }} Cr</div>
        </div>
        <div style="background: #fff1f2; border: 1px solid #fecdd3; border-radius: 8px; padding: 10px;">
            <div style="font-size: 11px; color: #9f1239;">Lapsed (Not Carried)</div>
            <div style="font-size: 16px; font-weight: 800; color: #9f1239;">₹{{ number_format($result['totals']['total_lapsed'] / 10_000_000, 2) }} Cr</div>
        </div>
    </div>

    @if(! empty($result['flags']))
        <div style="margin-bottom: 14px; display: flex; flex-direction: column; gap: 6px;">
            @foreach($result['flags'] as $flag)
                @php
                    $bg = $flag['type'] === 'blocking' ? '#fee2e2' : ($flag['type'] === 'warning' ? '#fef3c7' : '#eff6ff');
                    $col = $flag['type'] === 'blocking' ? '#991b1b' : ($flag['type'] === 'warning' ? '#92400e' : '#1e40af');
                @endphp
                <div style="background: {{ $bg }}; color: {{ $col }}; padding: 8px 12px; border-radius: 8px; font-size: 12px; font-weight: 600;">
                    [{{ strtoupper($flag['type']) }}] {{ $flag['message'] }}
                </div>
            @endforeach
        </div>
    @endif

    <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
        <table style="width: 100%; border-collapse: collapse; font-size: 12px;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; text-align: left;">
                    <th style="padding: 8px 10px;">Year</th>
                    <th style="padding: 8px 10px;">Due (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Annual Limit (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Payable (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Capital (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Interest (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Power (₹ Cr)</th>
                    <th style="padding: 8px 10px;">Lapsed (₹ Cr)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($result['yearly_schedule'] as $row)
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                        <td style="padding: 8px 10px; font-weight: 700;">Year {{ $row['year'] }}</td>
                        <td style="padding: 8px 10px;">{{ number_format($row['due'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px;">{{ number_format($row['annual_limit'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px; font-weight: 700; color: #065f46;">{{ number_format($row['payable'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px;">{{ number_format($row['alloc_capital'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px;">{{ number_format($row['alloc_interest'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px;">{{ number_format($row['alloc_power'] / 10_000_000, 3) }}</td>
                        <td style="padding: 8px 10px; color: #be123c;">{{ number_format($row['lapsed'] / 10_000_000, 3) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="padding: 16px; text-align: center; color: #94a3b8;">Enter EFCI and save to view yearly schedule.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
