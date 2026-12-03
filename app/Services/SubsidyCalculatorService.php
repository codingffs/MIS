<?php

namespace App\Services;

use App\Models\ClientFile;
use App\Models\FileComponent;
use App\Models\SchemeRate;
use Carbon\Carbon;

class SubsidyCalculatorService
{
    public const CRORE = 10_000_000;

    /**
     * Step 1: Classify enterprise size based on P&M across all units (INR) and total GFCI (INR).
     */
    public function classifyEnterprise(
        float $pmAllUnitsInr,
        float $totalGfciInr,
        string $sectorTrack,
        int $directJobs
    ): array {
        $pmCr = $pmAllUnitsInr / self::CRORE;
        $gfciCr = $totalGfciInr / self::CRORE;
        $notes = [];

        if ($gfciCr >= 10000 && in_array($sectorTrack, ['thrust', 'selected_thrust'], true)) {
            $requiredJobs = 3000 + 500 * (int) floor(($gfciCr - 10000) / 5000);
            if ($directJobs >= $requiredJobs) {
                return ['unit_type' => 'ultra_mega', 'required_jobs' => $requiredJobs, 'notes' => $notes];
            }
            $notes[] = "Missed Ultra-Mega jobs test ({$directJobs} < {$requiredJobs}); checking fallback.";
        }

        if ($gfciCr >= 1000 && in_array($sectorTrack, ['thrust', 'selected_thrust'], true)) {
            $requiredJobs = 250 + 50 * (int) floor(($gfciCr - 1000) / 200);
            if ($directJobs >= $requiredJobs) {
                return ['unit_type' => 'mega', 'required_jobs' => $requiredJobs, 'notes' => $notes];
            }
            $notes[] = "Missed Mega jobs test ({$directJobs} < {$requiredJobs}); falling back to Large track.";
            return ['unit_type' => 'large', 'required_jobs' => $requiredJobs, 'notes' => $notes];
        }

        if ($pmCr > 125) {
            return ['unit_type' => 'large', 'required_jobs' => 0, 'notes' => $notes];
        }
        if ($pmCr > 25) {
            return ['unit_type' => 'medium', 'required_jobs' => 0, 'notes' => $notes];
        }
        if ($pmCr > 2.5) {
            return ['unit_type' => 'small', 'required_jobs' => 0, 'notes' => $notes];
        }

        return ['unit_type' => 'micro', 'required_jobs' => 0, 'notes' => $notes];
    }

    /**
     * Step 3: Effective sector track (MSME in Thrust stays on General; Selected Thrust applies to all sizes).
     */
    public function resolveEffectiveSectorTrack(string $unitType, string $rawTrack): string
    {
        if ($rawTrack === 'selected_thrust') {
            return 'selected_thrust';
        }
        if ($rawTrack === 'thrust' && in_array($unitType, ['micro', 'small', 'medium'], true)) {
            return 'general';
        }
        return $rawTrack;
    }

    /**
     * Compute key policy deadlines from DoCP, unit type, and P&M.
     */
    public function computeDates(ClientFile $file): array
    {
        if (! $file->docp) {
            return [
                'pec_deadline' => null,
                'extended_investment_end' => null,
                'fec_deadline' => null,
            ];
        }

        $docp = Carbon::parse($file->docp);
        $isMsme = in_array($file->unit_type, ['micro', 'small', 'medium'], true);
        $pmCr = (float) $file->pm_all_units_india / self::CRORE;
        $gfciCr = (float) $file->gfci_actual / self::CRORE;

        $pecDeadline = $isMsme ? $docp->copy()->addMonths(6) : $docp->copy()->addMonths(3);

        if ($isMsme) {
            $extMonths = $pmCr <= 50 ? 12 : 18;
        } else {
            if ($gfciCr >= 10000) {
                $extMonths = 48;
            } elseif ($gfciCr >= 1000) {
                $extMonths = 36;
            } elseif ($gfciCr >= 500) {
                $extMonths = 24;
            } else {
                $extMonths = 18;
            }
        }

        $extEnd = $docp->copy()->addMonths($extMonths);
        $fecDeadline = $isMsme ? $extEnd->copy()->addMonths(6) : $extEnd->copy()->addMonths(3);

        return [
            'pec_deadline' => $pecDeadline->toDateString(),
            'extended_investment_end' => $extEnd->toDateString(),
            'fec_deadline' => $fecDeadline->toDateString(),
        ];
    }

    /**
     * Step 4: Recompute EFCI from asset register lines (if present) and determine Final EFCI.
     */
    public function computeEfci(ClientFile $file): float
    {
        $assets = $file->assets()->get();
        if ($assets->isNotEmpty()) {
            $pmTotal = (float) $file->efci_pm;
            $building = 0.0;
            $other = 0.0;
            $isMsme = in_array($file->unit_type, ['micro', 'small', 'medium'], true);
            $extEnd = $file->extended_investment_end ? Carbon::parse($file->extended_investment_end) : null;

            foreach ($assets as $asset) {
                $amt = (float) $asset->amount;
                $paid = $asset->payment_date ? Carbon::parse($asset->payment_date) : null;

                if ($paid && $paid->lt(Carbon::parse('2026-01-01'))) {
                    $asset->tag = 'excluded';
                    $asset->eligible_amount = 0;
                    $asset->exclusion_reason = 'Paid before 01.01.2026';
                    $asset->saveQuietly();
                    continue;
                }
                if ($paid && $extEnd && $paid->gt($extEnd)) {
                    $asset->tag = 'excluded';
                    $asset->eligible_amount = 0;
                    $asset->exclusion_reason = 'Paid after extended investment period';
                    $asset->saveQuietly();
                    continue;
                }

                $eligible = match ($asset->asset_head) {
                    'factory_building' => $amt,
                    'admin_building' => $asset->rb_schedule_amt ? min($amt, (float) $asset->rb_schedule_amt) : $amt,
                    'technology_ip' => $pmTotal > 0 ? min($amt, $pmTotal * 0.10) : $amt,
                    'dg_set' => $amt,
                    'project_infra' => $isMsme
                        ? $amt * 0.50
                        : ($asset->is_inside_premises ? $amt : $amt * 0.20),
                    default => 0.0,
                };

                $asset->eligible_amount = round($eligible, 2);
                if ($eligible <= 0) {
                    $asset->tag = 'excluded';
                } elseif ($eligible < $amt) {
                    $asset->tag = 'limited';
                } else {
                    $asset->tag = 'eligible';
                }
                $asset->saveQuietly();

                if (in_array($asset->asset_head, ['factory_building', 'admin_building'], true)) {
                    $building += $eligible;
                } else {
                    $other += $eligible;
                }
            }

            if ($building > 0 || $other > 0) {
                $file->efci_building = round($building, 2);
                $file->efci_other = round($other, 2);
            }
        }

        $efciTotal = (float) $file->efci_building + (float) $file->efci_pm + (float) $file->efci_other;
        $file->efci_total = round($efciTotal, 2);

        $candidates = array_filter([
            (float) $file->gfci_actual ?: null,
            $file->is_self_financed ? ((float) $file->ca_cert_amt ?: null) : ((float) $file->bank_pcc_amt ?: null),
            (float) $file->dic_verified_amt ?: null,
        ], fn ($v) => $v !== null && $v > 0);

        $finalEfci = ! empty($candidates) ? min($candidates) : $efciTotal;
        if ($efciTotal > 0 && $finalEfci > $efciTotal) {
            $finalEfci = $efciTotal;
        }

        return round($finalEfci, 2);
    }

    /**
     * Full 5-step GIP 2026 calculation: returns summary, eligibility flags, and 3-layer yearly schedule.
     */
    public function calculate(ClientFile $file, bool $persistComponents = false): array
    {
        $client = $file->client;
        $sector = $file->sector;

        // Eligibility checks
        $flags = [];
        if ($sector && $sector->requires_etp_cetp && ! $file->has_etp_cetp) {
            $flags[] = [
                'type' => 'blocking',
                'message' => 'Chemical/Pharma unit requires captive ETP or CETP access.',
            ];
        }
        if ((float) $file->gujarat_workforce_pct < 85) {
            $flags[] = [
                'type' => 'warning',
                'message' => 'Gujarat resident workforce is below mandatory 85%.',
            ];
        }
        if ((float) $file->gujarat_managerial_pct < 60) {
            $flags[] = [
                'type' => 'warning',
                'message' => 'Gujarat managerial/supervisory staff is below mandatory 60%.',
            ];
        }
        if ($file->docp && Carbon::parse($file->docp)->lt(Carbon::parse('2026-06-01'))) {
            $flags[] = [
                'type' => 'blocking',
                'message' => 'DoCP must be on or after 01.06.2026 for GIP 2026.',
            ];
        }
        if ($file->scheme_option === 'aatmanirbhar_old' && $file->docp && Carbon::parse($file->docp)->gt(Carbon::parse('2027-10-04'))) {
            $flags[] = [
                'type' => 'blocking',
                'message' => 'Old Aatmanirbhar option is only allowed if DoCP is on or before 04.10.2027.',
            ];
        }
        if (in_array($file->unit_type, ['large', 'mega', 'ultra_mega'], true) && $file->docp && $file->ic_registration_date && Carbon::parse($file->ic_registration_date)->gt(Carbon::parse($file->docp))) {
            $flags[] = [
                'type' => 'warning',
                'message' => 'Large+ units must register with the Industries Commissionerate before DoCP.',
            ];
        }

        // Step 1 & 3
        $rawTrack = $sector?->track ?? $file->sector_track ?? 'general';
        $classification = $this->classifyEnterprise(
            (float) $file->pm_all_units_india,
            (float) ($file->gfci_actual ?: $file->project_cost),
            $rawTrack,
            (int) $file->direct_jobs
        );
        $unitType = $file->unit_type ?: $classification['unit_type'];
        $effectiveTrack = $this->resolveEffectiveSectorTrack($unitType, $rawTrack);

        // Dates
        $dates = $this->computeDates($file);
        if ($dates['extended_investment_end']) {
            $file->pec_deadline = $dates['pec_deadline'];
            $file->extended_investment_end = $dates['extended_investment_end'];
            $file->fec_deadline = $dates['fec_deadline'];
        }

        // Step 4: EFCI
        $efci = $this->computeEfci($file);
        $file->final_efci = $efci;

        // Step 5: Lookup SchemeRate
        $talukaCat = $file->taluka_category ?: ($client?->taluka_category ?? 'B');
        $rate = SchemeRate::where('scheme_id', $file->scheme_id)
            ->where('unit_type', $unitType)
            ->where('sector_track', $effectiveTrack)
            ->where('taluka_category', $talukaCat)
            ->first();

        if (! $rate) {
            $rate = SchemeRate::where('unit_type', $unitType)
                ->where('sector_track', $effectiveTrack)
                ->where('taluka_category', $talukaCat)
                ->first();
        }

        if (! $rate || $efci <= 0) {
            return [
                'unit_type' => $unitType,
                'effective_track' => $effectiveTrack,
                'taluka_category' => $talukaCat,
                'final_efci' => $efci,
                'flags' => $flags,
                'yearly_schedule' => [],
                'totals' => [
                    'capital_eligible' => 0,
                    'interest_eligible' => 0,
                    'power_eligible' => 0,
                    'gross_claims' => 0,
                    'overall_ceiling' => 0,
                    'total_payable' => 0,
                    'total_lapsed' => 0,
                ],
            ];
        }

        // Component Calculations
        $capitalPct = (float) ($file->chosen_capital_pct > 0 ? min($file->chosen_capital_pct, $rate->capital_subsidy_pct) : $rate->capital_subsidy_pct);
        $capitalTotal = $efci * ($capitalPct / 100);
        $capitalYears = max(1, (int) $rate->capital_paid_over_years);

        // Interest: 7% + 1% special on term loan, capped at interest_cap_pct * EFCI
        $isSpecial = $client && ($client->women_flag || $client->startup_flag || $client->first_gen_flag);
        $interestRatePct = (float) $rate->interest_subsidy_pct + ($isSpecial ? (float) $rate->interest_extra_special_pct : 0);
        // Unit must bear at least 2% itself
        $maxAllowedInterest = max(0, (float) $file->term_loan_rate - 2.0);
        $effectiveInterestRate = min($interestRatePct, $maxAllowedInterest > 0 ? $maxAllowedInterest : $interestRatePct);
        $annualInterestClaim = (float) $file->term_loan_amount * ($effectiveInterestRate / 100);
        $interestCapAmt = $efci * ((float) $rate->interest_cap_pct / 100);
        $interestYears = max(1, (int) $rate->interest_years);

        // Power: ₹2 (A) or ₹1 (B) per unit, capped at power_cap_pct * EFCI
        $powerRate = (float) $rate->power_rate_per_unit;
        $annualPowerClaim = (float) $file->annual_power_units * $powerRate;
        $powerCapAmt = $efci * ((float) $rate->power_cap_pct / 100);
        $powerYears = max(1, (int) $rate->power_years);

        $benefitYears = max($capitalYears, $interestYears, $powerYears);
        $overallCeiling = $efci * ((float) $rate->overall_ceiling_pct / 100);

        $paidSoFar = 0.0;
        $interestUsed = 0.0;
        $powerUsed = 0.0;

        $totalPayableCapital = 0.0;
        $totalPayableInterest = 0.0;
        $totalPayablePower = 0.0;
        $totalGross = 0.0;
        $totalLapsed = 0.0;
        $schedule = [];

        for ($y = 1; $y <= $benefitYears; $y++) {
            // Capital instalment
            $capDue = 0.0;
            if ($rate->capital_lump_sum_year1) {
                $capDue = $y === 1 ? $capitalTotal : 0.0;
            } elseif ($y <= $capitalYears) {
                $capDue = $capitalTotal / $capitalYears;
            }

            // Interest claim within Layer 1 component cap
            $intDue = 0.0;
            if ($y <= $interestYears && $interestUsed < $interestCapAmt) {
                $intDue = min($annualInterestClaim, $interestCapAmt - $interestUsed);
                $interestUsed += $intDue;
            }

            // Power claim within Layer 1 component cap
            $powDue = 0.0;
            if ($y <= $powerYears && $powerUsed < $powerCapAmt) {
                $powDue = min($annualPowerClaim, $powerCapAmt - $powerUsed);
                $powerUsed += $powDue;
            }

            $dueY = $capDue + $intDue + $powDue;

            // Layer 2: Annual ceiling
            if ($rate->annual_ceiling_year1_pct !== null && $rate->annual_ceiling_subsequent_pct !== null) {
                $annualPct = $y === 1 ? (float) $rate->annual_ceiling_year1_pct : (float) $rate->annual_ceiling_subsequent_pct;
            } else {
                $annualPct = (float) $rate->annual_ceiling_pct;
            }

            $limitY = $annualPct > 0 ? $efci * ($annualPct / 100) : $overallCeiling;
            if ($rate->annual_ceiling_max_cr !== null && (float) $rate->annual_ceiling_max_cr > 0) {
                $limitY = min($limitY, (float) $rate->annual_ceiling_max_cr * self::CRORE);
            }

            // Overall remaining ceiling
            $remainingOverall = max(0.0, $overallCeiling - $paidSoFar);
            $payableY = min($dueY, $limitY, $remainingOverall);

            // Layer 3: Allocate payableY: capital first, then interest, then power
            $allocCap = min($capDue, $payableY);
            $remAfterCap = $payableY - $allocCap;
            $allocInt = min($intDue, $remAfterCap);
            $remAfterInt = $remAfterCap - $allocInt;
            $allocPow = min($powDue, $remAfterInt);

            $lapsedY = max(0.0, $dueY - $payableY);
            $shortfallWarning = $dueY < $limitY && $remainingOverall > $dueY;

            if ($shortfallWarning) {
                $flags[] = [
                    'type' => 'info',
                    'message' => "Year {$y}: Claims (₹" . number_format($dueY / self::CRORE, 2) . " Cr) fall below annual ceiling (₹" . number_format($limitY / self::CRORE, 2) . " Cr) — shortfall cannot be carried forward.",
                ];
            }

            $paidSoFar += $payableY;
            $totalGross += $dueY;
            $totalLapsed += $lapsedY;
            $totalPayableCapital += $allocCap;
            $totalPayableInterest += $allocInt;
            $totalPayablePower += $allocPow;

            $schedule[] = [
                'year' => $y,
                'cap_due' => round($capDue, 2),
                'int_due' => round($intDue, 2),
                'pow_due' => round($powDue, 2),
                'due' => round($dueY, 2),
                'annual_limit' => round($limitY, 2),
                'payable' => round($payableY, 2),
                'alloc_capital' => round($allocCap, 2),
                'alloc_interest' => round($allocInt, 2),
                'alloc_power' => round($allocPow, 2),
                'lapsed' => round($lapsedY, 2),
                'shortfall_below_limit' => $shortfallWarning,
            ];
        }

        if ($persistComponents && $file->exists) {
            $this->syncFileComponents($file, [
                'capital' => ['pct' => $capitalPct, 'eligible' => round($totalPayableCapital, 2), 'schedule' => $schedule],
                'interest' => ['pct' => (float) $rate->interest_cap_pct, 'eligible' => round($totalPayableInterest, 2), 'schedule' => $schedule],
                'power' => ['pct' => (float) $rate->power_cap_pct, 'eligible' => round($totalPayablePower, 2), 'schedule' => $schedule],
            ]);
        }

        return [
            'unit_type' => $unitType,
            'effective_track' => $effectiveTrack,
            'taluka_category' => $talukaCat,
            'final_efci' => $efci,
            'flags' => $flags,
            'yearly_schedule' => $schedule,
            'totals' => [
                'capital_eligible' => round($totalPayableCapital, 2),
                'interest_eligible' => round($totalPayableInterest, 2),
                'power_eligible' => round($totalPayablePower, 2),
                'gross_claims' => round($totalGross, 2),
                'overall_ceiling' => round($overallCeiling, 2),
                'total_payable' => round($paidSoFar, 2),
                'total_lapsed' => round($totalLapsed, 2),
            ],
        ];
    }

    protected function syncFileComponents(ClientFile $file, array $data): void
    {
        foreach ($data as $component => $info) {
            FileComponent::updateOrCreate(
                ['file_id' => $file->id, 'component' => $component, 'addon_name' => null],
                [
                    'chosen_pct' => $info['pct'],
                    'eligible_amt' => $info['eligible'],
                    'yearly_schedule' => $info['schedule'],
                ]
            );
        }
    }
}
