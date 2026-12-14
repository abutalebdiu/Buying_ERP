<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('frontends')->where('data_keys', 'hero_section.content')->first();
        if (!$row) {
            return;
        }

        $values = (array) json_decode($row->data_values, true);
        unset($values['video_url']);

        DB::table('frontends')->where('id', $row->id)->update([
            'data_values' => json_encode($values),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        //
    }
};
