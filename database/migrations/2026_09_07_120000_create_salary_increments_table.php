<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Salary increment history, and the two ledger module types the overtime and
 * loan-return screens post under.
 *
 * The reference implementation raised a salary by overwriting `salary` and
 * stashing the old figure in an `old_salary` column — so the second increment
 * destroyed the record of the first, and nobody could answer "what was this
 * person earning in March?". A row per increment answers it, and the employee's
 * current salary stays the single live figure everything else reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('salary_increments')) {
            Schema::create('salary_increments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id');
                $table->date('date');
                // Which payroll month the new figure first applies to. Kept
                // separate from `date` because an increment is often decided in
                // one month and effective from another.
                $table->unsignedBigInteger('effective_month_id')->nullable();
                $table->unsignedBigInteger('effective_year_id')->nullable();
                $table->decimal('previous_amount', 15, 2)->default(0);
                $table->decimal('increment_amount', 15, 2)->default(0);
                // Recorded as entered, so "8% rise" survives even though the
                // money figure is what payroll uses.
                $table->decimal('increment_percent', 8, 2)->default(0);
                $table->decimal('new_amount', 15, 2)->default(0);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index(['employee_id', 'date']);
                $table->index(['effective_year_id', 'effective_month_id']);
            });
        }

        // Two more kinds of money movement for transaction_histories.module_id.
        // Ids are fixed rather than auto-assigned because controllers reference
        // them as constants.
        foreach ([
            28 => ['Over Time Allowance', 'OTA'],
            29 => ['Employee Loan Return', 'ELR'],
        ] as $id => [$name, $code]) {
            if (! DB::table('module_types')->where('id', $id)->exists()) {
                DB::table('module_types')->insert([
                    'id'         => $id,
                    'name'       => $name,
                    'short_code' => $code,
                    'status'     => 'Active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_increments');
        DB::table('module_types')->whereIn('id', [28, 29])->delete();
    }
};
