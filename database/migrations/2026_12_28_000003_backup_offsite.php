<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Second copy of each backup somewhere else (FTP/FTPS or S3-compatible storage): when it was sent, the problem if
 * it was not, and when the file was last checked. The new buttons go to the roles that may change backup settings.
 */
return new class extends Migration
{
    private const GRANTS = [
        'admin.backup.settings' => ['admin.backup.offsite' => 'Backup Offsite', 'admin.backup.offsitetest' => 'Backup Offsitetest', 'admin.backup.sendagain' => 'Backup Sendagain'],
        'admin.backup.run' => ['admin.backup.check' => 'Backup Check'],
    ];

    public function up(): void
    {
        Schema::table('backup_logs', function (Blueprint $t) {
            if (! Schema::hasColumn('backup_logs', 'offsite_at')) {
                $t->dateTime('offsite_at')->nullable()->after('offsite_ok');
                $t->string('offsite_target', 10)->nullable()->after('offsite_at');
                $t->string('offsite_error', 191)->nullable()->after('offsite_target');
                $t->dateTime('checked_at')->nullable()->after('checksum');
            }
        });
        foreach (self::GRANTS as $from => $new) {
            $source = DB::table('permissions')->where('code', $from)->value('id');
            $roles = $source ? DB::table('permission_role')->where('permission_id', $source)->pluck('role_id')->unique() : collect();
            foreach ($new as $code => $name) {
                $id = DB::table('permissions')->where('code', $code)->value('id')
                    ?? DB::table('permissions')->insertGetId(['name' => $name, 'group' => 'Backup', 'code' => $code]);
                foreach ($roles as $role) {
                    if (! DB::table('permission_role')->where('permission_id', $id)->where('role_id', $role)->exists()) {
                        DB::table('permission_role')->insert(['permission_id' => $id, 'role_id' => $role]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('code', collect(self::GRANTS)->flatMap(fn ($n) => array_keys($n))->all())->pluck('id');
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        Schema::table('backup_logs', function (Blueprint $t) {
            $t->dropColumn(['offsite_at', 'offsite_target', 'offsite_error', 'checked_at']);
        });
    }
};
