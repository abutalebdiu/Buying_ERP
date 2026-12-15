<?php

/**
 * Opens every admin list / form / detail / print page as the super admin, in-process, and reports any page that
 * answers with an error. Everything runs inside one database transaction that is rolled back at the end, so a page
 * that writes on GET leaves nothing behind.
 *
 *   php tools/demo/smoke.php                      all pages
 *   php tools/demo/smoke.php admin.sourcing       only routes whose name starts with this
 *   php tools/demo/smoke.php admin.order --verbose  also list the pages that are fine
 *
 * Pages that take a record (show / edit / print) are opened with the first record found for the route's model;
 * a route whose table is empty is reported as "no data".
 */

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$prefix = $argv[1] ?? 'admin.';
if (str_starts_with($prefix, '--')) {
    $prefix = 'admin.';
}
$verbose = in_array('--verbose', $argv, true);

// Page names that only read. Anything else (login, delete, status, send, backup...) is left alone.
$safe = ['index', 'create', 'edit', 'show', 'print', 'desk', 'statement', 'all', 'report', 'list', 'detail', 'history', 'log', 'logins', 'ledger', 'register', 'open', 'view', 'dashboard',
    'profile', 'notifications', 'closed', 'answered', 'pending', 'tracking', 'orderprofit', 'inventoryvalue', 'balancesheet', 'incomestatement', 'trialbalance', 'profitloss', 'purchasesell',
    'customersupplier', 'stockreport', 'stockadjustment', 'productpurchasereport', 'productsalesreport', 'expensereport', 'registerreport', 'cashregister', 'collection', 'taxdeduction',
    'receivableageing', 'payableageing', 'operatingcost', 'ratios', 'cashflow', 'generalledger', 'customerledger', 'supplierledger', 'ledgerbulk', 'printpi', 'printci', 'printpl', 'revision',
    'deliveries', 'sizegrid', 'custody', 'movements', 'stock', 'production', 'inspection', 'review', 'members', 'addlines', 'adddefects', 'editorder', 'editline', 'opening', 'withdrawal',
    'fundstatement', 'profit', 'reconciliation', 'preview', 'template', 'manage', 'sections', 'pages', 'seo', 'global', 'templates', 'setting', 'configuration', 'active', 'banned', 'email', 'sms'];

Auth::shouldUse('admin');
Auth::guard('admin')->loginUsingId(1);

DB::beginTransaction();
$ok = $bad = $skipped = 0;
$problems = [];
$started = microtime(true);

foreach (Route::getRoutes() as $route) {
    $name = $route->getName();
    if (! $name || ! str_starts_with($name, $prefix) || ! in_array('GET', $route->methods(), true)) {
        continue;
    }
    $last = substr($name, strrpos($name, '.') + 1);
    if (! in_array($last, $safe, true)) {
        continue;
    }

    $params = [];
    $missing = false;
    foreach ($route->signatureParameters(['subClass' => Illuminate\Contracts\Routing\UrlRoutable::class]) as $p) {
        $class = $p->getType()?->getName();
        $row = $class ? $class::query()->orderBy('id')->first() : null;
        if (! $row) {
            $missing = true;
            break;
        }
        $params[$p->getName()] = $row->getRouteKey();
    }
    // Plain {id} style parameters: use 1 when the page takes any other parameter we could not bind.
    foreach ($route->parameterNames() as $n) {
        if (! isset($params[$n])) {
            $params[$n] = 1;
        }
    }
    if ($missing) {
        $skipped++;
        if ($verbose) {
            echo "SKIP  {$name}  (no data for its record)\n";
        }

        continue;
    }

    try {
        $uri = route($name, $params, false);
        $request = Request::create($uri, 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/html']);
        $response = $kernel->handle($request);
        $status = $response->getStatusCode();
        $err = $response->exception ?? null;
        $isErr = $status >= 500 || $err !== null;
        if ($isErr) {
            $bad++;
            $problems[] = sprintf("%-4s %s  %s\n       %s", $status, $name, $uri, $err ? get_class($err) . ': ' . mb_substr(preg_replace('/\s+/', ' ', $err->getMessage()), 0, 240) . ' @ ' . basename($err->getFile()) . ':' . $err->getLine() : 'server error');
        } else {
            $ok++;
            if ($verbose) {
                echo sprintf("%-4s %s %s\n", $status, $name, $uri);
            }
        }
        $kernel->terminate($request, $response);
    } catch (Throwable $e) {
        $bad++;
        $problems[] = sprintf("EXC  %s\n       %s: %s @ %s:%d", $name, get_class($e), mb_substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 240), basename($e->getFile()), $e->getLine());
    }
}

while (DB::transactionLevel() > 0) {
    DB::rollBack();
}

echo "\n" . implode("\n", $problems) . ($problems ? "\n" : '');
printf("\n%d pages fine, %d with errors, %d skipped (no data) in %.0f s\n", $ok, $bad, $skipped, microtime(true) - $started);
exit($bad ? 1 : 0);
