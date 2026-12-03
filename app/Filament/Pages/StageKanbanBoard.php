<?php

namespace App\Filament\Pages;

use App\Models\ClientFile;
use App\Models\Stage;
use App\Models\User;
use App\Services\StageWorkflowService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class StageKanbanBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Stage Kanban Board';

    protected static string|\UnitEnum|null $navigationGroup = 'Client & File Management';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.stage-kanban-board';

    public ?int $filterExecutive = null;
    public ?string $filterCategory = null;
    public string $search = '';

    // Move modal state
    public ?int $movingFileId = null;
    public ?int $targetStageId = null;
    public ?int $moveAssignedTo = null;
    public string $moveRemark = '';
    public ?string $moveNextActionDate = null;
    public ?string $currentExitCriteria = null;

    public function openMoveModal(int $fileId): void
    {
        $this->resetErrorBag();
        $file = ClientFile::with('currentStage')->findOrFail($fileId);
        $this->movingFileId = $file->id;
        $this->targetStageId = $file->current_stage_id;
        $this->moveAssignedTo = $file->assigned_to;
        $this->moveRemark = '';
        $this->moveNextActionDate = $file->next_action_date?->toDateString();
        $this->currentExitCriteria = $file->currentStage?->exit_criteria_summary;
    }

    public function closeMoveModal(): void
    {
        $this->movingFileId = null;
        $this->targetStageId = null;
        $this->moveAssignedTo = null;
        $this->moveRemark = '';
        $this->moveNextActionDate = null;
        $this->currentExitCriteria = null;
    }

    public function dropFileToStage(int $fileId, int $targetStageId): void
    {
        if (auth()->user()?->hasRole(User::ROLE_CLIENT)) {
            return;
        }

        $file = ClientFile::with('currentStage')->findOrFail($fileId);
        if ($file->current_stage_id === $targetStageId) {
            return;
        }

        $target = Stage::findOrFail($targetStageId);
        $current = $file->currentStage;
        $isBackward = $current && ! $target->is_side_state && $target->sort_order < $current->sort_order;

        // Backward or side-state moves require a reason -> open modal pre-filled
        if ($isBackward || $target->is_side_state) {
            $this->resetErrorBag();
            $this->movingFileId = $file->id;
            $this->targetStageId = $target->id;
            $this->moveAssignedTo = $file->assigned_to;
            $this->moveRemark = '';
            $this->moveNextActionDate = $file->next_action_date?->toDateString();
            $this->currentExitCriteria = $current?->exit_criteria_summary;
            return;
        }

        try {
            app(StageWorkflowService::class)->transition(
                $file,
                $target,
                auth()->user(),
                "Moved via Kanban drag & drop to {$target->code}"
            );

            Notification::make()
                ->title("{$file->file_no} moved to {$target->code} - {$target->name}")
                ->success()
                ->send();
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Transition blocked.';
            Notification::make()
                ->title('Stage Transition Blocked')
                ->body($msg)
                ->danger()
                ->send();
        }
    }

    public function submitMove(): void
    {
        $this->resetErrorBag();
        if (! $this->movingFileId || ! $this->targetStageId) {
            return;
        }

        $file = ClientFile::findOrFail($this->movingFileId);
        $target = Stage::findOrFail($this->targetStageId);

        try {
            if ($this->moveNextActionDate) {
                $file->next_action_date = $this->moveNextActionDate;
            }
            if ($this->moveAssignedTo) {
                $file->assigned_to = $this->moveAssignedTo;
            }
            app(StageWorkflowService::class)->transition($file, $target, auth()->user(), $this->moveRemark);

            Notification::make()
                ->title("{$file->file_no} moved to {$target->code} - {$target->name}")
                ->success()
                ->send();

            $this->closeMoveModal();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                foreach ($messages as $m) {
                    $this->addError($key, $m);
                }
            }
            $msg = collect($e->errors())->flatten()->first() ?? 'Transition blocked.';
            Notification::make()
                ->title('Stage Transition Blocked')
                ->body($msg)
                ->danger()
                ->send();
        }
    }

    public function getStagesWithFiles(): array
    {
        $stages = Stage::orderBy('sort_order')->get();
        $user = auth()->user();

        $filesQuery = ClientFile::with(['client', 'assignedUser', 'currentStage', 'latestStageHistory'])
            ->withCount([
                'queries as open_queries_count' => fn ($q) => $q->where('status', 'open'),
                'documents as pending_docs_count' => fn ($q) => $q->whereIn('status', ['pending', 'rejected']),
            ])
            ->when($this->filterExecutive, fn ($q) => $q->where('assigned_to', $this->filterExecutive))
            ->when($this->filterCategory, fn ($q) => $q->where('taluka_category', $this->filterCategory))
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('file_no', 'like', $term)
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $term));
                });
            });

        if ($user && $user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $filesQuery->where('assigned_to', $user->id);
        } elseif ($user && $user->role === User::ROLE_CLIENT && $user->client_id) {
            $filesQuery->where('client_id', $user->client_id);
        }

        $grouped = $filesQuery->get()->groupBy('current_stage_id');

        return $stages->map(function (Stage $stage) use ($grouped) {
            $files = $grouped->get($stage->id, collect());
            return [
                'stage' => $stage,
                'files' => $files,
                'total_efci_cr' => round($files->sum('final_efci') / 10_000_000, 2),
            ];
        })->all();
    }

    public function getExecutives()
    {
        return User::whereIn('role', [User::ROLE_PARTNER, User::ROLE_FILE_EXECUTIVE, User::ROLE_SUPER_ADMIN])
            ->orderBy('name')
            ->get();
    }
}
