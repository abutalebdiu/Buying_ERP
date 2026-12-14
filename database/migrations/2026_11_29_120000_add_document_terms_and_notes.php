<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Terms & conditions library, per-document terms, per-line and overall notes.
 *
 * A document keeps its own COPY of the terms it was issued with (JSON), so
 * editing the library later never rewrites what a customer already received.
 *
 * Every step is guarded: several of these tables have no create migration, so a
 * fresh database may not have them.
 */
return new class extends Migration
{
    private array $columns = [
        'quotations'          => ['terms'],
        'quotation_details'   => ['note'],
        'orders'              => ['terms', 'challan_terms', 'note'],
        'requisitions'        => ['terms', 'note'],
        'requisition_details' => ['note'],
    ];

    private array $permissions = [
        'admin.documentterm.index'   => 'Documentterm Index',
        'admin.documentterm.store'   => 'Documentterm Store',
        'admin.documentterm.update'  => 'Documentterm Update',
        'admin.documentterm.destroy' => 'Documentterm Destroy',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('document_terms')) {
            Schema::create('document_terms', function (Blueprint $table) {
                $table->id();
                $table->string('title', 100);
                $table->text('body');
                $table->json('applies_to');
                $table->boolean('is_default')->default(false);
                $table->boolean('status')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            // The three terms that were hardcoded into the printed documents.
            $seed = [
                ['Payment', 'Cash or A/C Payee Cheque in favor of “Tetra Technology Ltd.”'],
                ['AIT & VAT', 'Buyer will pay AIT & VAT according the rules if necessary.'],
                ['Delivery', 'After payment confirmation'],
            ];

            foreach ($seed as $index => [$title, $body]) {
                DB::table('document_terms')->insert([
                    'title'      => $title,
                    'body'       => $body,
                    'applies_to' => json_encode(['quotation', 'order']),
                    'is_default' => true,
                    'status'     => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        foreach ($this->columns as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->text($column)->nullable());
                }
            }
        }

        $this->grantPermissions();
    }

    /** Without a permission row a new route is denied to everyone but admin 1. */
    private function grantPermissions(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('permission_role')) {
            return;
        }

        $roles = DB::table('roles')->pluck('id');

        foreach ($this->permissions as $code => $name) {
            $id = DB::table('permissions')->where('code', $code)->value('id')
                ?: DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Documentterm', 'code' => $code]);

            foreach ($roles as $roleId) {
                DB::table('permission_role')->updateOrInsert(['permission_id' => $id, 'role_id' => $roleId]);
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        // orders.note predates this migration, so it is left alone.
        foreach ($this->columns as $table => $columns) {
            foreach ($columns as $column) {
                if ($table === 'orders' && $column === 'note') {
                    continue;
                }

                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
                }
            }
        }

        Schema::dropIfExists('document_terms');

        if (Schema::hasTable('permissions') && Schema::hasTable('permission_role')) {
            $ids = DB::table('permissions')->whereIn('code', array_keys($this->permissions))->pluck('id');
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }
};
