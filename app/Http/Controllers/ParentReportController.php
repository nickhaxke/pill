<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientGuardian;
use App\Models\ReportDispatchLog;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\ParentReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParentReportController extends Controller
{
    public function show(Request $request, Client $client, CentreScopeService $scope, ParentReportService $reportSvc, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reports.parent'), 403);

        $clientCentreId = $client->currentCentreId();
        if ($clientCentreId !== null) {
            $scope->assertCanAccessCentre($user, $clientCentreId);
        }

        $canViewClinicalVitals = $authz->canViewClinicalChart($user)
            && $clientCentreId !== null
            && in_array($clientCentreId, $authz->accessibleClinicalCentreIds($user), true);

        $includeFee = $request->boolean('include_fees', true);
        $report = $reportSvc->compileClientReportData($client, $includeFee, $canViewClinicalVitals);
        $dispatchLogs = $client->reportDispatchLogs()->with(['guardian', 'dispatcher'])->limit(15)->get();

        return view('reports.parent-report', compact('report', 'dispatchLogs', 'includeFee', 'canViewClinicalVitals'));
    }

    public function dispatch(Request $request, Client $client, CentreScopeService $scope, ParentReportService $reportSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reports.parent'), 403);

        $clientCentreId = $client->currentCentreId();
        if ($clientCentreId !== null) {
            $scope->assertCanAccessCentre($user, $clientCentreId);
        }

        $data = $request->validate([
            'guardian_id' => ['required', 'integer', 'exists:client_guardians,id'],
            'channel' => ['required', 'in:pdf_download,print,email,whatsapp_share'],
            'include_fees' => ['nullable', 'boolean'],
        ]);

        $guardian = ClientGuardian::query()
            ->where('id', (int) $data['guardian_id'])
            ->where('client_id', $client->id)
            ->firstOrFail();

        // Rule 4.1: Recipient Whitelist
        abort_unless($guardian->can_receive_reports, 403, 'Guardian is not authorized to receive reports.');

        $compiled = $reportSvc->compileClientReportData($client, $request->boolean('include_fees', true));
        $adm = $compiled['admission'];

        $snapshot = "SHMS Report for {$client->displayName()} ({$client->client_code}): "
            .'Stay Day '.($adm?->stayDayCount() ?? 1).', '
            ."Attendance {$compiled['attendance_pct']}%, "
            ."Sessions Attended {$compiled['sessions_attended_count']}.";

        if ($compiled['include_fee_summary']) {
            $snapshot .= ' Balance Due: TZS '.number_format($compiled['fee_summary']['balance_due']).'.';
        }

        $log = ReportDispatchLog::create([
            'client_id' => $client->id,
            'admission_id' => $adm?->id,
            'guardian_id' => $guardian->id,
            'report_type' => 'parent_progress_pdf',
            'channel' => $data['channel'],
            'recipient_contact' => $data['channel'] === 'email' ? ($guardian->email ?: $guardian->phone) : $guardian->phone,
            'summary_snapshot' => $snapshot,
            'dispatched_by' => $user->id,
            'approved_by' => $user->id,
            'dispatched_at' => now(),
        ]);

        AuditLogger::record('report.parent_dispatched', $log, $clientCentreId, null, [
            'guardian' => $guardian->full_name,
            'channel' => $data['channel'],
        ]);

        if ($data['channel'] === 'whatsapp_share') {
            $waDigits = preg_replace('/\D+/', '', $guardian->phone);
            if (str_starts_with($waDigits, '0')) {
                $waDigits = '255'.substr($waDigits, 1);
            }
            $waUrl = 'https://wa.me/'.$waDigits.'?text='.urlencode($snapshot);

            return back()
                ->with('success', "Dispatch logged for {$guardian->full_name} via WhatsApp.")
                ->with('whatsapp_url', $waUrl);
        }

        return back()->with('success', "Report dispatch logged for {$guardian->full_name} via {$data['channel']}.");
    }
}
