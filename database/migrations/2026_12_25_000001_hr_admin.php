<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HR and admin, the remaining part (design 7.15, plan step S51).
 *
 * The tables come from batch B9 (holidays, job_posts, applicants, performance_reviews, asset_custodies,
 * asset_maintenances, travel_requests, vehicles). This adds what their screens and rules need:
 *  - a job post's code, stage, dates, type, place and salary range; an applicant's application details, interview,
 *    offer and the employee made on hiring;
 *  - a review's date, stage and notes; a custody's quantity and condition; a repair's type, work and the expense
 *    that paid it; a trip's destination, mode, cost, approval and settlement; a vehicle's other papers;
 *  - a manual journal entry keeps its branch (journal_entries.branch_id already exists);
 *  - a new party type, 'service' (service provider), for repairs and servicing;
 *  - settings: days before a paper expires or a service falls due to show it, and whether leave days skip holidays.
 */
return new class extends Migration
{
    private array $settings = [
        // Days ahead that a vehicle paper's expiry, a service due date or a job post's closing shows on the desk.
        ['hr.alert_days', '30', 'number'],
        // 1: a leave application counts working days only, leaving out the holidays on the holiday list.
        ['hr.leave_skip_holidays', '1', 'boolean'],
    ];

    private array $types = ['customer', 'supplier', 'buyer', 'factory', 'forwarder', 'cnf', 'bank', 'lab', 'agent', 'hotel', 'transport', 'inspection'];

    public function up(): void
    {
        Schema::table('job_posts', function (Blueprint $t) {
            $t->string('code', 30)->nullable()->after('id');
            $t->string('employment_type', 20)->nullable()->after('designation_id');
            $t->string('location', 191)->nullable()->after('employment_type');
            $t->date('opens_on')->nullable()->after('vacancies');
            $t->decimal('salary_from', 20, 2)->nullable()->after('closes_on');
            $t->decimal('salary_to', 20, 2)->nullable()->after('salary_from');
            $t->text('description')->nullable()->after('salary_to');
            $t->string('stage', 20)->default('open')->after('description');
            $t->string('closed_reason', 191)->nullable()->after('stage');
            $t->index('stage');
        });
        Schema::table('applicants', function (Blueprint $t) {
            $t->date('applied_on')->nullable()->after('job_post_id');
            $t->string('source', 20)->nullable()->after('cv_path');
            $t->string('current_company', 191)->nullable()->after('source');
            $t->decimal('experience_years', 4, 1)->nullable()->after('current_company');
            $t->decimal('expected_salary', 20, 2)->nullable()->after('experience_years');
            $t->dateTime('interview_at')->nullable()->after('stage');
            $t->decimal('interview_score', 7, 4)->nullable()->after('interview_at');
            $t->decimal('offered_salary', 20, 2)->nullable()->after('interview_score');
            $t->date('joining_on')->nullable()->after('offered_salary');
            $t->string('rejection_reason', 191)->nullable()->after('joining_on');
            $t->foreignId('employee_id')->nullable()->after('rejection_reason')->constrained('employees')->nullOnDelete();
            $t->text('remarks')->nullable()->after('employee_id');
            $t->index('stage');
        });
        Schema::table('performance_reviews', function (Blueprint $t) {
            $t->date('reviewed_on')->nullable()->after('reviewer_id');
            $t->string('rating', 30)->nullable()->after('score');
            $t->text('strengths')->nullable()->after('comment');
            $t->text('improvements')->nullable()->after('strengths');
            $t->text('goals')->nullable()->after('improvements');
            $t->string('stage', 20)->default('draft')->after('goals');
            $t->timestamp('finalised_at')->nullable()->after('stage');
            $t->index(['employee_id', 'period']);
        });
        Schema::table('asset_custodies', function (Blueprint $t) {
            $t->unsignedInteger('qty')->default(1)->after('employee_id');
            $t->string('purpose', 191)->nullable()->after('location');
            $t->string('condition_out', 20)->nullable()->after('given_on');
            $t->string('condition_in', 20)->nullable()->after('returned_on');
            $t->string('return_note', 191)->nullable()->after('condition_in');
            $t->index(['asset_id', 'returned_on']);
        });
        Schema::table('asset_maintenances', function (Blueprint $t) {
            $t->string('type', 20)->nullable()->after('asset_id');
            $t->string('work_done', 191)->nullable()->after('vendor_id');
            $t->string('invoice_no', 60)->nullable()->after('cost');
            $t->foreignId('expense_id')->nullable()->after('next_due_on')->constrained('expenses')->nullOnDelete();
            $t->text('remarks')->nullable()->after('expense_id');
        });
        Schema::table('travel_requests', function (Blueprint $t) {
            $t->string('code', 30)->nullable()->after('id');
            $t->string('destination', 191)->nullable()->after('purpose');
            $t->string('travel_mode', 20)->nullable()->after('to_on');
            $t->foreignId('vehicle_id')->nullable()->after('travel_mode')->constrained('vehicles')->nullOnDelete();
            $t->decimal('estimated_cost', 20, 2)->default(0)->after('vehicle_id');
            $t->string('stage', 20)->default('pending')->after('advance');
            $t->foreignId('approved_by')->nullable()->after('stage')->constrained('admins')->nullOnDelete();
            $t->timestamp('approved_at')->nullable()->after('approved_by');
            $t->string('reject_reason', 191)->nullable()->after('approved_at');
            $t->decimal('actual_cost', 20, 2)->nullable()->after('reject_reason');
            $t->date('settled_on')->nullable()->after('actual_cost');
            $t->text('remarks')->nullable()->after('settled_on');
            $t->index(['employee_id', 'stage']);
        });
        Schema::table('vehicles', function (Blueprint $t) {
            $t->string('fuel_type', 20)->nullable()->after('model');
            $t->foreignId('branch_id')->nullable()->after('fuel_type')->constrained('branches')->nullOnDelete();
            $t->foreignId('asset_id')->nullable()->after('branch_id')->constrained('assets')->nullOnDelete();
            $t->date('insurance_expires_on')->nullable()->after('tax_token_expires_on');
            $t->date('route_permit_expires_on')->nullable()->after('insurance_expires_on');
            $t->text('remarks')->nullable()->after('route_permit_expires_on');
        });
        Schema::table('holidays', function (Blueprint $t) {
            $t->text('remarks')->nullable()->after('type');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->enum('type', [...$this->types, 'service'])->default('customer')->change();
        });

        foreach ($this->settings as [$key, $value, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'group' => explode('.', $key)[0], 'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 0))->delete();
        DB::table('users')->where('type', 'service')->update(['type' => 'supplier']);
        Schema::table('users', fn (Blueprint $t) => $t->enum('type', $this->types)->default('customer')->change());

        $has = fn (string $table, array $cols) => array_values(array_filter($cols, fn ($c) => Schema::hasColumn($table, $c)));
        $index = fn (string $table, string $name) => in_array($name, collect(Schema::getIndexes($table))->pluck('name')->all(), true);
        $foreign = function (string $table, string $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId($column));
            }
        };

        // An index that a foreign key leans on goes only after the key has its own index back.
        $restore = function (string $table, string $composite, array $cols, string $fkColumn, string $fkIndex) use ($index) {
            if ($index($table, $composite)) {
                Schema::table($table, function (Blueprint $t) use ($table, $cols, $fkColumn, $fkIndex, $index) {
                    if (! $index($table, $fkIndex)) {
                        $t->index($fkColumn, $fkIndex);
                    }
                    $t->dropIndex($cols);
                });
            }
        };

        $restore('performance_reviews', 'performance_reviews_employee_id_period_index', ['employee_id', 'period'], 'employee_id', 'performance_reviews_employee_id_fk');
        $restore('asset_custodies', 'asset_custodies_asset_id_returned_on_index', ['asset_id', 'returned_on'], 'asset_id', 'asset_custodies_asset_id_fk');
        $restore('travel_requests', 'travel_requests_employee_id_stage_index', ['employee_id', 'stage'], 'employee_id', 'travel_requests_employee_id_fk');
        foreach (['job_posts', 'applicants'] as $table) {
            if ($index($table, "{$table}_stage_index")) {
                Schema::table($table, fn (Blueprint $t) => $t->dropIndex(['stage']));
            }
        }

        $foreign('applicants', 'employee_id');
        $foreign('asset_maintenances', 'expense_id');
        $foreign('travel_requests', 'vehicle_id');
        $foreign('travel_requests', 'approved_by');
        $foreign('vehicles', 'branch_id');
        $foreign('vehicles', 'asset_id');

        foreach ([
            'job_posts' => ['code', 'employment_type', 'location', 'opens_on', 'salary_from', 'salary_to', 'description', 'stage', 'closed_reason'],
            'applicants' => ['applied_on', 'source', 'current_company', 'experience_years', 'expected_salary', 'interview_at', 'interview_score', 'offered_salary', 'joining_on', 'rejection_reason', 'remarks'],
            'performance_reviews' => ['reviewed_on', 'rating', 'strengths', 'improvements', 'goals', 'stage', 'finalised_at'],
            'asset_custodies' => ['qty', 'purpose', 'condition_out', 'condition_in', 'return_note'],
            'asset_maintenances' => ['type', 'work_done', 'invoice_no', 'remarks'],
            'travel_requests' => ['code', 'destination', 'travel_mode', 'estimated_cost', 'stage', 'approved_at', 'reject_reason', 'actual_cost', 'settled_on', 'remarks'],
            'vehicles' => ['fuel_type', 'insurance_expires_on', 'route_permit_expires_on', 'remarks'],
            'holidays' => ['remarks'],
        ] as $table => $cols) {
            if ($cols = $has($table, $cols)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($cols));
            }
        }
    }
};
