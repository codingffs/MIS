<x-filament-panels::page>
    <style>
        .vgip-kb-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            margin-bottom: 18px;
        }
        .vgip-kb-input {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
            min-width: 210px;
        }
        .vgip-kb-board {
            display: flex;
            gap: 14px;
            overflow-x: auto;
            padding-bottom: 16px;
            align-items: flex-start;
        }
        .vgip-kb-col {
            width: 300px;
            min-width: 300px;
            flex-shrink: 0;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .vgip-kb-col.drag-over {
            border: 2px dashed #0b3b75;
            background: #eff6ff;
        }
        .vgip-kb-col-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 10px;
            gap: 8px;
        }
        .vgip-kb-code {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #0b3b75;
        }
        .vgip-kb-code.side {
            color: #dc2626;
        }
        .vgip-kb-stage-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 2px;
        }
        .vgip-kb-count-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #1e293b;
            border-radius: 9999px;
            padding: 2px 9px;
            font-size: 12px;
            font-weight: 700;
        }
        .vgip-kb-efci-sum {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
            text-align: right;
        }
        .vgip-kb-cards {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .vgip-kb-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            cursor: grab;
            transition: opacity 0.15s ease, transform 0.15s ease;
        }
        .vgip-kb-card.dragging {
            opacity: 0.45;
            cursor: grabbing;
        }
        .vgip-kb-card.overdue {
            border-color: #f43f5e;
            box-shadow: 0 0 0 1px rgba(244, 63, 94, 0.25);
        }
        .vgip-kb-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .vgip-kb-fileno {
            font-size: 12px;
            font-weight: 800;
            color: #0b3b75;
            text-decoration: none;
        }
        .vgip-kb-fileno:hover {
            text-decoration: underline;
        }
        .vgip-kb-sla {
            font-size: 10.5px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
        }
        .vgip-kb-sla.overdue {
            background: #ffe4e6;
            color: #be123c;
        }
        .vgip-kb-client {
            margin-top: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.3;
        }
        .vgip-kb-meta {
            margin-top: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            color: #64748b;
        }
        .vgip-kb-footer {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            color: #475569;
        }
        .vgip-kb-move-btn {
            background: #eff6ff;
            color: #0b3b75;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 3px 9px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }
        .vgip-kb-move-btn:hover {
            background: #dbeafe;
        }
        .vgip-kb-empty {
            padding: 20px 8px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }
        .vgip-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50;
            background: rgba(15, 23, 42, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .vgip-modal-box {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }
    </style>

    <div>
        {{-- Filter Bar --}}
        <div class="vgip-kb-filters">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search File No. or Client..."
                class="vgip-kb-input"
            />
            <select wire:model.live="filterExecutive" class="vgip-kb-input">
                <option value="">All Executives</option>
                @foreach($this->getExecutives() as $exec)
                    <option value="{{ $exec->id }}">{{ $exec->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterCategory" class="vgip-kb-input">
                <option value="">All Categories (A/B)</option>
                <option value="A">Category A</option>
                <option value="B">Category B</option>
            </select>
        </div>

        {{-- Kanban Columns --}}
        <div class="vgip-kb-board">
            @foreach($this->getStagesWithFiles() as $col)
                @php
                    $stage = $col['stage'];
                    $files = $col['files'];
                @endphp
                <div class="vgip-kb-col"
                     data-stage-id="{{ $stage->id }}"
                     ondragover="vgipDragOver(event)"
                     ondragleave="vgipDragLeave(event)"
                     ondrop="vgipDrop(event, {{ $stage->id }})">
                    <div class="vgip-kb-col-header">
                        <div>
                            <div class="vgip-kb-code {{ $stage->is_side_state ? 'side' : '' }}">
                                {{ $stage->code }}
                                @if($stage->is_repeatable)
                                    <span style="margin-left: 4px; font-size: 9px; background: #fef3c7; color: #92400e; padding: 1px 5px; border-radius: 4px;">LOOP</span>
                                @endif
                            </div>
                            <div class="vgip-kb-stage-name">{{ $stage->name }}</div>
                            @if($stage->owner_role || $stage->sla_days)
                                <div style="font-size: 10.5px; color: #64748b; margin-top: 2px;">
                                    {{ \App\Models\User::ROLES[$stage->owner_role] ?? $stage->owner_role ?? '' }}{{ $stage->sla_days ? " • {$stage->sla_days}d SLA" : '' }}
                                </div>
                            @endif
                        </div>
                        <div style="text-align: right;">
                            <span class="vgip-kb-count-badge">{{ $files->count() }}</span>
                            <div class="vgip-kb-efci-sum">₹{{ $col['total_efci_cr'] }} Cr</div>
                        </div>
                    </div>

                    <div class="vgip-kb-cards">
                        @forelse($files as $file)
                            @php
                                $overdue = $file->isSlaOverdue();
                                $days = $file->daysInCurrentStage();
                            @endphp
                            <div class="vgip-kb-card {{ $overdue ? 'overdue' : '' }}"
                                 @if(! auth()->user()?->hasRole(\App\Models\User::ROLE_CLIENT))
                                     draggable="true"
                                     ondragstart="vgipDragStart(event, {{ $file->id }})"
                                     ondragend="vgipDragEnd(event)"
                                 @endif
                            >
                                <div class="vgip-kb-card-top">
                                    <a href="{{ \App\Filament\Resources\ClientFiles\ClientFileResource::getUrl('edit', ['record' => $file]) }}"
                                       class="vgip-kb-fileno">
                                        {{ $file->file_no }}
                                    </a>
                                    <span class="vgip-kb-sla {{ $overdue ? 'overdue' : '' }}">
                                        {{ $days }}d{{ $stage->sla_days ? " / {$stage->sla_days}d" : '' }}
                                    </span>
                                </div>
                                <div class="vgip-kb-client">{{ $file->client?->name }}</div>
                                <div class="vgip-kb-meta">
                                    <span>{{ strtoupper($file->unit_type) }} &bull; Cat {{ $file->taluka_category }}</span>
                                    <span style="font-weight: 600; color: #334155;">₹{{ number_format($file->final_efci / 10_000_000, 2) }} Cr</span>
                                </div>
                                @if(($file->open_queries_count ?? 0) > 0 || ($file->pending_docs_count ?? 0) > 0 || $file->next_action_date)
                                    <div style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 4px;">
                                        @if(($file->open_queries_count ?? 0) > 0)
                                            <span style="font-size: 10px; font-weight: 700; background: #fee2e2; color: #b91c1c; padding: 1px 6px; border-radius: 4px;">
                                                {{ $file->open_queries_count }} Open Query
                                            </span>
                                        @endif
                                        @if(($file->pending_docs_count ?? 0) > 0)
                                            <span style="font-size: 10px; font-weight: 700; background: #fef3c7; color: #92400e; padding: 1px 6px; border-radius: 4px;">
                                                {{ $file->pending_docs_count }} Pending Docs
                                            </span>
                                        @endif
                                        @if($file->next_action_date)
                                            <span style="font-size: 10px; font-weight: 600; background: {{ $file->next_action_date->isPast() ? '#ffe4e6' : '#f1f5f9' }}; color: {{ $file->next_action_date->isPast() ? '#be123c' : '#475569' }}; padding: 1px 6px; border-radius: 4px;">
                                                Next: {{ $file->next_action_date->format('d M') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                                @if($file->latestStageHistory?->remark)
                                    <div style="margin-top: 6px; padding: 4px 8px; border-radius: 6px; background: #f8fafc; border-left: 3px solid #0b3b75; font-size: 11px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $file->latestStageHistory->remark }}">
                                        {{ $file->latestStageHistory->remark }}
                                    </div>
                                @endif
                                <div class="vgip-kb-footer">
                                    <span>{{ $file->assignedUser?->name ?? 'Unassigned' }}</span>
                                    @if(! auth()->user()?->hasRole(\App\Models\User::ROLE_CLIENT))
                                        <button type="button" wire:click="openMoveModal({{ $file->id }})" class="vgip-kb-move-btn">
                                            Move &rarr;
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="vgip-kb-empty">No files</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Stage Transition Modal --}}
    @if($movingFileId)
        <div class="vgip-modal-backdrop">
            <div class="vgip-modal-box">
                <h3 style="font-size: 16px; font-weight: 700; color: #0f172a;">Move File Stage</h3>
                @if($currentExitCriteria)
                    <div style="margin-top: 8px; padding: 8px 10px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe; font-size: 11.5px; color: #1e40af;">
                        <strong>Current Stage Exit Criteria:</strong> {{ $currentExitCriteria }}
                    </div>
                @endif
                <div style="margin-top: 14px; display: flex; flex-direction: column; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">Target Stage</label>
                        <select wire:model="targetStageId" class="vgip-kb-input" style="width: 100%;">
                            @foreach(\App\Models\Stage::orderBy('sort_order')->get() as $st)
                                <option value="{{ $st->id }}">{{ $st->code }} - {{ $st->name }}</option>
                            @endforeach
                        </select>
                        @error('stage')
                            <p style="color: #dc2626; font-size: 12px; margin-top: 4px; font-weight: 500;">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">Remark / Reason (Required for backward or side-state)</label>
                        <textarea wire:model="moveRemark" rows="3" class="vgip-kb-input" style="width: 100%;"></textarea>
                        @error('remark')
                            <p style="color: #dc2626; font-size: 12px; margin-top: 4px; font-weight: 500;">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">Next Action Date</label>
                        <input type="date" wire:model="moveNextActionDate" class="vgip-kb-input" style="width: 100%;" />
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 4px;">Assigned User</label>
                        <select wire:model="moveAssignedTo" class="vgip-kb-input" style="width: 100%;">
                            <option value="">Unassigned</option>
                            @foreach(\App\Models\User::where('is_active', true)->orderBy('name')->get() as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="margin-top: 18px; display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" wire:click="closeMoveModal" style="border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Cancel
                    </button>
                    <button type="button" wire:click="submitMove" style="border: none; background: #0b3b75; color: #fff; border-radius: 8px; padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer;">
                        Confirm Move
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        let vgipDraggedFileId = null;

        function vgipDragStart(e, fileId) {
            vgipDraggedFileId = fileId;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', String(fileId));
            e.currentTarget.classList.add('dragging');
        }

        function vgipDragEnd(e) {
            e.currentTarget.classList.remove('dragging');
            document.querySelectorAll('.vgip-kb-col.drag-over').forEach((el) => el.classList.remove('drag-over'));
        }

        function vgipDragOver(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            e.currentTarget.classList.add('drag-over');
        }

        function vgipDragLeave(e) {
            if (!e.currentTarget.contains(e.relatedTarget)) {
                e.currentTarget.classList.remove('drag-over');
            }
        }

        function vgipDrop(e, targetStageId) {
            e.preventDefault();
            e.currentTarget.classList.remove('drag-over');
            const fileId = vgipDraggedFileId || parseInt(e.dataTransfer.getData('text/plain'), 10);
            if (!fileId) return;
            vgipDraggedFileId = null;
            @this.call('dropFileToStage', fileId, targetStageId);
        }
    </script>
</x-filament-panels::page>
