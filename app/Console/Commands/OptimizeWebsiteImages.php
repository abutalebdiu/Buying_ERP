<?php

namespace App\Console\Commands;

use App\Models\Setting\Frontend;
use Illuminate\Console\Command;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

/**
 * Makes WebP copies of heavy website pictures and points the content at them.
 * The original files stay where they are, so a change can be undone by hand.
 */
class OptimizeWebsiteImages extends Command
{
    protected $signature = 'website:optimize-images {--apply : Write the files and update the content} {--min=150 : Only files larger than this many KB}';

    protected $description = 'Shrink large website images (dry run without --apply)';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $min = max(1, (int) $this->option('min')) * 1024;
        $manager = new ImageManager(new Driver());
        $found = $saved = 0;

        foreach (Frontend::where('data_keys', 'like', '%.element')->orWhere('data_keys', 'like', '%.content')->get() as $row) {
            $section = strtok($row->data_keys, '.');
            $data = (array) $row->data_values;
            $changed = false;

            foreach ($data as $field => $value) {
                if (!is_string($value) || !preg_match('/^[\w\-]+\.(jpe?g|png)$/i', $value)) {
                    continue;
                }

                $folder = public_path("assets/images/frontend/$section");
                $source = "$folder/$value";
                if (!is_file($source) || filesize($source) < $min) {
                    continue;
                }

                $name = pathinfo($value, PATHINFO_FILENAME) . '.webp';
                $image = $manager->decodePath($source)->scaleDown(width: 1600);
                $encoded = (string) $image->encodeUsingFormat(Format::WEBP, quality: 82);

                if (strlen($encoded) >= filesize($source)) {
                    continue;
                }

                $found++;
                $saved += filesize($source) - strlen($encoded);
                $this->line(sprintf('%s/%s  %d KB -> %d KB', $section, $value, filesize($source) / 1024, strlen($encoded) / 1024));

                if ($apply) {
                    file_put_contents("$folder/$name", $encoded);
                    $data[$field] = $name;
                    $changed = true;
                }
            }

            if ($changed) {
                $row->data_values = $data;
                $row->save();
            }
        }

        $this->info(sprintf('%d image(s), %d KB %s.', $found, $saved / 1024, $apply ? 'saved' : 'could be saved'));
        if (!$apply && $found) {
            $this->comment('Nothing was changed. Back up first, then run with --apply.');
        }

        return self::SUCCESS;
    }
}
