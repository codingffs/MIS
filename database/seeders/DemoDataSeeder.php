<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Client;
use App\Models\ClientFile;
use App\Models\FileAsset;
use App\Models\GovQuery;
use App\Models\Invoice;
use App\Models\Receipt;
use App\Models\Scheme;
use App\Models\Sector;
use App\Models\Stage;
use App\Models\StageHistory;
use App\Models\Taluka;
use App\Models\Task;
use App\Models\User;
use App\Services\SubsidyCalculatorService;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Client::count() > 0) {
            return;
        }

        $exec = User::where('email', 'exec1@vgipmis.in')->first();
        $partner = User::where('email', 'partner@vgipmis.in')->first();
        $vgip = Scheme::where('code', 'VGIP26')->first();

        $rajkotTaluka = Taluka::where('name', 'Rajkot')->first();
        $dholeraTaluka = Taluka::where('name', 'Dholera')->first();
        $ankleshwarTaluka = Taluka::where('name', 'Ankleshwar')->first();

        $genSector = Sector::where('name', 'General Manufacturing')->first();
        $toysSector = Sector::where('name', 'Toys Manufacturing')->first();
        $chemSector = Sector::where('name', 'Chemicals & Petrochemicals')->first();

        $s07 = Stage::where('code', 'S07')->first();
        $s09 = Stage::where('code', 'S09')->first();
        $s04 = Stage::where('code', 'S04')->first();

        $calc = app(SubsidyCalculatorService::class);

        // 1. Worked Example from PDF Page 6: ₹10 Cr Small unit, Rajkot (Category-B, General)
        $c1 = Client::create([
            'name' => 'Saurashtra Precision Castings Pvt Ltd',
            'constitution' => 'Private Limited',
            'gstin' => '24AABCS1234F1Z5',
            'udyam_no' => 'UDYAM-GJ-20-0012345',
            'promoters' => 'Rameshbhai Patel, Sureshbhai Patel',
            'contact_person' => 'Rameshbhai Patel',
            'contact_email' => 'ramesh@saurashtracastings.in',
            'contact_phone' => '9825111222',
            'address' => 'Plot 42, GIDC Aji, Rajkot',
            'district_id' => $rajkotTaluka->district_id,
            'taluka_id' => $rajkotTaluka->id,
            'created_by' => $exec->id,
        ]);

        $f1 = ClientFile::create([
            'file_no' => 'GIP26/0001',
            'client_id' => $c1->id,
            'scheme_id' => $vgip->id,
            'application_type' => 'new_unit',
            'unit_type' => 'small',
            'sector_id' => $genSector->id,
            'sector_track' => 'general',
            'product' => 'CNC Machined Precision Castings',
            'taluka_id' => $rajkotTaluka->id,
            'docp' => '2026-07-15',
            'project_cost' => 10_00_00_000,
            'pm_all_units_india' => 5_50_00_000,
            'efci_land' => 1_20_00_000,
            'efci_building' => 2_30_00_000,
            'efci_pm' => 5_50_00_000,
            'efci_other' => 0,
            'gfci_actual' => 7_80_00_000,
            'bank_pcc_amt' => 7_80_00_000,
            'term_loan_bank' => 'State Bank of India',
            'term_loan_amount' => 4_68_00_000,
            'term_loan_rate' => 9.50,
            'annual_power_units' => 20_00_000,
            'chosen_capital_pct' => 25.00,
            'chosen_interest_pct' => 10.00,
            'chosen_power_pct' => 25.00,
            'current_stage_id' => $s09->id,
            'stage_entered_at' => now()->subDays(12),
            'assigned_to' => $exec->id,
            'next_action_date' => now()->addDays(3),
            'portal_app_no' => 'GIP/RJK/2026/0891',
            'portal_filed_date' => '2026-09-10',
            'inspection_date' => '2026-10-05',
            'inspection_outcome' => 'Verified Satisfactorily',
            'fee_type' => 'pct_of_subsidy',
            'fee_pct' => 2.00,
        ]);

        $calc->calculate($f1, true);
        $f1->save();

        // Mark sanctioned & create claim schedule for f1
        foreach ($f1->components as $comp) {
            $comp->sanctioned_amt = $comp->eligible_amt;
            $comp->sanction_letter_no = 'DIC/RJK/PEC/2026/' . strtoupper($comp->component);
            $comp->sanction_letter_date = '2026-11-01';
            $comp->save();

            $yr = 1;
            foreach ($comp->yearly_schedule ?? [] as $row) {
                $allocKey = match ($comp->component) {
                    'capital' => 'alloc_capital',
                    'interest' => 'alloc_interest',
                    default => 'alloc_power',
                };
                $amt = (float) ($row[$allocKey] ?? 0);
                if ($amt > 0) {
                    Claim::create([
                        'file_component_id' => $comp->id,
                        'claim_year' => $yr,
                        'period_from' => now()->startOfYear()->addYears($yr - 1)->toDateString(),
                        'period_to' => now()->endOfYear()->addYears($yr - 1)->toDateString(),
                        'due_date' => $yr === 1 ? now()->addDays(20)->toDateString() : now()->addYears($yr - 1)->toDateString(),
                        'claimed_amt' => $yr === 1 ? $amt : 0,
                        'filed_on' => $yr === 1 ? now()->subDays(5)->toDateString() : null,
                        'sanctioned_amt' => $yr === 1 ? $amt : 0,
                        'received_amt' => $yr === 1 && $comp->component === 'capital' ? $amt : 0,
                        'utr' => $yr === 1 && $comp->component === 'capital' ? 'SBIN26311009812' : null,
                        'received_on' => $yr === 1 && $comp->component === 'capital' ? now()->subDays(2)->toDateString() : null,
                        'status' => $yr === 1 && $comp->component === 'capital' ? 'received' : 'scheduled',
                    ]);
                }
                $yr++;
            }
        }

        // 2. Client 2: Selected Thrust (Toys) in Dholera (Category-A), currently in S07 Scrutiny with Open Query
        $c2 = Client::create([
            'name' => 'KiddoPlay Industries LLP',
            'constitution' => 'LLP',
            'gstin' => '24AAKFK5544M1Z2',
            'udyam_no' => 'UDYAM-GJ-01-0098711',
            'promoters' => 'Neha Desai',
            'contact_person' => 'Neha Desai',
            'contact_email' => 'neha@kiddoplay.in',
            'contact_phone' => '9898223344',
            'address' => 'Plot 12, Dholera SIR, Ahmedabad',
            'district_id' => $dholeraTaluka->district_id,
            'taluka_id' => $dholeraTaluka->id,
            'women_flag' => true,
            'startup_flag' => true,
            'created_by' => $exec->id,
        ]);

        $f2 = ClientFile::create([
            'file_no' => 'GIP26/0002',
            'client_id' => $c2->id,
            'scheme_id' => $vgip->id,
            'application_type' => 'new_unit',
            'unit_type' => 'micro',
            'sector_id' => $toysSector->id,
            'sector_track' => 'selected_thrust',
            'thrust_flag' => true,
            'product' => 'Educational Plastic & Wooden Toys',
            'taluka_id' => $dholeraTaluka->id,
            'docp' => '2026-08-01',
            'project_cost' => 3_20_00_000,
            'pm_all_units_india' => 1_80_00_000,
            'efci_building' => 60_00_000,
            'efci_pm' => 1_80_00_000,
            'efci_other' => 20_00_000,
            'gfci_actual' => 2_60_00_000,
            'term_loan_bank' => 'HDFC Bank',
            'term_loan_amount' => 1_50_00_000,
            'term_loan_rate' => 10.25,
            'annual_power_units' => 4_50_000,
            'chosen_capital_pct' => 35.00,
            'chosen_interest_pct' => 15.00,
            'chosen_power_pct' => 15.00,
            'current_stage_id' => $s07->id,
            'stage_entered_at' => now()->subDays(19), // Overdue SLA (15 days)!
            'assigned_to' => $exec->id,
            'next_action_date' => now()->subDays(2), // Overdue follow-up!
            'portal_app_no' => 'GIP/AMD/2026/0412',
            'portal_filed_date' => '2026-10-12',
            'fee_type' => 'both',
            'fee_fixed_amt' => 1_50_000,
            'fee_pct' => 1.50,
        ]);

        $calc->calculate($f2, true);
        $f2->save();

        GovQuery::create([
            'file_id' => $f2->id,
            'query_no' => 'Q-01',
            'raised_on' => now()->subDays(10)->toDateString(),
            'raised_by' => 'DIC Ahmedabad',
            'query_text' => 'Please submit notarised copy of Women Entrepreneur Shareholding & Udyam certificate.',
            'status' => 'open',
            'created_by' => $exec->id,
        ]);

        // 3. Client 3: Chemicals in Ankleshwar (Category-B), currently in S04 Document Collection
        $c3 = Client::create([
            'name' => 'Narmada Specialty Chemicals Ltd',
            'constitution' => 'Public Limited',
            'gstin' => '24AAACN8877P1Z9',
            'udyam_no' => 'UDYAM-GJ-07-0044512',
            'promoters' => 'Vikram Parekh',
            'contact_person' => 'Vikram Parekh',
            'contact_email' => 'vikram@narmadachem.com',
            'contact_phone' => '9724001122',
            'address' => 'Plot 108, GIDC Ankleshwar, Bharuch',
            'district_id' => $ankleshwarTaluka->district_id,
            'taluka_id' => $ankleshwarTaluka->id,
            'thrust_flag' => true,
            'created_by' => $partner->id,
        ]);

        $f3 = ClientFile::create([
            'file_no' => 'GIP26/0003',
            'client_id' => $c3->id,
            'scheme_id' => $vgip->id,
            'application_type' => 'expansion',
            'unit_type' => 'medium',
            'sector_id' => $chemSector->id,
            'sector_track' => 'thrust',
            'thrust_flag' => true,
            'has_etp_cetp' => true,
            'product' => 'Specialty Agrochemical Intermediates',
            'taluka_id' => $ankleshwarTaluka->id,
            'docp' => '2026-09-15',
            'project_cost' => 45_00_00_000,
            'pm_all_units_india' => 38_00_00_000,
            'efci_building' => 6_00_00_000,
            'efci_pm' => 32_00_00_000,
            'efci_other' => 2_00_00_000,
            'gfci_actual' => 40_00_00_000,
            'term_loan_bank' => 'ICICI Bank',
            'term_loan_amount' => 25_00_00_000,
            'term_loan_rate' => 9.75,
            'annual_power_units' => 45_00_000,
            'chosen_capital_pct' => 25.00,
            'chosen_interest_pct' => 10.00,
            'chosen_power_pct' => 25.00,
            'current_stage_id' => $s04->id,
            'stage_entered_at' => now()->subDays(8),
            'assigned_to' => $exec->id,
            'next_action_date' => now()->toDateString(),
            'fee_type' => 'fixed',
            'fee_fixed_amt' => 5_00_000,
        ]);

        $calc->calculate($f3, true);
        $f3->save();

        // Tasks
        Task::create([
            'file_id' => $f2->id,
            'user_id' => $exec->id,
            'title' => 'Reply to DIC Query Q-01 (Women Shareholding)',
            'priority' => 'high',
            'due_on' => now()->subDays(1)->toDateString(),
            'created_by' => $partner->id,
        ]);
        Task::create([
            'file_id' => $f3->id,
            'user_id' => $exec->id,
            'title' => 'Collect GPCB CCA & CETP Membership Certificate',
            'priority' => 'medium',
            'due_on' => now()->addDays(2)->toDateString(),
            'created_by' => $partner->id,
        ]);

        // Invoices & Receipts
        $inv1 = Invoice::create([
            'client_id' => $c1->id,
            'file_id' => $f1->id,
            'invoice_date' => now()->subDays(30)->toDateString(),
            'due_date' => now()->subDays(15)->toDateString(),
            'amount' => 2_50_000,
            'tax_amount' => 45_000,
            'description' => 'Consultancy Engagement & PEC Sanction Fee - GIP26/0001',
        ]);
        Receipt::create([
            'invoice_id' => $inv1->id,
            'client_id' => $c1->id,
            'file_id' => $f1->id,
            'amount' => 1_50_000,
            'receipt_date' => now()->subDays(20)->toDateString(),
            'mode' => 'neft_rtgs',
            'reference_no' => 'UTR26112000451',
            'created_by' => $partner->id,
        ]);

        $inv2 = Invoice::create([
            'client_id' => $c2->id,
            'file_id' => $f2->id,
            'invoice_date' => now()->subDays(15)->toDateString(),
            'due_date' => now()->toDateString(),
            'amount' => 1_50_000,
            'tax_amount' => 27_000,
            'description' => 'Retainer & Application Filing Fee - GIP26/0002',
        ]);
    }
}
