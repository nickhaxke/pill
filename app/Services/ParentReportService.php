<?php

namespace App\Services;

use App\Models\Client;

class ParentReportService
{
    /**
     * Compile RPT-01 Unified Client Master Progress Report data.
     * Strictly excludes confidential clinical psychotherapy notes, confidential raw lab disclosures,
     * and raw clinical vital measurements for non-clinical/parent viewers.
     */
    public function compileClientReportData(Client $client, bool $includeFeeSummary = true, bool $includeClinicalVitals = false): array
    {
        $relations = [
            'guardians',
            'activeAdmission.centre',
            'activeAdmission.bed',
            'latestAdmission.centre',
            'latestAdmission.bed',
            'rollCalls',
            'sessionAttendances.session',
            'behaviorIncidents' => fn ($q) => $q->where('share_with_parent', true)->orWhere('category', 'milestone'),
            'medicalConsultations.doctor',
            'therapySessions.psychologist',
            'invoices',
            'payments',
        ];
        if ($includeClinicalVitals) {
            $relations[] = 'nursingVitals';
        }
        $client->load($relations);

        $admission = $client->activeAdmission ?? $client->latestAdmission;
        $totalRolls = $client->rollCalls->count();
        $presentRolls = $client->rollCalls->where('status', 'present')->count();
        $attendancePct = $totalRolls > 0 ? (int) round(($presentRolls / $totalRolls) * 100) : 100;

        $attendedSessions = $client->sessionAttendances->where('attended', true);
        $facilitators = $attendedSessions
            ->map(fn ($a) => $a->session?->facilitator_name)
            ->filter()
            ->unique()
            ->values();

        // Only parent_safe_summary from therapy sessions — NEVER confidential_clinical_notes!
        $therapySummaries = $client->therapySessions->map(fn ($ts) => [
            'date' => $ts->session_date,
            'mode' => $ts->mode,
            'psychologist' => $ts->psychologist?->name,
            'progress_score' => $ts->progress_score,
            'parent_safe_summary' => $ts->parent_safe_summary,
            'next_goal' => $ts->next_goal,
        ]);

        $avgProgress = $client->therapySessions->count() > 0
            ? round((float) $client->therapySessions->avg('progress_score'), 1)
            : null;

        $latestVital = $includeClinicalVitals ? $client->nursingVitals->first() : null;
        $doctorSafeNotes = $client->medicalConsultations
            ->pluck('parent_safe_note')
            ->filter()
            ->values();

        $totalBilled = (float) $client->invoices->whereNotIn('status', ['voided', 'waived'])->sum('net_total');
        $totalPaid = (float) $client->invoices->whereNotIn('status', ['voided', 'waived'])->sum('amount_paid');
        $balanceDue = max(0.0, $totalBilled - $totalPaid);

        return [
            'client' => $client,
            'admission' => $admission,
            'attendance_pct' => $attendancePct,
            'sessions_attended_count' => $attendedSessions->count(),
            'recent_sessions' => $attendedSessions->take(8),
            'facilitators' => $facilitators,
            'behavior_milestones' => $client->behaviorIncidents->take(8),
            'latest_vital' => $latestVital,
            'doctor_safe_notes' => $doctorSafeNotes,
            'therapy_summaries' => $therapySummaries,
            'avg_progress' => $avgProgress,
            'include_fee_summary' => $includeFeeSummary,
            'fee_summary' => [
                'total_billed' => $totalBilled,
                'total_paid' => $totalPaid,
                'balance_due' => $balanceDue,
            ],
            'authorized_guardians' => $client->guardians->where('can_receive_reports', true)->values(),
        ];
    }
}
