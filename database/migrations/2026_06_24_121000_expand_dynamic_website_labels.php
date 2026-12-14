<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->merge('site_settings.content', [
            'quick_links_title' => 'Quick Links',
            'solutions_title' => 'Solutions',
            'products_title' => 'Products',
            'office_title' => 'Head Office',
            'contact_title' => 'Contact Us',
            'phone_label' => 'Phone',
            'email_label' => 'Email',
            'website_label' => 'Website',
            'copyright_text' => 'All Rights Reserved.',
        ]);

        $this->merge('contact_section.content', [
            'primary_office_title' => 'Head Office (Dhaka)',
            'secondary_office_title' => 'Chittagong Office',
            'name_label' => 'Name',
            'email_label' => 'Email',
            'phone_label' => 'Phone',
            'subject_label' => 'Subject',
            'message_label' => 'Message',
            'submit_label' => 'Send Inquiry',
        ]);
    }

    private function merge(string $key, array $defaults): void
    {
        $row = DB::table('frontends')->where('data_keys', $key)->first();
        if (!$row) {
            return;
        }

        $values = (array) json_decode($row->data_values, true);
        DB::table('frontends')->where('id', $row->id)->update([
            'data_values' => json_encode(array_merge($defaults, $values)),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        //
    }
};
