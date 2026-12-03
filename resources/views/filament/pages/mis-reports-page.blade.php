<x-filament-panels::page>
    <style>
        .vgip-rep-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            margin-bottom: 18px;
        }
        .vgip-rep-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 12px;
        }
        @media (min-width: 768px) {
            .vgip-rep-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .vgip-rep-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .vgip-rep-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 4px;
        }
        .vgip-rep-field {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
        }
        .vgip-rep-bar {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .vgip-btn-excel {
            background: #059669;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .vgip-btn-pdf {
            background: #e11d48;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .vgip-rep-table-wrap {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .vgip-rep-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .vgip-rep-table th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 14px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
        }
        .vgip-rep-table td {
            border-bottom: 1px solid #f1f5f9;
            padding: 10px 14px;
            color: #1e293b;
        }
        .vgip-rep-table tr:hover td {
            background: #f8fafc;
        }
    </style>

    @php
        $report = $this->getReportData();
    @endphp
    <div>
        {{-- Report Selector & Filters --}}
        <div class="vgip-rep-box">
            <div class="vgip-rep-grid">
                <div>
                    <label class="vgip-rep-label">Report</label>
                    <select wire:model.live="reportKey" class="vgip-rep-field">
                        @foreach(\App\Services\MisReportService::REPORTS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="vgip-rep-label">From Date</label>
                    <input type="date" wire:model.live="date_from" class="vgip-rep-field" />
                </div>
                <div>
                    <label class="vgip-rep-label">To Date</label>
                    <input type="date" wire:model.live="date_to" class="vgip-rep-field" />
                </div>
                <div>
                    <label class="vgip-rep-label">Executive</label>
                    <select wire:model.live="executive_id" class="vgip-rep-field">
                        <option value="">All Executives</option>
                        @foreach($this->getExecutives() as $ex)
                            <option value="{{ $ex->id }}">{{ $ex->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="vgip-rep-label">District</label>
                    <select wire:model.live="district_id" class="vgip-rep-field">
                        <option value="">All Districts</option>
                        @foreach($this->getDistricts() as $dist)
                            <option value="{{ $dist->id }}">{{ $dist->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="vgip-rep-label">Taluka Category</label>
                    <select wire:model.live="taluka_category" class="vgip-rep-field">
                        <option value="">All (A &amp; B)</option>
                        <option value="A">Category A</option>
                        <option value="B">Category B</option>
                    </select>
                </div>
                <div>
                    <label class="vgip-rep-label">Unit Type</label>
                    <select wire:model.live="unit_type" class="vgip-rep-field">
                        <option value="">All Unit Types</option>
                        <option value="micro">Micro</option>
                        <option value="small">Small</option>
                        <option value="medium">Medium</option>
                        <option value="large">Large</option>
                        <option value="mega">Mega</option>
                        <option value="ultra_mega">Ultra-Mega</option>
                    </select>
                </div>
                <div>
                    <label class="vgip-rep-label">Component</label>
                    <select wire:model.live="component" class="vgip-rep-field">
                        <option value="">All Components</option>
                        <option value="capital">Capital</option>
                        <option value="interest">Interest</option>
                        <option value="power">Power</option>
                        <option value="addon">Add-on</option>
                    </select>
                </div>
            </div>

            <div class="vgip-rep-bar">
                <div>
                    <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">{{ $report['title'] }}</h2>
                    @if(array_filter($this->getFilters()))
                        <div style="font-size: 11.5px; color: #0b3b75; margin-top: 2px; font-weight: 600;">
                            Active filters applied &mdash; click "Reset Filters" to view all records.
                        </div>
                    @endif
                </div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" wire:click="resetFilters" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 14px; font-size: 12px; font-weight: 700; cursor: pointer;">
                        Reset Filters
                    </button>
                    <button type="button" wire:click="exportExcel" class="vgip-btn-excel">
                        Export Excel (.xlsx)
                    </button>
                    <button type="button" wire:click="exportPdf" class="vgip-btn-pdf">
                        Export PDF (.pdf)
                    </button>
                </div>
            </div>
        </div>

        {{-- Report Table --}}
        <div class="vgip-rep-table-wrap">
            <table class="vgip-rep-table">
                <thead>
                    <tr>
                        @foreach($report['columns'] as $col)
                            <th>{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($report['rows'] as $row)
                        @php
                            $isOverdueRow = in_array('OVERDUE', $row, true);
                        @endphp
                        <tr style="{{ $isOverdueRow ? 'background: #fff1f2;' : '' }}">
                            @foreach($row as $cell)
                                <td style="{{ $cell === 'OVERDUE' ? 'color: #be123c; font-weight: 700;' : '' }}">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['columns']) }}" style="text-align: center; padding: 28px; color: #94a3b8;">
                                No records found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
