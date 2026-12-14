<?php

use App\Models\Setting\Frontend;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * A first set of FAQ entries, saying only what the website already says
 * elsewhere. Edit or replace them under Edit Website Content → FAQ. Nothing is
 * written when any FAQ exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('frontends') || Frontend::where('data_keys', 'faq_section.element')->exists()) {
            return;
        }

        $site = Frontend::where('data_keys', 'site_settings.content')->latest('id')->first()?->data_values;
        $offices = array_filter([@$site->head_office, @$site->secondary_office]);

        $faqs = [
            'What does Tetra Technology Ltd. do?' => 'Tetra Technology Ltd. provides technology and automation solutions for the apparel and textile industries in Bangladesh, including CAD/CAM systems, plotters, cutting and spreading machines.',
            'Do you provide installation and training?' => 'Yes. Our engineers set the equipment up on site, and we give operator and CAD/CAM training.',
            'Do you offer after-sales service?' => 'Yes. We provide parts and service locally in Bangladesh.',
            'How can I get a price or quotation?' => 'Open the product you are interested in and use the "Request a quotation" form, or send us a message from the Contact page. Give a phone number or an email address so that we can reply.',
        ];

        if ($offices) {
            $faqs['Where are your offices?'] = implode("\n", $offices);
        }

        $this->save('faq_section.content', [
            'kicker' => 'FAQ',
            'title' => 'Frequently asked questions',
            'description' => 'Short answers about our machines, services and how to reach us.',
        ]);

        foreach ($faqs as $question => $answer) {
            $this->save('faq_section.element', compact('question', 'answer'));
        }
    }

    private function save(string $key, array $values): void
    {
        $row = new Frontend();
        $row->data_keys = $key;
        $row->data_values = $values;
        $row->save();
    }

    /** The entries stay: they are website content and may have been edited. */
    public function down(): void
    {
    }
};
