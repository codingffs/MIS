<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('constitution', 64)->nullable();
            $table->string('gstin', 20)->nullable()->index();
            $table->string('udyam_no', 32)->nullable()->index();
            $table->string('pan', 16)->nullable();
            $table->text('promoters')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('district_id')->nullable()->constrained('districts')->nullOnDelete();
            $table->foreignId('taluka_id')->nullable()->constrained('talukas')->nullOnDelete();
            $table->enum('taluka_category', ['A', 'B'])->default('B');
            $table->boolean('women_flag')->default(false);
            $table->boolean('first_gen_flag')->default(false);
            $table->boolean('startup_flag')->default(false);
            $table->boolean('thrust_flag')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->string('file_no', 32)->unique();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->enum('application_type', ['new_unit', 'expansion', 'addon'])->default('new_unit');
            $table->enum('unit_type', ['micro', 'small', 'medium', 'large', 'mega', 'ultra_mega'])->default('small');
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->enum('sector_track', ['general', 'thrust', 'selected_thrust'])->default('general');
            $table->boolean('thrust_flag')->default(false);
            $table->string('product')->nullable();
            $table->foreignId('taluka_id')->nullable()->constrained('talukas')->nullOnDelete();
            $table->enum('taluka_category', ['A', 'B'])->default('B');
            $table->date('docp')->nullable();
            $table->enum('scheme_option', ['vgip_2026', 'aatmanirbhar_old'])->default('vgip_2026');
            $table->boolean('is_self_financed')->default(false);

            // Investment & Classification metrics (in INR)
            $table->decimal('project_cost', 16, 2)->default(0);
            $table->decimal('pm_all_units_india', 16, 2)->default(0);
            $table->decimal('connected_load_mw', 8, 2)->default(0);
            $table->unsignedInteger('direct_jobs')->default(0);
            $table->boolean('has_etp_cetp')->default(false);
            $table->decimal('gujarat_workforce_pct', 5, 2)->default(85.00);
            $table->decimal('gujarat_managerial_pct', 5, 2)->default(60.00);

            // EFCI Breakup & Verification (in INR)
            $table->decimal('efci_land', 16, 2)->default(0);
            $table->decimal('efci_building', 16, 2)->default(0);
            $table->decimal('efci_pm', 16, 2)->default(0);
            $table->decimal('efci_other', 16, 2)->default(0);
            $table->decimal('efci_total', 16, 2)->default(0);
            $table->decimal('gfci_actual', 16, 2)->default(0);
            $table->decimal('bank_pcc_amt', 16, 2)->nullable();
            $table->decimal('ca_cert_amt', 16, 2)->nullable();
            $table->decimal('dic_verified_amt', 16, 2)->nullable();
            $table->decimal('final_efci', 16, 2)->default(0);

            // Loan & Power Assumptions
            $table->string('term_loan_bank')->nullable();
            $table->decimal('term_loan_amount', 16, 2)->default(0);
            $table->decimal('term_loan_rate', 5, 2)->default(9.50);
            $table->unsignedBigInteger('annual_power_units')->default(0);

            // Chosen Incentive Mix (% of EFCI)
            $table->decimal('chosen_capital_pct', 5, 2)->default(0);
            $table->decimal('chosen_interest_pct', 5, 2)->default(0);
            $table->decimal('chosen_power_pct', 5, 2)->default(0);

            // Stage & Ownership
            $table->foreignId('current_stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->timestamp('stage_entered_at')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('next_action_date')->nullable();
            $table->enum('status', ['active', 'on_hold', 'rejected', 'dropped', 'closed'])->default('active');
            $table->text('status_reason')->nullable();

            // Key Computed Dates & Portal References
            $table->date('pec_deadline')->nullable();
            $table->date('extended_investment_end')->nullable();
            $table->date('fec_deadline')->nullable();
            $table->string('ic_registration_no', 64)->nullable();
            $table->date('ic_registration_date')->nullable();
            $table->string('portal_app_no', 64)->nullable();
            $table->date('portal_filed_date')->nullable();
            $table->date('inspection_date')->nullable();
            $table->string('inspection_outcome')->nullable();

            // Engagement Fee Terms
            $table->enum('fee_type', ['fixed', 'pct_of_subsidy', 'both'])->default('pct_of_subsidy');
            $table->decimal('fee_fixed_amt', 14, 2)->default(0);
            $table->decimal('fee_pct', 5, 2)->default(2.00);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('file_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $table->enum('asset_head', [
                'factory_building',
                'admin_building',
                'technology_ip',
                'dg_set',
                'project_infra',
                'excluded_item',
            ]);
            $table->string('description');
            $table->string('vendor')->nullable();
            $table->string('invoice_no', 64)->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('payment_date')->nullable();
            $table->decimal('amount', 16, 2)->default(0);
            $table->decimal('rb_schedule_amt', 16, 2)->nullable();
            $table->boolean('is_inside_premises')->default(true);
            $table->enum('tag', ['eligible', 'limited', 'excluded'])->default('eligible');
            $table->decimal('eligible_amount', 16, 2)->default(0);
            $table->string('exclusion_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('file_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $table->enum('component', ['capital', 'interest', 'power', 'addon']);
            $table->string('addon_name')->nullable();
            $table->decimal('chosen_pct', 5, 2)->default(0);
            $table->decimal('eligible_amt', 16, 2)->default(0);
            $table->decimal('sanctioned_amt', 16, 2)->default(0);
            $table->string('sanction_letter_no', 64)->nullable();
            $table->date('sanction_letter_date')->nullable();
            $table->json('yearly_schedule')->nullable();
            $table->timestamps();
        });

        Schema::create('stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->constrained('stages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remark')->nullable();
            $table->timestamp('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stage_history');
        Schema::dropIfExists('file_components');
        Schema::dropIfExists('file_assets');
        Schema::dropIfExists('files');
        Schema::dropIfExists('clients');
    }
};
