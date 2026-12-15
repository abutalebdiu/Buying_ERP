<?php

namespace App\Console\Commands;

use App\Models\Setting\Frontend;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/**
 * Turns the public website into the export site (run once, on the server).
 *
 * 1. Copies every row of the website content table, and the pictures of the
 *    sections that go, to storage/app/website-backup-<date>/.
 * 2. Removes the old machinery website's content (products, categories,
 *    events, partners, team, solutions …). Policy pages, cookie text, SEO
 *    wording and website leads are kept.
 * 3. Fills the export sections with starter text, to be edited under
 *    Website → Edit Website Content before the site is announced.
 */
class ErpExportSite extends Command
{
    protected $signature = 'erp:export-site
        {--company= : Company name for the website header (default: the name in General Settings)}
        {--force : Do not ask before removing the old content}';

    protected $description = 'Back up the old website content and replace it with the export website starter content';

    /** Sections of the old website that the export site no longer has. */
    private const REMOVED = [
        'software_section', 'events_section', 'catalog_section', 'solutions_section',
        'our_mission_section', 'our_vision_section', 'our_values_section', 'product_origins',
        'company_profile', 'management_team', 'management_team_section', 'partners_section',
        'who_we_are_section', 'success_factor_section', 'trusted_brands_section',
    ];

    /** Sections that stay but whose old content is replaced by the starter text. */
    private const REPLACED = [
        'site_settings', 'hero_section', 'products', 'product_categories', 'about_section',
        'contact_section', 'faq_section', 'stats_section', 'markets_section', 'process_section',
        'certifications_section', 'sourcing_section', 'quality_section', 'inquiry_section',
    ];

    /** Bangla for the starter English text; the seed fills a field's _bn twin from here when it has none. */
    private const BN = [
        'T-shirts, polos, sweatshirts and hoodies in cotton, CVC and blended jerseys.' => 'কটন, CVC ও ব্লেন্ডেড জার্সিতে টি-শার্ট, পোলো, সোয়েটশার্ট ও হুডি।',
        'Shirts, blouses, trousers and shorts in poplin, twill, oxford and linen blends.' => 'পপলিন, টুইল, অক্সফোর্ড ও লিনেন ব্লেন্ডে শার্ট, ব্লাউজ, ট্রাউজার ও শর্টস।',
        'Jumpers and cardigans on 3–12 gauge machines, in cotton, acrylic and wool blends.' => '৩–১২ গেজ মেশিনে কটন, অ্যাক্রিলিক ও উল ব্লেন্ডের জাম্পার ও কার্ডিগান।',
        'Jeans, jackets and skirts with wash, laser and finishing options.' => 'ওয়াশ, লেজার ও ফিনিশিংসহ জিন্স, জ্যাকেট ও স্কার্ট।',
        'Light jackets, padded jackets and windbreakers.' => 'লাইট জ্যাকেট, প্যাডেড জ্যাকেট ও উইন্ডব্রেকার।',
        'Babywear and kids sets made to children\'s safety requirements.' => 'শিশুদের নিরাপত্তা মান মেনে তৈরি বেবি ওয়্যার ও কিডস সেট।',
        'Leggings, tanks and training tops in stretch and moisture-wicking fabrics.' => 'স্ট্রেচ ও ঘাম শোষণকারী ফেব্রিকে লেগিংস, ট্যাংক ও ট্রেনিং টপ।',
        'Towels, bed linen and kitchen textiles.' => 'তোয়ালে, বেড লিনেন ও কিচেন টেক্সটাইল।',
        'Crew and V-neck tees for men, women and kids, plain or printed.' => 'পুরুষ, নারী ও শিশুদের জন্য প্লেইন বা প্রিন্টেড ক্রু ও ভি-নেক টি-শার্ট।',
        'Classic and sport polos with flat-knit or self-fabric collars.' => 'ফ্ল্যাট-নিট বা একই ফেব্রিকের কলারসহ ক্লাসিক ও স্পোর্ট পোলো।',
        'Fleece crewnecks, hoodies and joggers for retail and promotional programs.' => 'রিটেইল ও প্রমোশনাল প্রোগ্রামের জন্য ফ্লিস ক্রুনেক, হুডি ও জগার।',
        'Long and short sleeve shirts in solids, checks and prints.' => 'সলিড, চেক ও প্রিন্টে ফুল ও হাফ হাতা শার্ট।',
        'Pullovers and cardigans on 3–12 gauge machines.' => '৩–১২ গেজ মেশিনে পুলওভার ও কার্ডিগান।',
        'Men\'s, women\'s and kids\' jeans with a full range of washes.' => 'সব ধরনের ওয়াশে পুরুষ, নারী ও শিশুদের জিন্স।',
        'Puffers, bombers and windbreakers for autumn and winter programs.' => 'শরৎ ও শীতের প্রোগ্রামের জন্য পাফার, বম্বার ও উইন্ডব্রেকার।',
        'Bodysuits, rompers and two-piece sets for babies and toddlers.' => 'শিশু ও ছোট বাচ্চাদের বডিস্যুট, রম্পার ও টু-পিস সেট।',
        '1,000 pcs per style' => 'প্রতি স্টাইলে ১,০০০ পিস',
        '800 pcs per style' => 'প্রতি স্টাইলে ৮০০ পিস',
        '1,200 pcs per style' => 'প্রতি স্টাইলে ১,২০০ পিস',
        '1,500 pcs per style' => 'প্রতি স্টাইলে ১,৫০০ পিস',
        '60–75 days' => '৬০–৭৫ দিন',
        '65–80 days' => '৬৫–৮০ দিন',
        '70–85 days' => '৭০–৮৫ দিন',
        '75–90 days' => '৭৫–৯০ দিন',
        '80–95 days' => '৮০–৯৫ দিন',
        '85–100 days' => '৮৫–১০০ দিন',
        'Send your tech pack or a reference sample with quantity, destination and ship date.' => 'পরিমাণ, গন্তব্য ও শিপমেন্টের তারিখসহ আপনার টেক প্যাক বা রেফারেন্স স্যাম্পল পাঠান।',
        'We pick the right factory and make a proto or fit sample for your comments.' => 'আমরা সঠিক ফ্যাক্টরি বেছে নিয়ে আপনার মতামতের জন্য প্রোটো বা ফিট স্যাম্পল বানাই।',
        'You get a clear FOB price per style, with fabric, trims and the delivery terms.' => 'ফেব্রিক, ট্রিমস ও ডেলিভারির শর্তসহ প্রতি স্টাইলের পরিষ্কার FOB দাম পাবেন।',
        'You confirm the purchase order; we book fabric and agree the time and action plan.' => 'আপনি পারচেজ অর্ডার নিশ্চিত করেন; আমরা ফেব্রিক বুক করি এবং টাইম অ্যান্ড অ্যাকশন প্ল্যান ঠিক করি।',
        'Cutting, sewing and finishing, with weekly updates and inline quality checks.' => 'সাপ্তাহিক আপডেট ও ইনলাইন কোয়ালিটি চেকসহ কাটিং, সেলাই ও ফিনিশিং।',
        'A final AQL inspection checks the goods before they are packed for export.' => 'রপ্তানির জন্য প্যাক করার আগে ফাইনাল AQL ইন্সপেকশনে মাল চেক করা হয়।',
        'We book the vessel or flight and send you the shipping documents.' => 'আমরা জাহাজ বা ফ্লাইট বুক করি এবং আপনাকে শিপিং ডকুমেন্ট পাঠাই।',
        'Social compliance audit' => 'সোশ্যাল কমপ্লায়েন্স অডিট',
        'Responsible production' => 'দায়িত্বশীল উৎপাদন',
        'Tested for harmful substances' => 'ক্ষতিকর পদার্থের জন্য পরীক্ষিত',
        'Organic textile standard' => 'অর্গানিক টেক্সটাইল মান',
        'Ethical trade audit' => 'এথিক্যাল ট্রেড অডিট',
        'Quality management' => 'কোয়ালিটি ম্যানেজমেন্ট',
        'Knit, woven, sweater and denim units, from 300 to 3,000 workers.' => '৩০০ থেকে ৩,০০০ শ্রমিকের নিট, ওভেন, সোয়েটার ও ডেনিম ইউনিট।',
        'Spread across factories, so a large program never rests on one line.' => 'কয়েকটি ফ্যাক্টরিতে ভাগ করা, তাই বড় প্রোগ্রাম কখনো একটি লাইনের ওপর নির্ভর করে না।',
        'Dhaka, Gazipur, Narayanganj and Chattogram.' => 'ঢাকা, গাজীপুর, নারায়ণগঞ্জ ও চট্টগ্রাম।',
        'Capacity, quality systems and compliance are re-checked each year.' => 'প্রতি বছর সক্ষমতা, কোয়ালিটি সিস্টেম ও কমপ্লায়েন্স আবার যাচাই করা হয়।',
        'Every year' => 'প্রতি বছর',
        '4 regions' => '৪টি এলাকা',
        '1M+ pcs' => '১০ লাখ+ পিস',
        'Shade, GSM, width and shrinkage are checked before cutting.' => 'কাটিংয়ের আগে শেড, GSM, প্রস্থ ও সংকোচন চেক করা হয়।',
        'Defects are caught on the line, not at the end.' => 'ত্রুটি শেষে নয়, লাইনেই ধরা পড়ে।',
        'Random samples are measured and checked against your approved sample.' => 'র‍্যান্ডম স্যাম্পল মেপে আপনার অনুমোদিত স্যাম্পলের সাথে মেলানো হয়।',
        'Colour fastness, pilling, shrinkage and chemical tests as your brand needs.' => 'আপনার ব্র্যান্ডের চাহিদামতো কালার ফাস্টনেস, পিলিং, সংকোচন ও কেমিক্যাল টেস্ট।',
        'During sewing' => 'সেলাইয়ের সময়',
        '4-point system' => '৪-পয়েন্ট সিস্টেম',
        'Accredited labs' => 'স্বীকৃত ল্যাব',
    ];

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('This removes the old website content (after making a backup) and loads the export website starter text. Continue?')) {
            return self::FAILURE;
        }

        $stamp = now()->format('Y-m-d-His');
        $dir = storage_path('app/website-backup-' . $stamp);
        File::ensureDirectoryExists($dir, 0750);

        // 1. Backup: the whole table, and the pictures of every section that is cleared.
        $rows = Frontend::orderBy('id')->get()->map(fn ($r) => [
            'id' => $r->id,
            'data_keys' => $r->data_keys,
            'data_values' => $r->getRawOriginal('data_values'),
            'created_at' => (string) $r->created_at,
            'updated_at' => (string) $r->updated_at,
        ]);
        File::put($dir . '/frontends.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $moved = 0;
        foreach (array_merge(self::REMOVED, self::REPLACED) as $section) {
            $from = public_path('assets/images/frontend/' . $section);
            if (is_dir($from)) {
                File::copyDirectory($from, $dir . '/images/' . $section);
                File::deleteDirectory($from);
                $moved++;
            }
        }
        $this->info('Backup: ' . $rows->count() . ' content rows and ' . $moved . ' picture folders in ' . $dir);

        // 2. Remove the old content.
        $keys = [];
        foreach (array_merge(self::REMOVED, self::REPLACED) as $section) {
            $keys[] = $section . '.content';
            $keys[] = $section . '.element';
        }
        $removed = Frontend::whereIn('data_keys', $keys)->delete();
        $this->info('Removed ' . $removed . ' old content rows.');

        // 3. Starter content.
        $company = trim((string) ($this->option('company') ?: gs('site_name'))) ?: 'Our Company';
        $added = $this->seed($company);
        Cache::flush();
        $this->info('Added ' . $added . ' starter rows for ' . rtrim($company, '.') . '.');
        $this->newLine();
        $this->warn('Before announcing the site, check under Website → Edit Website Content:');
        foreach ([
            'Website Header & Footer: name, logo, address, phone, WhatsApp, email',
            'Home Numbers: your real pieces per year, factories and countries',
            'Certificates & Compliance: only certificates your factories really hold',
            'Products We Export and Product Groups: your photos, MOQ and lead times',
        ] as $line) {
            $this->line('  - ' . $line);
        }

        return self::SUCCESS;
    }

    private function seed(string $company): int
    {
        $n = 0;
        $content = function (string $key, array $values) use (&$n) {
            $row = new Frontend();
            $row->data_keys = $key . '.content';
            $row->data_values = $values;
            $row->save();
            $n++;
        };
        $element = function (string $key, array $values) use (&$n) {
            $n++;
            foreach ($values as $field => $value) {
                if (is_string($value) && isset(self::BN[$value]) && ! isset($values[$field . '_bn'])) {
                    $values[$field . '_bn'] = self::BN[$value];
                }
            }

            $row = new Frontend();
            $row->data_keys = $key . '.element';
            $row->data_values = $values;
            $row->save();

            return $row->id;
        };

        $content('site_settings', [
            'logo' => null,
            'company_name' => $company,
            'tagline' => 'Garment sourcing and export from Bangladesh: knitwear, woven, sweaters and denim from audited factories, inspected before every shipment.',
            'tagline_bn' => 'বাংলাদেশ থেকে গার্মেন্টস সোর্সিং ও রপ্তানি: অডিটেড ফ্যাক্টরি থেকে নিট, ওভেন, সোয়েটার ও ডেনিম, প্রতিটি শিপমেন্টের আগে ইন্সপেকশন।',
            'head_office' => (string) (gs('address') ?: 'Dhaka, Bangladesh'),
            'phone' => (string) (gs('phone') ?: ''),
            'whatsapp' => (string) (gs('phone') ?: ''),
            'email' => (string) (gs('email_from') ?: ''),
            'business_hours' => 'Sat–Thu, 9:00–18:00 (GMT+6)',
            'business_hours_bn' => 'শনি–বৃহস্পতি, সকাল ৯টা–সন্ধ্যা ৬টা',
            'copyright_text' => '© ' . now()->year . ' ' . rtrim($company, '.') . '. All rights reserved.',
        ]);

        $content('hero_section', [
            'background' => null,
            'kicker' => 'Buying house & garment exporter · Bangladesh',
            'kicker_bn' => 'বায়িং হাউস ও গার্মেন্টস রপ্তানিকারক · বাংলাদেশ',
            'title' => 'Your apparel, made right in Bangladesh and',
            'title_bn' => 'আপনার পোশাক, বাংলাদেশে সঠিকভাবে তৈরি এবং',
            'highlight' => 'shipped on time.',
            'highlight_bn' => 'সময়মতো শিপমেন্ট।',
            'description' => 'We match your styles with audited factories, follow every order from sample to shipment and inspect the goods before they leave. One team, one point of contact.',
            'description_bn' => 'আমরা আপনার স্টাইল অডিটেড ফ্যাক্টরির সাথে মিলিয়ে দিই, স্যাম্পল থেকে শিপমেন্ট পর্যন্ত প্রতিটি অর্ডার ফলো করি এবং মাল ছাড়ার আগে ইন্সপেকশন করি।',
        ]);

        foreach ([['10M+', 'pieces shipped a year', 'পিস বছরে শিপমেন্ট'], ['40+', 'partner factories', 'পার্টনার ফ্যাক্টরি'], ['20+', 'countries served', 'দেশে রপ্তানি'], ['98%', 'orders shipped on time', 'অর্ডার সময়মতো শিপমেন্ট']] as [$v, $l, $lb]) {
            $element('stats_section', ['value' => $v, 'label' => $l, 'label_bn' => $lb]);
        }

        $groups = [];
        foreach ([
            ['Knitwear', 'নিটওয়্যার', 'tshirt', 'T-shirts, polos, sweatshirts and hoodies in cotton, CVC and blended jerseys.'],
            ['Woven', 'ওভেন', 'shirt', 'Shirts, blouses, trousers and shorts in poplin, twill, oxford and linen blends.'],
            ['Sweaters', 'সোয়েটার', 'sweater', 'Jumpers and cardigans on 3–12 gauge machines, in cotton, acrylic and wool blends.'],
            ['Denim', 'ডেনিম', 'denim', 'Jeans, jackets and skirts with wash, laser and finishing options.'],
            ['Outerwear', 'আউটারওয়্যার', 'jacket', 'Light jackets, padded jackets and windbreakers.'],
            ['Kids wear', 'কিডস ওয়্যার', 'kids', 'Babywear and kids sets made to children\'s safety requirements.'],
            ['Activewear', 'অ্যাক্টিভওয়্যার', 'active', 'Leggings, tanks and training tops in stretch and moisture-wicking fabrics.'],
            ['Home textile', 'হোম টেক্সটাইল', 'home', 'Towels, bed linen and kitchen textiles.'],
        ] as [$title, $titleBn, $icon, $text]) {
            $groups[$icon] = $element('product_categories', ['image' => null, 'parent_id' => 0, 'icon' => $icon, 'title' => $title, 'title_bn' => $titleBn, 'description' => $text]);
        }

        $content('products', [
            'kicker' => 'Products', 'kicker_bn' => 'পণ্য',
            'title' => 'Garments we source and export', 'title_bn' => 'যে পোশাক আমরা সোর্স ও রপ্তানি করি',
            'description' => 'Every style is made to your tech pack. The ranges below show what our partner factories make most often.',
            'description_bn' => 'প্রতিটি স্টাইল আপনার টেক প্যাক অনুযায়ী তৈরি হয়। নিচে আমাদের পার্টনার ফ্যাক্টরিগুলোর সবচেয়ে বেশি করা পণ্যগুলো দেওয়া হলো।',
        ]);
        foreach ([
            ['tshirt', 'Basic & fashion T-shirts', 'বেসিক ও ফ্যাশন টি-শার্ট', 'Crew and V-neck tees for men, women and kids, plain or printed.', 'Single jersey, slub, CVC, organic cotton 140–200 gsm', 'XS–3XL', '1,000 pcs per style', '60–75 days', "Screen, pigment and digital print\nEnzyme and garment wash\nOrganic and recycled yarn on request"],
            ['tshirt', 'Polo shirts', 'পোলো শার্ট', 'Classic and sport polos with flat-knit or self-fabric collars.', 'Pique, lacoste, jersey 180–240 gsm', 'S–3XL', '800 pcs per style', '65–80 days', "Embroidered logos\nContrast tipping\nPremium mercerised options"],
            ['tshirt', 'Sweatshirts & hoodies', 'সোয়েটশার্ট ও হুডি', 'Fleece crewnecks, hoodies and joggers for retail and promotional programs.', 'Brushed fleece, French terry 240–360 gsm', 'XS–3XL', '800 pcs per style', '70–85 days', "Puff, flock and screen print\nGarment dye\nMatching sets"],
            ['shirt', 'Casual & formal shirts', 'ক্যাজুয়াল ও ফরমাল শার্ট', 'Long and short sleeve shirts in solids, checks and prints.', 'Poplin, oxford, twill, flannel, linen blends', 'S–3XL / collar sizes', '1,200 pcs per style', '75–90 days', "Yarn-dyed checks and stripes\nNon-iron finish\nRegular, slim and relaxed fits"],
            ['sweater', 'Knitted sweaters & cardigans', 'নিটেড সোয়েটার ও কার্ডিগান', 'Pullovers and cardigans on 3–12 gauge machines.', 'Cotton, acrylic, wool and viscose blends', 'XS–XXL', '1,000 pcs per style', '75–90 days', "Jacquard and intarsia\nCable and rib structures\nFully fashioned options"],
            ['denim', '5-pocket jeans', '৫-পকেট জিন্স', 'Men\'s, women\'s and kids\' jeans with a full range of washes.', 'Rigid and stretch denim 9–14 oz', '26–40 waist', '1,500 pcs per style', '80–95 days', "Stone, enzyme and acid wash\nLaser and ozone finishing\nRecycled cotton blends"],
            ['jacket', 'Padded & light jackets', 'প্যাডেড ও লাইট জ্যাকেট', 'Puffers, bombers and windbreakers for autumn and winter programs.', 'Nylon, polyester taffeta, recycled shells', 'S–XXL', '800 pcs per style', '85–100 days', "Water-repellent finishes\nRecycled polyester padding\nTaped seams on request"],
            ['kids', 'Babywear sets', 'বেবি ওয়্যার সেট', 'Bodysuits, rompers and two-piece sets for babies and toddlers.', 'Interlock, rib, organic cotton jersey', '0–36 months', '1,000 pcs per style', '60–75 days', "Nickel-free snaps\nChild-safe trims and prints\nGift packing"],
        ] as [$icon, $name, $nameBn, $desc, $fabrics, $sizes, $moq, $lead, $features]) {
            $element('products', [
                'image' => null, 'category_id' => (string) ($groups[$icon] ?? ''),
                'name' => $name, 'name_bn' => $nameBn, 'description' => $desc,
                'fabrics' => $fabrics, 'sizes' => $sizes, 'moq' => $moq, 'lead_time' => $lead, 'features' => $features,
            ]);
        }

        $content('markets_section', [
            'kicker' => 'Markets', 'kicker_bn' => 'বাজার',
            'title' => 'Shipping to buyers on four continents', 'title_bn' => 'চার মহাদেশের বায়ারদের কাছে শিপমেন্ট',
            'description' => 'We handle export papers, the forwarder and the shipping documents your bank needs.',
            'description_bn' => 'রপ্তানির কাগজপত্র, ফরওয়ার্ডার এবং ব্যাংকের প্রয়োজনীয় শিপিং ডকুমেন্ট আমরাই দেখি।',
        ]);
        foreach ([
            ['Germany', 'জার্মানি', 'Europe'], ['United Kingdom', 'যুক্তরাজ্য', 'Europe'], ['Spain', 'স্পেন', 'Europe'], ['France', 'ফ্রান্স', 'Europe'], ['Netherlands', 'নেদারল্যান্ডস', 'Europe'], ['Poland', 'পোল্যান্ড', 'Europe'],
            ['United States', 'যুক্তরাষ্ট্র', 'Americas'], ['Canada', 'কানাডা', 'Americas'],
            ['Japan', 'জাপান', 'Asia & Pacific'], ['Australia', 'অস্ট্রেলিয়া', 'Asia & Pacific'], ['South Korea', 'দক্ষিণ কোরিয়া', 'Asia & Pacific'],
            ['United Arab Emirates', 'সংযুক্ত আরব আমিরাত', 'Middle East'],
        ] as [$country, $countryBn, $region]) {
            $element('markets_section', ['country' => $country, 'country_bn' => $countryBn, 'region' => $region]);
        }

        $content('process_section', [
            'kicker' => 'How we work', 'kicker_bn' => 'আমরা যেভাবে কাজ করি',
            'title' => 'From inquiry to shipment', 'title_bn' => 'ইনকোয়ারি থেকে শিপমেন্ট',
            'description' => 'One merchandiser follows your order through every step and keeps you updated.',
            'description_bn' => 'একজন মার্চেন্ডাইজার প্রতিটি ধাপে আপনার অর্ডার ফলো করেন এবং আপনাকে জানান।',
        ]);
        foreach ([
            ['Inquiry', 'ইনকোয়ারি', 'Send your tech pack or a reference sample with quantity, destination and ship date.', 'Day 1', 'দিন ১'],
            ['Sampling', 'স্যাম্পলিং', 'We pick the right factory and make a proto or fit sample for your comments.', '7–14 days', '৭–১৪ দিন'],
            ['Costing', 'কস্টিং', 'You get a clear FOB price per style, with fabric, trims and the delivery terms.', '2–3 days', '২–৩ দিন'],
            ['Order', 'অর্ডার', 'You confirm the purchase order; we book fabric and agree the time and action plan.', 'PO + LC or TT', 'PO + LC বা TT'],
            ['Production', 'প্রোডাকশন', 'Cutting, sewing and finishing, with weekly updates and inline quality checks.', '45–70 days', '৪৫–৭০ দিন'],
            ['Inspection', 'ইন্সপেকশন', 'A final AQL inspection checks the goods before they are packed for export.', 'Before shipment', 'শিপমেন্টের আগে'],
            ['Shipment', 'শিপমেন্ট', 'We book the vessel or flight and send you the shipping documents.', 'Sea or air', 'সমুদ্র বা আকাশপথ'],
        ] as [$t, $tb, $text, $d, $db]) {
            $element('process_section', ['title' => $t, 'title_bn' => $tb, 'text' => $text, 'duration' => $d, 'duration_bn' => $db]);
        }

        $content('certifications_section', [
            'kicker' => 'Compliance', 'kicker_bn' => 'কমপ্লায়েন্স',
            'title' => 'Factories that meet your standards', 'title_bn' => 'আপনার মানদণ্ড মেনে চলা ফ্যাক্টরি',
            'description' => 'We work with factories that hold the audits and certificates our buyers ask for, and keep the reports on file.',
            'description_bn' => 'বায়াররা যে অডিট ও সার্টিফিকেট চান, সেগুলো থাকা ফ্যাক্টরির সাথেই আমরা কাজ করি।',
        ]);
        foreach ([
            ['amfori BSCI', 'Social compliance audit'], ['WRAP', 'Responsible production'], ['OEKO-TEX® Standard 100', 'Tested for harmful substances'],
            ['GOTS', 'Organic textile standard'], ['Sedex / SMETA', 'Ethical trade audit'], ['ISO 9001', 'Quality management'],
        ] as [$name, $text]) {
            $element('certifications_section', ['logo' => null, 'name' => $name, 'text' => $text]);
        }

        $content('sourcing_section', [
            'image' => null,
            'kicker' => 'Sourcing', 'kicker_bn' => 'সোর্সিং',
            'title' => 'The right factory for every style', 'title_bn' => 'প্রতিটি স্টাইলের জন্য সঠিক ফ্যাক্টরি',
            'description' => "We work with a network of audited factories across Bangladesh's garment clusters. Each one is visited and evaluated before it gets an order, so your style goes where it is made best.\n\nFabric, trims and accessories are sourced locally where we can, which keeps lead times short.",
            'description_bn' => "বাংলাদেশের গার্মেন্টস এলাকাগুলোতে অডিটেড ফ্যাক্টরির নেটওয়ার্কের সাথে আমরা কাজ করি। অর্ডার দেওয়ার আগে প্রতিটি ফ্যাক্টরি পরিদর্শন ও মূল্যায়ন করা হয়।\n\nযেখানে সম্ভব ফেব্রিক ও এক্সেসরিজ দেশেই সংগ্রহ করা হয়, তাই লিড টাইম কম থাকে।",
        ]);
        foreach ([
            ['Partner factories', 'পার্টনার ফ্যাক্টরি', '40+', 'Knit, woven, sweater and denim units, from 300 to 3,000 workers.'],
            ['Monthly capacity', 'মাসিক সক্ষমতা', '1M+ pcs', 'Spread across factories, so a large program never rests on one line.'],
            ['Where we source', 'যেখান থেকে সোর্স করি', '4 regions', 'Dhaka, Gazipur, Narayanganj and Chattogram.'],
            ['Factory checks', 'ফ্যাক্টরি যাচাই', 'Every year', 'Capacity, quality systems and compliance are re-checked each year.'],
        ] as [$t, $tb, $v, $text]) {
            $element('sourcing_section', ['title' => $t, 'title_bn' => $tb, 'value' => $v, 'text' => $text]);
        }

        $content('quality_section', [
            'image' => null,
            'kicker' => 'Quality', 'kicker_bn' => 'কোয়ালিটি',
            'title' => 'Checked before it leaves the factory', 'title_bn' => 'ফ্যাক্টরি ছাড়ার আগেই চেক করা',
            'description' => "Our own QC team checks fabric, the first pieces off the line, production in progress and the packed goods. Final inspections follow AQL sampling (ISO 2859-1), and you get the report before shipment.\n\nThird-party inspections and lab tests are arranged whenever your brand asks for them.",
            'description_bn' => "আমাদের নিজস্ব QC টিম ফেব্রিক, লাইনের প্রথম পিস, চলমান প্রোডাকশন এবং প্যাক করা মাল চেক করে। ফাইনাল ইন্সপেকশন AQL স্যাম্পলিং (ISO 2859-1) অনুযায়ী হয় এবং শিপমেন্টের আগে আপনি রিপোর্ট পান।\n\nআপনার ব্র্যান্ড চাইলে থার্ড-পার্টি ইন্সপেকশন ও ল্যাব টেস্টের ব্যবস্থা করা হয়।",
        ]);
        foreach ([
            ['Fabric inspection', 'ফেব্রিক ইন্সপেকশন', '4-point system', 'Shade, GSM, width and shrinkage are checked before cutting.'],
            ['Inline inspection', 'ইনলাইন ইন্সপেকশন', 'During sewing', 'Defects are caught on the line, not at the end.'],
            ['Pre-final & final', 'প্রি-ফাইনাল ও ফাইনাল', 'AQL 2.5 / 4.0', 'Random samples are measured and checked against your approved sample.'],
            ['Lab tests', 'ল্যাব টেস্ট', 'Accredited labs', 'Colour fastness, pilling, shrinkage and chemical tests as your brand needs.'],
        ] as [$t, $tb, $v, $text]) {
            $element('quality_section', ['title' => $t, 'title_bn' => $tb, 'value' => $v, 'text' => $text]);
        }

        $content('about_section', [
            'image' => null,
            'kicker' => 'About us', 'kicker_bn' => 'আমাদের সম্পর্কে',
            'title' => $company . ': your partner in Bangladesh', 'title_bn' => $company . ': বাংলাদেশে আপনার পার্টনার',
            'description' => "We are a buying house and garment exporter based in Bangladesh, the world's second largest apparel exporter. We work for brands, importers and retailers who want reliable factories and one team that answers for the whole order.\n\nOur merchandisers, quality controllers and shipping team follow each order from the first sample to the shipping documents.",
            'description_bn' => "আমরা বাংলাদেশভিত্তিক একটি বায়িং হাউস ও গার্মেন্টস রপ্তানিকারক। বিশ্বস্ত ফ্যাক্টরি এবং পুরো অর্ডারের দায়িত্ব নেওয়া একটি টিম চান এমন ব্র্যান্ড, ইমপোর্টার ও রিটেইলারদের জন্য আমরা কাজ করি।\n\nআমাদের মার্চেন্ডাইজার, কোয়ালিটি কন্ট্রোলার ও শিপিং টিম প্রথম স্যাম্পল থেকে শিপিং ডকুমেন্ট পর্যন্ত প্রতিটি অর্ডার ফলো করে।",
            'mission' => 'To make sourcing from Bangladesh simple, transparent and on time for every buyer.',
            'mission_bn' => 'প্রতিটি বায়ারের জন্য বাংলাদেশ থেকে সোর্সিং সহজ, স্বচ্ছ ও সময়মতো করা।',
            'vision' => 'To be the first call for brands that want quality garments made responsibly.',
            'vision_bn' => 'দায়িত্বশীলভাবে তৈরি মানসম্মত পোশাকের জন্য ব্র্যান্ডগুলোর প্রথম পছন্দ হওয়া।',
        ]);

        $content('contact_section', [
            'kicker' => 'Contact', 'kicker_bn' => 'যোগাযোগ',
            'title' => 'Talk to our merchandising team', 'title_bn' => 'আমাদের মার্চেন্ডাইজিং টিমের সাথে কথা বলুন',
            'description' => 'Call, write or send a WhatsApp message. We answer within one working day.',
            'description_bn' => 'ফোন, ইমেইল বা হোয়াটসঅ্যাপে যোগাযোগ করুন। এক কর্মদিবসের মধ্যে উত্তর দিই।',
        ]);

        $content('inquiry_section', [
            'kicker' => 'Inquiry', 'kicker_bn' => 'ইনকোয়ারি',
            'title' => 'Tell us what you need', 'title_bn' => 'আপনার কী দরকার জানান',
            'description' => 'A few details are enough to start: the style, the quantity, where it goes and when.',
            'description_bn' => 'শুরু করতে কয়েকটি তথ্যই যথেষ্ট: স্টাইল, পরিমাণ, কোথায় যাবে এবং কবে।',
            'reply_time' => 'We reply within one working day.', 'reply_time_bn' => 'এক কর্মদিবসের মধ্যে উত্তর দিই।',
            'thank_you' => 'A merchandiser will look at your style and reply within one working day with factory options and the next steps.',
            'thank_you_bn' => 'একজন মার্চেন্ডাইজার আপনার স্টাইল দেখে এক কর্মদিবসের মধ্যে ফ্যাক্টরির বিকল্প ও পরবর্তী ধাপ জানিয়ে উত্তর দেবেন।',
        ]);

        $content('faq_section', [
            'kicker' => 'FAQ', 'kicker_bn' => 'প্রশ্নোত্তর',
            'title' => 'Questions buyers often ask', 'title_bn' => 'বায়াররা যা প্রায়ই জানতে চান',
        ]);
        foreach ([
            ['What is your minimum order quantity?', 'সর্বনিম্ন অর্ডার কত?', 'It depends on the product: usually 800–1,500 pieces per style, split over two or three colours. Smaller first orders can be discussed.', 'পণ্যের ওপর নির্ভর করে: সাধারণত প্রতি স্টাইলে ৮০০–১,৫০০ পিস, দুই-তিনটি রঙে ভাগ করে। প্রথম অর্ডার ছোট হলে আলোচনা করা যায়।'],
            ['How long does an order take?', 'একটি অর্ডারে কত সময় লাগে?', 'Most orders ship 60–90 days after the order and the approved sample, depending on fabric and finishing.', 'অর্ডার ও স্যাম্পল অনুমোদনের পর সাধারণত ৬০–৯০ দিনে শিপমেন্ট হয়, ফেব্রিক ও ফিনিশিংয়ের ওপর নির্ভর করে।'],
            ['Do you make samples?', 'আপনারা কি স্যাম্পল বানান?', 'Yes. Proto, fit, size-set and shipment samples are made by the factory that will produce the order.', 'হ্যাঁ। প্রোটো, ফিট, সাইজ-সেট ও শিপমেন্ট স্যাম্পল সেই ফ্যাক্টরিই বানায় যেখানে অর্ডার হবে।'],
            ['Which payment terms do you accept?', 'কোন পেমেন্ট শর্তে কাজ করেন?', 'Irrevocable LC at sight, or TT in advance and against documents for regular buyers.', 'অপরিবর্তনীয় এলসি (at sight), অথবা নিয়মিত বায়ারদের জন্য অগ্রিম টিটি ও ডকুমেন্টের বিপরীতে টিটি।'],
            ['Who checks the quality?', 'কোয়ালিটি কে চেক করে?', 'Our own QC team inspects inline and before shipment using AQL sampling. Third-party inspection can be added.', 'আমাদের নিজস্ব QC টিম ইনলাইন ও শিপমেন্টের আগে AQL স্যাম্পলিং অনুযায়ী ইন্সপেকশন করে। চাইলে থার্ড-পার্টি ইন্সপেকশনও যোগ করা যায়।'],
            ['On which terms do you ship?', 'কোন শর্তে শিপমেন্ট করেন?', 'Usually FOB Chattogram or Dhaka airport. CFR and CIF can be quoted on request.', 'সাধারণত FOB চট্টগ্রাম বা ঢাকা বিমানবন্দর। চাইলে CFR ও CIF দর দেওয়া যায়।'],
        ] as [$q, $qb, $a, $ab]) {
            $element('faq_section', ['question' => $q, 'question_bn' => $qb, 'answer' => $a, 'answer_bn' => $ab]);
        }

        return $n;
    }
}
