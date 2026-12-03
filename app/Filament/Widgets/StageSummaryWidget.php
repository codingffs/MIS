<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ClientFiles\ClientFileResource;
use App\Models\ClientFile;
use App\Models\Stage;
use Filament\Widgets\Widget;

class StageSummaryWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.stage-summary-widget';

    public function getStageCards(): array
    {
        $stages = Stage::where('is_side_state', false)->orderBy('sort_order')->get();
        $query = ClientFile::query();
        $user = auth()->user();

        if ($user && $user->hasRole([\App\Models\User::ROLE_FILE_EXECUTIVE, \App\Models\User::ROLE_DOCUMENT_STAFF])) {
            $query->where('assigned_to', $user->id);
        } elseif ($user && $user->role === \App\Models\User::ROLE_CLIENT && $user->client_id) {
            $query->where('client_id', $user->client_id);
        }

        $grouped = $query->get()->groupBy('current_stage_id');

        return $stages->map(function (Stage $stage) use ($grouped) {
            $files = $grouped->get($stage->id, collect());
            return [
                'id' => $stage->id,
                'code' => $stage->code,
                'name' => $stage->name,
                'count' => $files->count(),
                'efci_cr' => round($files->sum('final_efci') / 10_000_000, 2),
                'url' => ClientFileResource::getUrl('index', ['tableFilters[current_stage_id][value]' => $stage->id]),
            ];
        })->all();
    }
}
