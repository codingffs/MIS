<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientFile;
use App\Models\GovQuery;
use App\Models\Scheme;
use App\Models\Sector;
use App\Models\Stage;
use App\Models\Taluka;
use App\Models\User;
use App\Services\StageWorkflowService;
use App\Services\SubsidyCalculatorService;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubsidyCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MasterDataSeeder::class);
    }

    public function test_worked_example_small_unit_rajkot_category_b(): void
    {
        $rajkot = Taluka::where('name', 'Rajkot')->firstOrFail();
        $general = Sector::where('name', 'General Manufacturing')->firstOrFail();
        $vgip = Scheme::where('code', 'VGIP26')->firstOrFail();

        $client = Client::create([
            'name' => 'Rajkot Test Unit',
            'taluka_id' => $rajkot->id,
        ]);

        $file = ClientFile::create([
            'client_id' => $client->id,
            'scheme_id' => $vgip->id,
            'unit_type' => 'small',
            'sector_id' => $general->id,
            'sector_track' => 'general',
            'taluka_id' => $rajkot->id,
            'docp' => '2026-07-01',
            'project_cost' => 10_00_00_000,
            'pm_all_units_india' => 5_50_00_000,
            'efci_building' => 2_30_00_000,
            'efci_pm' => 5_50_00_000,
            'gfci_actual' => 7_80_00_000,
            'term_loan_amount' => 4_68_00_000,
            'term_loan_rate' => 9.50,
            'annual_power_units' => 20_00_000,
            'chosen_capital_pct' => 25,
            'chosen_interest_pct' => 10,
            'chosen_power_pct' => 25,
        ]);

        $res = app(SubsidyCalculatorService::class)->calculate($file, true);

        // Final EFCI = 7.80 Cr
        $this->assertEquals(7_80_00_000.0, $res['final_efci']);
        // Payable = 2.73 Cr, Gross = 3.73 Cr, Lapsed = 1.00 Cr
        $this->assertEquals(2_73_00_000.0, $res['totals']['total_payable']);
        $this->assertEquals(3_73_00_000.0, $res['totals']['gross_claims']);
        $this->assertEquals(1_00_00_000.0, $res['totals']['total_lapsed']);
        // Year 1: Capital 0.39 Cr applied first, remaining 0.156 Cr from interest/power = 0.546 Cr
        $this->assertEquals(39_00_000.0, $res['yearly_schedule'][0]['alloc_capital']);
        $this->assertEquals(54_60_000.0, $res['yearly_schedule'][0]['payable']);
    }

    public function test_mega_jobs_test_and_fallback_to_large(): void
    {
        $calc = app(SubsidyCalculatorService::class);

        // GFCI 2000 Cr needs 250 + 50 * floor((2000-1000)/200) = 500 jobs
        $pass = $calc->classifyEnterprise(1500 * SubsidyCalculatorService::CRORE, 2000 * SubsidyCalculatorService::CRORE, 'thrust', 500);
        $this->assertEquals('mega', $pass['unit_type']);
        $this->assertEquals(500, $pass['required_jobs']);

        $fail = $calc->classifyEnterprise(1500 * SubsidyCalculatorService::CRORE, 2000 * SubsidyCalculatorService::CRORE, 'thrust', 450);
        $this->assertEquals('large', $fail['unit_type']);
    }

    public function test_msme_in_thrust_uses_general_but_selected_thrust_applies(): void
    {
        $calc = app(SubsidyCalculatorService::class);
        $this->assertEquals('general', $calc->resolveEffectiveSectorTrack('small', 'thrust'));
        $this->assertEquals('selected_thrust', $calc->resolveEffectiveSectorTrack('small', 'selected_thrust'));
        $this->assertEquals('thrust', $calc->resolveEffectiveSectorTrack('large', 'thrust'));
    }

    public function test_stage_workflow_blocks_open_query_and_requires_remark_for_side_state(): void
    {
        $rajkot = Taluka::where('name', 'Rajkot')->firstOrFail();
        $vgip = Scheme::where('code', 'VGIP26')->firstOrFail();
        $exec = User::where('email', 'exec1@vgipmis.in')->firstOrFail();
        $s07 = Stage::where('code', 'S07')->firstOrFail();
        $s08 = Stage::where('code', 'S08')->firstOrFail();
        $onHold = Stage::where('code', 'ON_HOLD')->firstOrFail();

        $client = Client::create(['name' => 'Workflow Test Co', 'taluka_id' => $rajkot->id]);
        $file = ClientFile::create([
            'client_id' => $client->id,
            'scheme_id' => $vgip->id,
            'taluka_id' => $rajkot->id,
            'current_stage_id' => $s07->id,
            'assigned_to' => $exec->id,
        ]);

        GovQuery::create([
            'file_id' => $file->id,
            'query_no' => 'Q-01',
            'raised_on' => now()->toDateString(),
            'query_text' => 'Need CA certificate',
            'status' => 'open',
        ]);

        $workflow = app(StageWorkflowService::class);

        // Moving S07 -> S08 with open query must fail
        try {
            $workflow->transition($file, $s08, $exec, 'Moving forward');
            $this->fail('Expected ValidationException for open query.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stage', $e->errors());
        }

        // Moving to ON_HOLD without remark must fail
        try {
            $workflow->transition($file, $onHold, $exec, '');
            $this->fail('Expected ValidationException for missing remark.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('remark', $e->errors());
        }
    }
}
