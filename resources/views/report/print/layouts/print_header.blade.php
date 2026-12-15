{{-- Kept for any view that still includes it: the shared letterhead. --}}
@include('report.inc.letterhead', [
    'reportTitle' => trim($__env->yieldContent('title')),
    'period' => \App\Lib\ReportFormat::period($data['range_date'] ?? null, $data['as_of'] ?? null),
    'filters' => $data['report_filters'] ?? [],
    'embedLogo' => true,
])
