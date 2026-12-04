<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\ClientFile;
use App\Models\Document;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDocuments extends ListRecords
{
    protected static string $resource = DocumentResource::class;

    protected string $view = 'filament.pages.documents-grouped-list';

    public string $search = '';
    public string $statusFilter = '';
    public int $perPage = 10;
    public array $expandedFiles = [];
    public ?int $confirmingDeleteId = null;
    public string $confirmingDeleteTitle = '';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New document'),
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function toggleExpand(int $fileId): void
    {
        if (isset($this->expandedFiles[$fileId])) {
            unset($this->expandedFiles[$fileId]);
        } else {
            $this->expandedFiles[$fileId] = true;
        }
    }

    public function verifyDocument(int $documentId): void
    {
        if (auth()->user()?->hasRole(User::ROLE_CLIENT)) {
            return;
        }

        $doc = Document::findOrFail($documentId);
        $doc->update([
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        Notification::make()->title("Verified: {$doc->title}")->success()->send();
    }

    public function confirmDelete(int $documentId, string $title = ''): void
    {
        if (! auth()->user()?->isSuperAdmin()) {
            return;
        }
        $this->confirmingDeleteId = $documentId;
        $this->confirmingDeleteTitle = $title;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
        $this->confirmingDeleteTitle = '';
    }

    public function deleteDocument(): void
    {
        if (! auth()->user()?->isSuperAdmin() || ! $this->confirmingDeleteId) {
            return;
        }

        $doc = Document::findOrFail($this->confirmingDeleteId);
        $doc->delete();
        $this->cancelDelete();

        Notification::make()->title('Document deleted')->success()->send();
    }

    public function getGroupedFiles(): LengthAwarePaginator
    {
        $user = auth()->user();

        $query = ClientFile::with([
            'client',
            'scheme',
            'documents' => function ($q) {
                $q->orderBy('id');
                if ($this->statusFilter !== '') {
                    $q->where('status', $this->statusFilter);
                }
            },
        ])->whereHas('documents', function ($q) {
            if ($this->statusFilter !== '') {
                $q->where('status', $this->statusFilter);
            }
        });

        if ($user && $user->hasRole([User::ROLE_FILE_EXECUTIVE, User::ROLE_DOCUMENT_STAFF])) {
            $query->where('assigned_to', $user->id);
        } elseif ($user && $user->role === User::ROLE_CLIENT && $user->client_id) {
            $query->where('client_id', $user->client_id);
        }

        if ($this->search !== '') {
            $term = '%' . $this->search . '%';
            $query->where(function ($sub) use ($term) {
                $sub->where('file_no', 'like', $term)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('documents', fn ($d) => $d->where('title', 'like', $term));
            });
        }

        return $query->orderBy('id')->paginate($this->perPage);
    }
}
