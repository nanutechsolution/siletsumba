<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Catat aktivitas audit tanpa pernah menggagalkan aksi utama.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        ?Model $subject,
        string $logName,
        string $event,
        string $description,
        array $properties = []
    ): void {
        try {
            $logger = activity($logName)->event($event);

            if ($subject !== null) {
                $logger->performedOn($subject);
            }

            if ($properties !== []) {
                $logger->withProperties($properties);
            }

            $logger->log($description);
        } catch (\Throwable $e) {
            // Audit log tidak boleh menggagalkan aksi utama.
        }
    }
}
