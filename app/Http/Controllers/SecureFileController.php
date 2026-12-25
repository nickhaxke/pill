<?php

namespace App\Http\Controllers;

use App\Models\AdmissionIntake;
use App\Models\BehaviorIncident;
use App\Models\Client;
use App\Models\ClinicalLabRecord;
use App\Models\ExpenseRequisition;
use App\Models\ExpenseRetirement;
use App\Models\MaintenanceTicket;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureFileController extends Controller
{
    public function labRecord(Request $request, ClinicalLabRecord $labRecord, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $authz->canViewClinicalChart($user),
            403,
            'Confidential lab records are restricted.'
        );
        $authz->assertClinicalCentreScope($user, (int) $labRecord->centre_id);

        AuditLogger::record('clinical.lab_viewed', $labRecord, (int) $labRecord->centre_id, null, [
            'client_id' => $labRecord->client_id,
            'test_type' => $labRecord->test_type,
        ]);

        return $this->streamPrivateOrLegacy($labRecord->attachment_path);
    }

    public function clientPhoto(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clients.view'), 403);

        $centreId = $client->currentCentreId();
        if ($centreId !== null) {
            $scope->assertCanAccessCentre($user, $centreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403);
        }

        return $this->streamPrivateOrLegacy($client->photo_path);
    }

    public function incidentPhoto(Request $request, BehaviorIncident $incident, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        abort_unless($authz->canViewHouseOps($user) || $authz->canViewClinicalChart($user), 403);
        $scope->assertCanAccessCentre($user, (int) $incident->centre_id);

        return $this->streamPrivateOrLegacy($incident->photo_path);
    }

    public function maintenancePhoto(Request $request, MaintenanceTicket $ticket, string $type, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        abort_unless($authz->canAccessMaintenance($user), 403, 'Maintenance attachments are restricted.');
        $scope->assertCanAccessCentre($user, (int) $ticket->centre_id);

        $path = $type === 'after' ? $ticket->after_photo_path : $ticket->before_photo_path;

        return $this->streamPrivateOrLegacy($path);
    }

    public function requisitionQuote(Request $request, ExpenseRequisition $requisition, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        $isOwner = (int) $requisition->requested_by === (int) $user->id;
        abort_unless(
            $isOwner || $authz->hasAnyPermission($user, ['finance.billing', 'finance.requisitions.endorse', 'finance.requisitions.approve']),
            403,
            'Financial requisition attachments are restricted.'
        );
        $scope->assertCanAccessCentre($user, (int) $requisition->centre_id);

        return $this->streamPrivateOrLegacy($requisition->quote_photo_path);
    }

    public function retirementReceipt(Request $request, ExpenseRetirement $retirement, int $index, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        $disb = $retirement->disbursement;
        $req = $disb?->requisition;
        $isOwner = (int) ($disb?->custodian_user_id ?? 0) === (int) $user->id
            || (int) ($req?->requested_by ?? 0) === (int) $user->id;
        abort_unless(
            $isOwner || $authz->hasAnyPermission($user, ['finance.billing', 'finance.requisitions.endorse', 'finance.requisitions.approve']),
            403,
            'Financial retirement receipts are restricted.'
        );

        $centreId = $req?->centre_id;
        if ($centreId !== null) {
            $scope->assertCanAccessCentre($user, (int) $centreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403);
        }

        $paths = $retirement->receipt_photo_paths ?? [];
        $path = $paths[$index] ?? null;

        return $this->streamPrivateOrLegacy($path);
    }

    public function retirementAfterPhoto(Request $request, ExpenseRetirement $retirement, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        $disb = $retirement->disbursement;
        $req = $disb?->requisition;
        $isOwner = (int) ($disb?->custodian_user_id ?? 0) === (int) $user->id
            || (int) ($req?->requested_by ?? 0) === (int) $user->id;
        abort_unless(
            $isOwner || $authz->hasAnyPermission($user, ['finance.billing', 'finance.requisitions.endorse', 'finance.requisitions.approve']) || $authz->canAccessMaintenance($user),
            403,
            'Retirement verification photos are restricted.'
        );

        $centreId = $req?->centre_id;
        if ($centreId !== null) {
            $scope->assertCanAccessCentre($user, (int) $centreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403);
        }

        return $this->streamPrivateOrLegacy($retirement->after_work_photo_path);
    }

    public function intakeDocument(Request $request, AdmissionIntake $intake, int $index, CentreScopeService $scope, AuthorizationService $authz): StreamedResponse
    {
        $user = $request->user();
        $hasAdminIntakeAccess = $authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'admissions.approve']);
        $hasClinicalAccess = $authz->canViewClinicalChart($user);
        abort_unless(
            $hasAdminIntakeAccess || $hasClinicalAccess,
            403,
            'Intake administrative documents are restricted.'
        );
        if ($hasAdminIntakeAccess) {
            $scope->assertCanAccessCentre($user, (int) $intake->centre_id);
        } else {
            $authz->assertClinicalCentreScope($user, (int) $intake->centre_id);
        }

        $docs = $intake->supporting_documents ?? [];
        $doc = $docs[$index] ?? null;
        $path = is_array($doc) ? ($doc['path'] ?? null) : null;

        AuditLogger::record('intake.document_viewed', $intake, (int) $intake->centre_id, null, [
            'intake_ref' => $intake->intake_ref,
            'document_index' => $index,
            'label' => is_array($doc) ? ($doc['label'] ?? null) : null,
        ]);

        return $this->streamPrivateOrLegacy($path);
    }

    private function streamPrivateOrLegacy(?string $path): StreamedResponse
    {
        abort_if(! $path || str_contains($path, '..'), 404);

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path, basename($path), [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path, basename($path), [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404);
    }
}
