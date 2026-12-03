<?php

namespace App\Services;

use App\Models\ClientFile;
use App\Models\Stage;
use App\Models\StageHistory;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class StageWorkflowService
{
    /**
     * Validate exit criteria and transition a file to a target stage.
     *
     * @throws ValidationException
     */
    public function transition(
        ClientFile $file,
        Stage $targetStage,
        User $actor,
        ?string $remark = null
    ): void {
        $currentStage = $file->currentStage;

        if ($currentStage && $currentStage->id === $targetStage->id) {
            return;
        }

        $isBackward = $currentStage && ! $targetStage->is_side_state && $targetStage->sort_order < $currentStage->sort_order;

        if (($isBackward || $targetStage->is_side_state) && blank($remark)) {
            throw ValidationException::withMessages([
                'remark' => 'A reason/remark is required when moving backward or to a side state (On hold / Rejected / Dropped).',
            ]);
        }

        if ($targetStage->requires_partner_approval && ! $actor->isPartnerOrAdmin()) {
            throw ValidationException::withMessages([
                'stage' => "Moving to {$targetStage->code} ({$targetStage->name}) requires Partner / Manager or Super Admin approval.",
            ]);
        }

        // Enforce exit criteria when moving forward from current stage
        if ($currentStage && ! $targetStage->is_side_state && $targetStage->sort_order > $currentStage->sort_order) {
            $this->assertExitCriteriaMet($file, $currentStage);
        }

        $file->current_stage_id = $targetStage->id;
        $file->stage_entered_at = now();

        if ($targetStage->code === 'ON_HOLD') {
            $file->status = 'on_hold';
            $file->status_reason = $remark;
        } elseif ($targetStage->code === 'REJECTED') {
            $file->status = 'rejected';
            $file->status_reason = $remark;
        } elseif ($targetStage->code === 'DROPPED') {
            $file->status = 'dropped';
            $file->status_reason = $remark;
        } elseif ($targetStage->code === 'S11') {
            $file->status = 'closed';
        } else {
            $file->status = 'active';
        }

        $file->save();

        StageHistory::create([
            'file_id' => $file->id,
            'from_stage_id' => $currentStage?->id,
            'to_stage_id' => $targetStage->id,
            'user_id' => $actor->id,
            'remark' => $remark ?: "Moved to {$targetStage->code} - {$targetStage->name}",
            'changed_at' => now(),
        ]);
    }

    protected function assertExitCriteriaMet(ClientFile $file, Stage $currentStage): void
    {
        switch ($currentStage->code) {
            case 'S01':
                if (! $file->client_id || blank($file->product)) {
                    throw ValidationException::withMessages([
                        'stage' => 'S01 Exit Criteria: Client and project product basics must be captured.',
                    ]);
                }
                break;

            case 'S02':
                $hasMix = ((float) $file->chosen_capital_pct + (float) $file->chosen_interest_pct + (float) $file->chosen_power_pct) > 0;
                if (! $file->sector_id || ! $file->taluka_id || (float) $file->final_efci <= 0 || ! $hasMix) {
                    throw ValidationException::withMessages([
                        'stage' => 'S02 Exit Criteria: Sector, Taluka, eFCI estimate, and recommended incentive mix must be captured.',
                    ]);
                }
                break;

            case 'S03':
                if (blank($file->fee_type)) {
                    throw ValidationException::withMessages([
                        'stage' => 'S03 Exit Criteria: Fee terms must be recorded.',
                    ]);
                }
                break;

            case 'S04':
                $pending = $file->documents()
                    ->whereHas('checklistItem', fn ($q) => $q->where('mandatory', true))
                    ->where('status', '!=', 'verified')
                    ->count();
                if ($pending > 0) {
                    throw ValidationException::withMessages([
                        'stage' => "S04 Exit Criteria: {$pending} mandatory document(s) are not yet Verified.",
                    ]);
                }
                break;

            case 'S05':
                if ((float) $file->final_efci <= 0) {
                    throw ValidationException::withMessages([
                        'stage' => 'S05 Exit Criteria: eFCI working must be calculated and ready before filing.',
                    ]);
                }
                break;

            case 'S06':
                if (blank($file->portal_app_no) || ! $file->portal_filed_date) {
                    throw ValidationException::withMessages([
                        'stage' => 'S06 Exit Criteria: Portal application number and filing date must be saved.',
                    ]);
                }
                break;

            case 'S07':
                $openOrUnreplied = $file->queries()
                    ->where(fn ($q) => $q->where('status', 'open')->orWhereNull('reply_on'))
                    ->count();
                if ($openOrUnreplied > 0) {
                    throw ValidationException::withMessages([
                        'stage' => "S07 Exit Criteria: {$openOrUnreplied} government query(ies) are still open or missing a reply date.",
                    ]);
                }
                break;

            case 'S08':
                if (! $file->inspection_date || blank($file->inspection_outcome)) {
                    throw ValidationException::withMessages([
                        'stage' => 'S08 Exit Criteria: Inspection date and outcome must be recorded.',
                    ]);
                }
                break;

            case 'S09':
                $sanctioned = $file->components()
                    ->where('sanctioned_amt', '>', 0)
                    ->whereNotNull('sanction_letter_no')
                    ->whereNotNull('sanction_letter_date')
                    ->count();
                if ($sanctioned === 0) {
                    throw ValidationException::withMessages([
                        'stage' => 'S09 Exit Criteria: Sanction letter number, date, and sanctioned amount per component must be saved.',
                    ]);
                }
                break;

            case 'S10':
                $pendingClaims = $file->claims()->where('claims.status', '!=', 'received')->count();
                if ($pendingClaims > 0) {
                    throw ValidationException::withMessages([
                        'stage' => "S10 Exit Criteria: {$pendingClaims} claim instalment(s) are not yet Received.",
                    ]);
                }
                $unpaidInvoices = $file->invoices()->where('status', '!=', 'paid')->count();
                if ($unpaidInvoices > 0) {
                    throw ValidationException::withMessages([
                        'stage' => "S10 Exit Criteria: {$unpaidInvoices} fee invoice(s) are still unpaid/partial before closing.",
                    ]);
                }
                break;
        }
    }
}
