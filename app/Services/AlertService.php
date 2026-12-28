<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\SystemNotification;
use App\Models\User;

class AlertService
{
    /**
     * Notify all HQ leadership tiers plus the Head Supervisor(s) of the given centre.
     */
    public static function notifyLeadershipAndCentreHead(
        int $centreId,
        string $severity,
        string $category,
        string $title,
        string $message,
        ?string $actionUrl = null,
    ): void {
        $hqUsers = User::query()
            ->where('is_active', true)
            ->whereIn('role_key', [
                UserRole::TopDirector->value,
                UserRole::Manager->value,
                UserRole::AssistantManager->value,
            ])
            ->pluck('id');

        $centreHeadUsers = User::query()
            ->where('is_active', true)
            ->where('role_key', UserRole::HeadSupervisor->value)
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $centreId))
            ->pluck('id');

        $recipientIds = $hqUsers->merge($centreHeadUsers)->unique()->values();

        foreach ($recipientIds as $recipientId) {
            $notification = SystemNotification::create([
                'user_id' => $recipientId,
                'centre_id' => $centreId,
                'severity' => $severity,
                'category' => $category,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
            PushNotificationService::dispatchForSystemNotification($notification);
        }
    }

    /**
     * Notify Doctors assigned to a centre (users with clinical.doctor permission) when Reception pushes an intake patient.
     * Non-clinical executive accounts (e.g., Top Director without clinical.doctor) are excluded under Option A.
     */
    public static function notifyCentreDoctors(
        int $centreId,
        string $title,
        string $message,
        ?string $actionUrl = null,
    ): void {
        $doctors = User::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('role_key', UserRole::Doctor->value)
                    ->orWhereHas('roles', fn ($rq) => $rq
                        ->where('roles.is_active', true)
                        ->whereHas('permissions', fn ($pq) => $pq->where('slug', 'clinical.doctor')));
            })
            ->where(function ($q) use ($centreId) {
                $q->whereHas('centres', fn ($cq) => $cq->where('centres.id', $centreId))
                    ->orWhere('scope_mode', 'global');
            })
            ->pluck('id');

        foreach ($doctors->unique() as $recipientId) {
            $notification = SystemNotification::create([
                'user_id' => $recipientId,
                'centre_id' => $centreId,
                'severity' => 'warning',
                'category' => 'doctor_push',
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
            PushNotificationService::dispatchForSystemNotification($notification);
        }
    }

    /**
     * Notify assigned Clinical Team (Doctor, Nurse, Psychologist/Counsellor) for a centre.
     * Excludes non-clinical executives (Option A).
     *
     * @param  array<int, string>  $permissionSlugs
     */
    public static function notifyCentreByPermissions(
        int $centreId,
        array $permissionSlugs,
        string $severity,
        string $category,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?int $excludeUserId = null,
    ): void {
        $isClinicalAlert = ! empty(array_intersect($permissionSlugs, AuthorizationService::CLINICAL_CHART_PERMISSIONS));

        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($rq) => $rq
                ->where('roles.is_active', true)
                ->whereHas('permissions', fn ($pq) => $pq->whereIn('slug', $permissionSlugs)))
            ->where(function ($q) use ($centreId, $isClinicalAlert) {
                $q->whereHas('centres', fn ($cq) => $cq->where('centres.id', $centreId))
                    ->orWhereHas('roles', fn ($rq) => $rq->where('roles.is_active', true)->where('user_role.centre_id', $centreId));
                if (! $isClinicalAlert) {
                    $q->orWhere('scope_mode', 'global');
                }
            })
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->pluck('id');

        foreach ($recipients->unique() as $recipientId) {
            $notification = SystemNotification::create([
                'user_id' => $recipientId,
                'centre_id' => $centreId,
                'severity' => $severity,
                'category' => $category,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
            PushNotificationService::dispatchForSystemNotification($notification);
        }
    }
}
