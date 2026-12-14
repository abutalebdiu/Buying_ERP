<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Festival bonus, provident fund, arrears, overtime and loan returns.
 *
 * PROVIDENT FUND — the rules this schema is built for (Bangladesh Labour Act
 * 2006, s.264(9)):
 *   - a permanent employee who has completed one year contributes 7-8% of BASIC
 *     pay each month (many employers use 10%);
 *   - the employer contributes an equal amount;
 *   - profit is credited annually on the accumulated balance;
 *   - the whole balance is payable on retirement, resignation or termination.
 *
 * The rate, the basis, the eligibility period and the profit rate are settings
 * rather than constants, because they are set by each fund's trust deed — the
 * defaults here are the legal minimum, not a house rule.
 *
 * `employees` already carried pf_allow / pf_amount / opening_pf_amount and
 * `salary_generates` pf_amount / tetra_pf_amount / previous_pf_amount /
 * total_pf_amount, but nothing ever wrote to them. Those stay; this adds the
 * ledger that makes a running balance auditable.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- eligibility flag the festival bonus selects on ----------------
        Schema::table('employees', function (Blueprint $table) {
            if (!Schema::hasColumn('employees', 'bonus_eligibility')) {
                $table->enum('bonus_eligibility', ['Yes', 'No'])->default('Yes')->after('salary_amount');
            }
        });

        // ---- provident fund settings ---------------------------------------
        Schema::table('general_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('general_settings', 'pf_rate')) {
                // percent of the basis, deducted from the employee each month
                $table->decimal('pf_rate', 5, 2)->default(8.00);
            }
            if (!Schema::hasColumn('general_settings', 'pf_employer_rate')) {
                // the Act requires an equal employer share; kept separate so a
                // fund that is more generous can say so
                $table->decimal('pf_employer_rate', 5, 2)->default(8.00);
            }
            if (!Schema::hasColumn('general_settings', 'pf_basis')) {
                // 'basic' (half of gross, the common local convention) or 'gross'
                $table->string('pf_basis', 12)->default('basic');
            }
            if (!Schema::hasColumn('general_settings', 'pf_eligibility_months')) {
                $table->unsignedSmallInteger('pf_eligibility_months')->default(12);
            }
            if (!Schema::hasColumn('general_settings', 'pf_profit_rate')) {
                $table->decimal('pf_profit_rate', 5, 2)->default(0);
            }
        });

        // ---- festival bonus -------------------------------------------------
        if (!Schema::hasTable('festival_bonuses')) {
            Schema::create('festival_bonuses', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('note')->nullable();
                $table->date('date');
                $table->decimal('percentage', 6, 2)->default(0);
                $table->string('year', 8)->nullable();
                $table->date('posting_date')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index('date');
                $table->index('status');
            });
        }

        if (!Schema::hasTable('festival_bonus_details')) {
            Schema::create('festival_bonus_details', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('festival_bonus_id');
                $table->unsignedBigInteger('employee_id');
                $table->date('join_date')->nullable();
                $table->decimal('bonus_percentage', 6, 2)->default(0);
                $table->decimal('salary_amount', 15, 2)->default(0);
                $table->decimal('basic_amount', 15, 2)->default(0);
                $table->decimal('amount', 15, 2)->default(0);
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                // one line per employee per bonus — generating twice must not
                // silently double someone's entitlement
                $table->unique(['festival_bonus_id', 'employee_id'], 'fbd_bonus_employee_unique');
                $table->index('employee_id');
            });
        }

        if (!Schema::hasTable('festival_bonus_payments')) {
            Schema::create('festival_bonus_payments', function (Blueprint $table) {
                $table->id();
                $table->string('tnx_no', 40)->nullable();
                $table->date('date');
                $table->string('year', 8)->nullable();
                $table->unsignedBigInteger('employee_id');
                $table->unsignedBigInteger('festival_bonus_detail_id');
                $table->unsignedBigInteger('payment_method_id')->nullable();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index('festival_bonus_detail_id');
                $table->index('employee_id');
                $table->index('date');
            });
        }

        // ---- provident fund ledger -----------------------------------------
        if (!Schema::hasTable('provident_fund_transactions')) {
            Schema::create('provident_fund_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('employee_id');
                $table->date('date');
                $table->unsignedBigInteger('month_id')->nullable();
                $table->unsignedBigInteger('year_id')->nullable();

                // opening        — balance carried in when the fund started here
                // employee       — the member's monthly deduction
                // employer       — the company's matching contribution
                // profit         — annual profit credited on the balance
                // withdrawal     — a payment out, on leaving or an approved advance
                $table->enum('type', ['opening', 'employee', 'employer', 'profit', 'withdrawal']);

                $table->unsignedBigInteger('salary_generate_id')->nullable();
                $table->decimal('amount', 15, 2)->default(0);

                // running balance after this row, so a statement never has to
                // re-sum the whole history to show a closing figure
                $table->decimal('balance_after', 15, 2)->default(0);

                $table->text('note')->nullable();
                $table->unsignedBigInteger('payment_method_id')->nullable();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index(['employee_id', 'date']);
                $table->index('type');
                $table->index('salary_generate_id');
            });
        }

        // ---- arrears, overtime, loan returns --------------------------------
        if (!Schema::hasTable('arrear_salaries')) {
            Schema::create('arrear_salaries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('employee_id');
                // the month it is PAID in
                $table->unsignedBigInteger('month_id')->nullable();
                $table->unsignedBigInteger('year_id')->nullable();
                // the month it is FOR
                $table->unsignedBigInteger('arrear_month_id')->nullable();
                $table->unsignedBigInteger('arrear_year_id')->nullable();
                $table->decimal('amount', 15, 2)->default(0);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index(['employee_id', 'month_id', 'year_id']);
            });
        }

        if (!Schema::hasTable('over_time_allowances')) {
            Schema::create('over_time_allowances', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no', 40)->nullable();
                $table->date('date');
                $table->string('year', 8)->nullable();
                $table->unsignedBigInteger('employee_id');
                $table->decimal('amount', 15, 2)->default(0);
                $table->unsignedBigInteger('payment_method_id')->nullable();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index(['employee_id', 'date']);
            });
        }

        if (!Schema::hasTable('loan_returns')) {
            Schema::create('loan_returns', function (Blueprint $table) {
                $table->id();
                $table->string('invoice_no', 40)->nullable();
                $table->unsignedBigInteger('loan_id');
                $table->unsignedBigInteger('employee_id');
                $table->date('date');
                $table->decimal('amount', 15, 2)->default(0);
                $table->unsignedBigInteger('payment_method_id')->nullable();
                $table->unsignedBigInteger('account_id')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('entry_id')->nullable();
                $table->unsignedBigInteger('edit_id')->nullable();
                $table->dateTime('edit_at')->nullable();
                $table->unsignedBigInteger('deleted_id')->nullable();
                $table->enum('status', ['Pending', 'Active', 'Inactive', 'Deleted'])->default('Active');
                $table->softDeletes();
                $table->timestamps();

                $table->index(['loan_id', 'date']);
                $table->index('employee_id');
            });
        }

        // arrears feed the monthly salary, so the run has to carry the figure
        Schema::table('salary_generates', function (Blueprint $table) {
            if (!Schema::hasColumn('salary_generates', 'arrear_amount')) {
                $table->decimal('arrear_amount', 15, 2)->default(0)->after('bonus_amount');
            }
            if (!Schema::hasColumn('salary_generates', 'overtime_amount')) {
                $table->decimal('overtime_amount', 15, 2)->default(0)->after('arrear_amount');
            }
        });
    }

    public function down(): void
    {
        foreach (['loan_returns', 'over_time_allowances', 'arrear_salaries',
                  'provident_fund_transactions', 'festival_bonus_payments',
                  'festival_bonus_details', 'festival_bonuses'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('salary_generates', function (Blueprint $table) {
            $drop = array_values(array_filter(['arrear_amount', 'overtime_amount'],
                fn ($c) => Schema::hasColumn('salary_generates', $c)));
            if ($drop) $table->dropColumn($drop);
        });

        Schema::table('general_settings', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['pf_rate', 'pf_employer_rate', 'pf_basis', 'pf_eligibility_months', 'pf_profit_rate'],
                fn ($c) => Schema::hasColumn('general_settings', $c)));
            if ($drop) $table->dropColumn($drop);
        });

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'bonus_eligibility')) {
                $table->dropColumn('bonus_eligibility');
            }
        });
    }
};
