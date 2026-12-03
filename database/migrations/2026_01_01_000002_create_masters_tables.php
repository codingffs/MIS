<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('talukas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained('districts')->cascadeOnDelete();
            $table->string('name');
            $table->enum('category', ['A', 'B'])->default('B');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['district_id', 'name']);
        });

        Schema::create('sectors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('track', ['general', 'thrust', 'selected_thrust'])->default('general');
            $table->boolean('requires_etp_cetp')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('schemes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_addon')->default(false);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('scheme_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->cascadeOnDelete();
            $table->enum('unit_type', ['micro', 'small', 'medium', 'large', 'mega', 'ultra_mega']);
            $table->enum('sector_track', ['general', 'thrust', 'selected_thrust']);
            $table->enum('taluka_category', ['A', 'B']);
            $table->decimal('capital_subsidy_pct', 5, 2)->default(0);
            $table->unsignedTinyInteger('capital_paid_over_years')->default(5);
            $table->boolean('capital_lump_sum_year1')->default(false);
            $table->decimal('interest_subsidy_pct', 5, 2)->default(7.00);
            $table->decimal('interest_extra_special_pct', 5, 2)->default(1.00);
            $table->unsignedTinyInteger('interest_years')->default(5);
            $table->decimal('interest_cap_pct', 5, 2)->default(10.00);
            $table->decimal('power_rate_per_unit', 6, 2)->default(1.00);
            $table->unsignedTinyInteger('power_years')->default(5);
            $table->decimal('power_cap_pct', 5, 2)->default(25.00);
            $table->decimal('annual_ceiling_pct', 5, 2)->default(0);
            $table->decimal('annual_ceiling_year1_pct', 5, 2)->nullable();
            $table->decimal('annual_ceiling_subsequent_pct', 5, 2)->nullable();
            $table->decimal('annual_ceiling_max_cr', 12, 2)->nullable();
            $table->decimal('overall_ceiling_pct', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['scheme_id', 'unit_type', 'sector_track', 'taluka_category'], 'scheme_rate_unique');
        });

        Schema::create('stages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('owner_role', 32)->nullable();
            $table->unsignedSmallInteger('sla_days')->nullable();
            $table->text('exit_criteria_summary')->nullable();
            $table->boolean('is_side_state')->default(false);
            $table->boolean('is_repeatable')->default(false);
            $table->boolean('requires_partner_approval')->default(false);
            $table->timestamps();
        });

        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scheme_id')->constrained('schemes')->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 64)->default('General');
            $table->boolean('mandatory')->default(true);
            $table->boolean('has_expiry')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_items');
        Schema::dropIfExists('stages');
        Schema::dropIfExists('scheme_rates');
        Schema::dropIfExists('schemes');
        Schema::dropIfExists('sectors');
        Schema::dropIfExists('talukas');
        Schema::dropIfExists('districts');
    }
};
