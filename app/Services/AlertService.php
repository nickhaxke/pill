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
            SystemNotification::create([
                'user_id' => $recipientId,
                'centre_id' => $centreId,
                'severity' => $severity,
                'category' => $category,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
        }
    }

    /**
     * Notify Doctors assigned to a centre (plus Top Director) when Reception pushes an intake patient.
     */
    public static function notifyCentreDoctors(
        int $centreId,
        string $title,
        string $message,
        ?string $actionUrl = null,
    ): void {
        $doctors = User::query()
            ->where('is_active', true)
            ->where('role_key', UserRole::Doctor->value)
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $centreId))
            ->pluck('id');

        $directors = User::query()
            ->where('is_active', true)
            ->where('role_key', UserRole::TopDirector->value)
            ->pluck('id');

        foreach ($doctors->merge($directors)->unique() as $recipientId) {
            SystemNotification::create([
                'user_id' => $recipientId,
                'centre_id' => $centreId,
                'severity' => 'warning',
                'category' => 'doctor_push',
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
            ]);
        }
    }
}
