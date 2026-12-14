<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Theme storage for all three portals.
 *
 * Two levels, deliberately:
 *   - general_settings holds the organisation's default, set once by an admin;
 *   - each account table holds a NULLABLE override, so "no preference" is a
 *     real state and a user who never chooses simply follows the global theme.
 *
 * theme_color is a hex accent; theme_mode is light/dark/system. Nullable
 * everywhere on the account tables so existing rows need no backfill.
 */
return new class extends Migration
{
    /** guard table => columns already present? */
    private array $accountTables = ['admins', 'employees', 'users'];

    public function up(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('general_settings', 'theme_color')) {
                $table->string('theme_color', 16)->default('#3461ff')->after('site_name');
            }
            if (!Schema::hasColumn('general_settings', 'theme_mode')) {
                $table->string('theme_mode', 12)->default('light')->after('theme_color');
            }
        });

        foreach ($this->accountTables as $name) {
            if (!Schema::hasTable($name)) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) use ($name) {
                if (!Schema::hasColumn($name, 'theme_color')) {
                    $table->string('theme_color', 16)->nullable();
                }
                if (!Schema::hasColumn($name, 'theme_mode')) {
                    $table->string('theme_mode', 12)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->accountTables as $name) {
            if (!Schema::hasTable($name)) {
                continue;
            }

            $drop = array_values(array_filter(
                ['theme_color', 'theme_mode'],
                fn ($c) => Schema::hasColumn($name, $c)
            ));

            if ($drop) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn($drop));
            }
        }

        $drop = array_values(array_filter(
            ['theme_color', 'theme_mode'],
            fn ($c) => Schema::hasColumn('general_settings', $c)
        ));

        if ($drop) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->dropColumn($drop));
        }
    }
};
