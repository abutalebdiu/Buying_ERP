<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Buyer and factory portal (audit Step 2).
 *
 * - users: when staff turned portal sign-in on for a party, who did it, and the party's last sign-in.
 * - attachments: portal = staff chose to show the file in the portal; party_id = a party added it there.
 * - factory_pos: the factory's answer to an issued PO (accepted / declined, when, why).
 * - production_updates, sample_comments: party_id when the factory or buyer entered it in the portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('portal_on_at')->nullable();
            $t->unsignedBigInteger('portal_on_by')->nullable();
            $t->timestamp('portal_last_login_at')->nullable();
        });
        Schema::table('attachments', function (Blueprint $t) {
            $t->boolean('portal')->default(false);
            $t->unsignedBigInteger('party_id')->nullable();
            $t->index(['attachable_type', 'attachable_id', 'portal']);
        });
        Schema::table('factory_pos', function (Blueprint $t) {
            $t->string('factory_answer', 10)->nullable();
            $t->timestamp('factory_answer_at')->nullable();
            $t->string('factory_answer_note', 500)->nullable();
        });
        Schema::table('production_updates', function (Blueprint $t) {
            $t->unsignedBigInteger('party_id')->nullable();
        });
        Schema::table('sample_comments', function (Blueprint $t) {
            $t->unsignedBigInteger('party_id')->nullable();
        });

        if (! DB::table('settings')->where('key', 'portal.buyer_sees_factory')->exists()) {
            DB::table('settings')->insert(['key' => 'portal.buyer_sees_factory', 'group' => 'portal', 'value' => '0', 'type' => 'boolean',
                'status' => 'Active', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'portal.buyer_sees_factory')->delete();
        Schema::table('sample_comments', fn (Blueprint $t) => $t->dropColumn('party_id'));
        Schema::table('production_updates', fn (Blueprint $t) => $t->dropColumn('party_id'));
        Schema::table('factory_pos', fn (Blueprint $t) => $t->dropColumn(['factory_answer', 'factory_answer_at', 'factory_answer_note']));
        Schema::table('attachments', function (Blueprint $t) {
            $t->dropIndex(['attachable_type', 'attachable_id', 'portal']);
            $t->dropColumn(['portal', 'party_id']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['portal_on_at', 'portal_on_by', 'portal_last_login_at']));
    }
};
