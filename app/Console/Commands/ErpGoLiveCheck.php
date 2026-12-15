<?php

namespace App\Console\Commands;

use App\Support\GoLive;
use Illuminate\Console\Command;

/** Read-only server check before and after going live on cPanel. Exit code 1 when anything must be fixed. */
class ErpGoLiveCheck extends Command
{
    protected $signature = 'erp:go-live-check';

    protected $description = 'Check this server for going live: PHP, .env, folders, database, cron and backups (changes nothing).';

    public function handle(): int
    {
        $checks = GoLive::checks();
        $mark = ['ok' => '<info>OK</info>', 'warn' => '<comment>CHECK</comment>', 'fail' => '<error>FIX</error>'];
        $this->table(['', 'Group', 'Item', 'Found', 'How to fix'], array_map(fn ($c) => [
            $mark[$c['state']], $c['group'], $c['label'], $c['found'], $c['state'] === 'ok' ? '' : (string) $c['fix'],
        ], $checks));
        $count = GoLive::summary($checks);
        $this->line(sprintf('OK %d · CHECK %d · FIX %d', $count['ok'], $count['warn'], $count['fail']));

        return $count['fail'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
