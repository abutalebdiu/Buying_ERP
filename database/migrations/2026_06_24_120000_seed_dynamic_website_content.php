<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $content = [
            'site_settings.content' => [
                'company_name' => 'Tetra Technology Limited',
                'tagline' => 'Technology and automation solutions for the apparel and textile industries in Bangladesh.',
                'home_label' => 'Home',
                'about_label' => 'About',
                'products_label' => 'Products',
                'contact_label' => 'Contacts',
                'quick_links_title' => 'Quick Links',
                'solutions_title' => 'Solutions',
                'products_title' => 'Products',
                'office_title' => 'Head Office',
                'contact_title' => 'Contact Us',
                'head_office' => 'House # 7 (2-A), Road # 14/C, Sector # 4, Uttara, Dhaka-1230, Bangladesh',
                'secondary_office' => 'South Khulshi, Zakir Hosen Society, House # 19, Ground Floor, Road # 3, Chittagong',
                'phone_label' => 'Phone',
                'email_label' => 'Email',
                'website_label' => 'Website',
                'phone' => '+88 02 48961697',
                'email' => 'tetratech@gmail.com',
                'website' => 'https://www.tetramns.com',
                'location' => 'Dhaka, Bangladesh',
                'copyright_text' => 'All Rights Reserved.',
            ],
            'hero_section.content' => [
                'kicker' => 'SINCE 2013',
                'title_line_one' => 'Innovative',
                'title_line_two' => 'Technology For',
                'title_line_three' => 'Growing Businesses',
                'industries' => 'fashion - apparel - cutting - sewing - finishing - automation',
                'description' => "Advanced machinery, parts, sales and service solutions for Bangladesh's apparel industry.",
                'primary_button' => 'Request an Offer',
                'primary_url' => '/contact',
                'secondary_button' => 'Contact Us',
                'secondary_url' => '/contact',
            ],
            'software_section.content' => [
                'label' => 'Work Better, Faster, Easier',
                'title' => 'Smart automation for apparel production teams.',
                'description' => 'Tetra Technology Ltd. helps factories modernize with advanced machinery, technical support, spare parts and practical technology guidance.',
                'badge_label' => 'Automation',
                'badge_title' => 'CAD/CAM Ready',
                'primary_button' => 'Request an Offer',
                'primary_url' => '/contact',
                'secondary_button' => 'Discover Solutions',
                'secondary_url' => '/products',
            ],
            'products.content' => [
                'label' => 'Our Products & Solutions',
                'title' => 'Technology for apparel production.',
                'page_kicker' => 'TETRA TECHNOLOGY',
                'page_title' => 'Our Products & Solutions',
                'page_description' => 'CAD-CAM, printing, cutting and automation technologies for modern apparel production.',
            ],
            'events_section.content' => [
                'kicker' => 'Innovation In Motion',
                'title' => 'Power. Precision. Production.',
            ],
            'about_section.content' => [
                'kicker' => 'SINCE 2013',
                'hero_title' => 'About TETRA Technology Ltd.',
                'hero_description' => 'A technology and automation solutions provider for the apparel and textile industries in Bangladesh.',
                'label' => 'Who We Are',
                'title' => 'Smart, efficient and sustainable solutions for modern manufacturers.',
                'description' => '<p>Tetra Technology Ltd., founded in 2013, is a leading technology and automation solutions provider for Bangladesh’s apparel and textile industries.</p><p>We help manufacturers reduce production costs, improve productivity and ensure consistent product quality.</p>',
            ],
            'our_mission_section.content' => [
                'label' => 'Our Mission',
                'title' => 'Empower manufacturers with cutting-edge technology.',
                'description' => 'We drive efficiency, reduce costs and support sustainable growth in a competitive global market.',
            ],
            'our_vision_section.content' => [
                'label' => 'Our Vision',
                'title' => "Be the premier technology partner for Bangladesh's apparel industry.",
                'description' => 'Tetra aims to set new standards in automation, innovation and sustainable manufacturing.',
            ],
            'our_values_section.content' => [
                'label' => 'Our Values',
                'title' => 'The principles behind our work.',
            ],
            'contact_section.content' => [
                'kicker' => 'Contact Us',
                'title' => "Let's talk about your equipment needs.",
                'description' => 'Reach Tetra Technology Ltd. for sales, parts, service and automation solutions.',
                'info_label' => 'Contact Information',
                'info_title' => 'Offices in Dhaka and Chittagong.',
                'primary_office_title' => 'Head Office (Dhaka)',
                'secondary_office_title' => 'Chittagong Office',
                'form_label' => 'Send Inquiry',
                'form_title' => 'Tell us what you need.',
                'name_label' => 'Name',
                'email_label' => 'Email',
                'phone_label' => 'Phone',
                'subject_label' => 'Subject',
                'message_label' => 'Message',
                'submit_label' => 'Send Inquiry',
                'map_label' => 'Location',
                'map_title' => 'Dhaka, Bangladesh',
                'map_description' => 'Serving apparel and textile manufacturers with technology, machinery, parts and support.',
            ],
        ];

        foreach ($content as $key => $defaults) {
            $existing = DB::table('frontends')->where('data_keys', $key)->first();
            $values = $existing ? (array) json_decode($existing->data_values, true) : [];
            $values = array_merge($defaults, array_filter($values, fn ($value) => $value !== null && $value !== ''));

            DB::table('frontends')->updateOrInsert(
                ['data_keys' => $key],
                ['data_values' => json_encode($values), 'updated_at' => now(), 'created_at' => $existing->created_at ?? now()]
            );
        }

        $this->seedElements('software_section.element', [
            ['title' => 'Product development'],
            ['title' => 'Cutting room automation'],
            ['title' => 'Machine support'],
            ['title' => 'Parts & service'],
        ]);

        $this->seedElements('solutions_section.element', [
            ['title' => 'CAD/CAM Solutions', 'description' => 'Advanced pattern making and grading for apparel production teams.'],
            ['title' => 'Automation', 'description' => 'Industry 4.0-ready planning, nesting and cutting workflows.'],
            ['title' => 'Printing Systems', 'description' => 'High-speed digital printing and plotting for production floors.'],
            ['title' => 'Cutting Technology', 'description' => 'Precision cutting designed for consistent, repeatable output.'],
        ]);

        $this->seedElements('our_values_section.element', [
            ['title' => 'Innovation', 'description' => 'Continuously developing practical, future-ready solutions.'],
            ['title' => 'Partnership', 'description' => 'Building long-term relationships with clients and suppliers.'],
            ['title' => 'Sustainability', 'description' => 'Promoting smarter, more responsible manufacturing processes.'],
            ['title' => 'Excellence', 'description' => 'Committed to quality in every service, product and project.'],
        ]);

        $this->seedElements('events_section.element', [
            ['label' => 'Software Demo', 'title' => 'Live product sessions for apparel teams.', 'button_text' => 'Explore now', 'url' => '/products'],
            ['label' => 'Training', 'title' => 'Hands-on learning for CAD/CAM workflow.', 'button_text' => 'See solutions', 'url' => '/products'],
            ['label' => 'Showcase', 'title' => 'Automation solutions presented with impact.', 'button_text' => 'Contact team', 'url' => '/contact'],
        ]);

        if (!DB::table('frontends')->where('data_keys', 'products.element')->exists()) {
            $this->seedElements('products.element', [
                ['category' => 'CAD-CAM', 'name' => 'Fashion & Apparel CAD', 'description' => 'Digital product development, pattern making, grading and apparel workflow management.', 'features' => "Pattern development\nAutomatic grading\nShape synchronization", 'button_text' => 'Visit website', 'url' => 'https://geminicad.com/'],
                ['category' => 'PRINTING', 'name' => 'DOT 180/220 Series', 'description' => 'Ultra-wide printer plotter technology with software control and production-ready operation.', 'features' => "Ultra-wide printing\nSoftware-controlled output\nDurable European design", 'button_text' => 'Visit website', 'url' => 'https://www.tktbrainpower.com/dot.html'],
                ['category' => 'CUTTING', 'name' => 'T-JET Pattern Cutter', 'description' => 'Flat-bed pattern cutter for paper, pattern board, craft paper and fiber materials.', 'features' => "High-speed transmission\nCAD software compatibility\nSpecial steel blade", 'button_text' => 'View details', 'url' => 'https://tetramns.com/products'],
                ['category' => 'AUTOMATION', 'name' => 'Orox i Cut', 'description' => 'Automated cutting technology with customizable pressure and suction settings.', 'features' => "Electronic plate pressure\nCustom suction profiles\nAutomated cutting flow", 'button_text' => 'Visit website', 'url' => 'https://www.orox.it/home/products/icut'],
            ]);
        }
    }

    private function seedElements(string $key, array $elements): void
    {
        if (DB::table('frontends')->where('data_keys', $key)->exists()) {
            return;
        }

        foreach ($elements as $element) {
            DB::table('frontends')->insert([
                'data_keys' => $key,
                'data_values' => json_encode($element),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('frontends')->whereIn('data_keys', [
            'site_settings.content',
            'software_section.content',
            'software_section.element',
            'events_section.content',
            'events_section.element',
        ])->delete();
    }
};
