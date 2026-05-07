<?php

namespace App\Services;

use App\Models\AgentAssignment;
use RuntimeException;

class GeoFenceService
{
    public function calculateDistance(
        float $originLatitude,
        float $originLongitude,
        float $targetLatitude,
        float $targetLongitude
    ): float {
        $earthRadiusMeters = 6371000;

        $latFrom = deg2rad($originLatitude);
        $lngFrom = deg2rad($originLongitude);
        $latTo = deg2rad($targetLatitude);
        $lngTo = deg2rad($targetLongitude);

        $latDelta = $latTo - $latFrom;
        $lngDelta = $lngTo - $lngFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2)
            + cos($latFrom) * cos($latTo) * pow(sin($lngDelta / 2), 2)
        ));

        return round($earthRadiusMeters * $angle, 2);
    }

    public function isInsideAllowedRadius(float $distanceMeters, int $allowedRadiusMeters): bool
    {
        return $distanceMeters <= $allowedRadiusMeters;
    }

    public function validateAttendanceLocation(
        AgentAssignment $assignment,
        float $currentLatitude,
        float $currentLongitude
    ): array {
        $workPoint = $assignment->workPoint;

        if (! $workPoint) {
            throw new RuntimeException('La asignacion no tiene punto de trabajo asociado.');
        }

        $distanceMeters = $this->calculateDistance(
            (float) $workPoint->latitude,
            (float) $workPoint->longitude,
            $currentLatitude,
            $currentLongitude,
        );

        return [
            'distance_meters' => $distanceMeters,
            'allowed_radius_meters' => (int) $workPoint->allowed_radius_meters,
            'inside_allowed_radius' => $this->isInsideAllowedRadius(
                $distanceMeters,
                (int) $workPoint->allowed_radius_meters,
            ),
        ];
    }
}
