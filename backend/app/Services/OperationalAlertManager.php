<?php

namespace App\Services;

use App\Models\OperationalAlert;
use App\Models\User;

class OperationalAlertManager
{
    public function acknowledge(OperationalAlert $alert, User $user): OperationalAlert
    {
        if ($alert->status === OperationalAlert::STATUS_RESOLVED || $alert->status === OperationalAlert::STATUS_DISMISSED) {
            return $alert;
        }

        $alert->forceFill([
            'status' => OperationalAlert::STATUS_ACKNOWLEDGED,
            'acknowledged_at' => now(),
            'acknowledged_by_user_id' => $user->id,
        ])->save();

        return $alert->refresh();
    }

    public function markInProcess(OperationalAlert $alert, User $user): OperationalAlert
    {
        $payload = [
            'status' => OperationalAlert::STATUS_IN_PROGRESS,
        ];

        if (! $alert->acknowledged_at) {
            $payload['acknowledged_at'] = now();
            $payload['acknowledged_by_user_id'] = $user->id;
        }

        $alert->forceFill($payload)->save();

        return $alert->refresh();
    }

    public function resolve(OperationalAlert $alert, User $user): OperationalAlert
    {
        $payload = [
            'status' => OperationalAlert::STATUS_RESOLVED,
            'resolved_at' => now(),
            'resolved_by_user_id' => $user->id,
        ];

        if (! $alert->acknowledged_at) {
            $payload['acknowledged_at'] = now();
            $payload['acknowledged_by_user_id'] = $user->id;
        }

        $alert->forceFill($payload)->save();

        return $alert->refresh();
    }

    public function dismiss(OperationalAlert $alert, User $user): OperationalAlert
    {
        $payload = [
            'status' => OperationalAlert::STATUS_DISMISSED,
            'resolved_at' => now(),
            'resolved_by_user_id' => $user->id,
        ];

        if (! $alert->acknowledged_at) {
            $payload['acknowledged_at'] = now();
            $payload['acknowledged_by_user_id'] = $user->id;
        }

        $alert->forceFill($payload)->save();

        return $alert->refresh();
    }
}
