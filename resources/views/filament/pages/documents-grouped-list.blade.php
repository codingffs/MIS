<x-filament-panels::page>
    <style>
        .vgip-doc-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .vgip-doc-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
        }
        .vgip-doc-input {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
        }
        .vgip-doc-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .vgip-doc-table th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .vgip-doc-parent td {
            padding: 13px 16px;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
            vertical-align: middle;
        }
        .vgip-doc-parent:hover td {
            background: #f8fafc;
        }
        .vgip-doc-child td {
            padding: 10px 16px;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
            vertical-align: middle;
        }
        .vgip-doc-child td:first-child {
            border-left: 3px solid #2563eb;
            padding-left: 20px;
            color: #64748b;
            font-weight: 600;
        }
        .vgip-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 9999px;
            background: #0b3b75;
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .vgip-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            border-radius: 7px;
            padding: 5px 11px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .vgip-toggle-btn:hover {
            background: #dbeafe;
        }
        .vgip-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: capitalize;
        }
        .vgip-badge-verified { background: #dcfce7; color: #166534; }
        .vgip-badge-received { background: #dbeafe; color: #1e40af; }
        .vgip-badge-pending { background: #fef3c7; color: #92400e; }
        .vgip-badge-rejected { background: #fee2e2; color: #991b1b; }
        .vgip-act-link {
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            margin-right: 10px;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
        }
    </style>

    @php
        $files = $this->getGroupedFiles();
    @endphp

    <div class="vgip-doc-card">
        {{-- Top Toolbar --}}
        <div class="vgip-doc-toolbar">
            <div style="display: flex; align-items: center; gap: 10px;">
                <select wire:model.live="perPage" class="vgip-doc-input">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
                <select wire:model.live="statusFilter" class="vgip-doc-input">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="received">Received</option>
                    <option value="verified">Verified</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search client, file no., or document..."
                    class="vgip-doc-input"
                    style="min-width: 260px;"
                />
            </div>
        </div>

        {{-- Grouped Table --}}
        <div style="overflow-x: auto;">
            <table class="vgip-doc-table">
                <thead>
                    <tr>
                        <th st0le="width: 75px;">SR. NO.</th>
                        <th>CLIENT &amp; FILE NO.</th>
                        <th>DOCUMENT / SCHEME</th>
                        <th>STATUS SUMMARY</th>
                        <th>VERSION / EXPIRY</th>
                        <th style="text-align: right;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($files as $index => $file)
                        @php
                            $sr = ($files->currentPage() - 1) * $files->perPage() + $index + 1;
                            $docs = $file->documents;
                            $totalDocs = $docs->count();
                            $verifiedDocs = $docs->where('status', 'verified')->count();
                            $pendingDocs = $docs->whereIn('status', ['pending', 'rejected'])->count();
                            $isExpanded = isset($this->expandedFiles[$file->id]);
                            $clientName = $file->client?->name ?? 'Unknown Client';
                            $initial = strtoupper(substr($clientName, 0, 1));
                        @endphp

                        {{-- Parent Row --}}
                        <tr class="vgip-doc-parent">
                            <td style="font-weight: 700; color: #334155;">{{ $sr }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $clientName }}</div>
                                        <div style="font-size: 11.5px; color: #0b3b75; font-weight: 600;">{{ $file->file_no }}</div>
                                    </div>
                                </div>
                            </td>
                            <td style="color: #475569;">{{ $file->scheme?->code ?? 'VGIP26' }} ({{ $totalDocs }} items)</td>
                            <td>
                                <span class="vgip-badge vgip-badge-verified">{{ $verifiedDocs }}/{{ $totalDocs }} Verified</span>
                                @if($pendingDocs > 0)
                                    <span class="vgip-badge vgip-badge-pending" style="margin-left: 4px;">{{ $pendingDocs }} Pending</span>
                                @endif
                            </td>
                            <td style="color: #94a3b8;">—</td>
                            <td style="text-align: right; white-space: nowrap;">
                                <button type="button" wire:click="toggleExpand({{ $file->id }})" class="vgip-toggle-btn">
                                    {{ $isExpanded ? "Hide ({$totalDocs})" : "Show ({$totalDocs})" }}
                                </button>
                            </td>
                        </tr>

                        {{-- Expanded Child Rows --}}
                        @if($isExpanded)
                            @foreach($docs as $dIndex => $doc)
                                @php
                                    $badgeClass = match ($doc->status) {
                                        'verified' => 'vgip-badge-verified',
                                        'received' => 'vgip-badge-received',
                                        'rejected' => 'vgip-badge-rejected',
                                        default => 'vgip-badge-pending',
                                    };
                                @endphp
                                <tr class="vgip-doc-child">
                                    <td>{{ $sr }}.{{ $dIndex + 1 }}</td>
                                    <td style="color: #64748b; padding-left: 24px;">&#8627;</td>
                                    <td style="font-weight: 600; color: #1e293b;">{{ $doc->title }}</td>
                                    <td>
                                        <span class="vgip-badge {{ $badgeClass }}">{{ $doc->status }}</span>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: #475569;">v{{ $doc->version }}</span>
                                        @if($doc->expiry_date)
                                            <span style="margin-left: 6px; font-size: 11.5px; color: {{ $doc->expiry_date->isPast() ? '#dc2626' : '#64748b' }};">
                                                Exp: {{ $doc->expiry_date->format('d M Y') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        @if($doc->path)
                                            <a href="{{ asset('storage/' . $doc->path) }}" target="_blank" class="vgip-act-link" style="color: #0284c7;">
                                                View File
                                            </a>
                                        @endif
                                        @if($doc->status !== 'verified' && ! auth()->user()?->hasRole(\App\Models\User::ROLE_CLIENT))
                                            <button type="button" wire:click="verifyDocument({{ $doc->id }})" class="vgip-act-link" style="color: #16a34a;">
                                                Verify
                                            </button>
                                        @endif
                                        <a href="{{ \App\Filament\Resources\Documents\DocumentResource::getUrl('edit', ['record' => $doc]) }}" class="vgip-act-link" style="color: #0b3b75;">
                                            Edit
                                        </a>
                                        @if(auth()->user()?->isSuperAdmin())
                                            <button type="button" wire:click="confirmDelete({{ $doc->id }}, {{ \Illuminate\Support\Js::from($doc->title) }})" class="vgip-act-link" style="color: #dc2626; margin-right: 0;">
                                                Delete
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 32px; color: #94a3b8;">
                                No documents found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Footer --}}
        <div style="padding: 12px 20px; border-top: 1px solid #f1f5f9;">
            {{ $files->links() }}
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    @if($confirmingDeleteId)
        <div style="position: fixed; inset: 0; z-index: 50; background: rgba(15, 23, 42, 0.5); display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div style="width: 100%; max-width: 420px; background: #ffffff; border-radius: 16px; padding: 28px 24px 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); position: relative; text-align: center;">
                <button type="button" wire:click="cancelDelete" style="position: absolute; top: 14px; right: 16px; background: none; border: none; font-size: 18px; color: #94a3b8; cursor: pointer;">&times;</button>

                <div style="width: 48px; height: 48px; margin: 0 auto 14px; border-radius: 9999px; background: #ffe4e6; display: flex; align-items: center; justify-content: center;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#e11d48" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                        <path d="M10 11v6"></path>
                        <path d="M14 11v6"></path>
                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                    </svg>
                </div>

                <h3 style="font-size: 18px; font-weight: 700; color: #0f172a; margin: 0;">Delete document</h3>
                <p style="margin: 8px 0 0; font-size: 13.5px; color: #64748b;">
                    Are you sure you would like to do this?
                </p>

                <div style="margin-top: 22px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <button type="button" wire:click="cancelDelete" style="border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; border-radius: 9px; padding: 9px 16px; font-size: 13.5px; font-weight: 600; cursor: pointer;">
                        Cancel
                    </button>
                    <button type="button" wire:click="deleteDocument" style="border: none; background: #e11d48; color: #ffffff; border-radius: 9px; padding: 9px 16px; font-size: 13.5px; font-weight: 600; cursor: pointer;">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
