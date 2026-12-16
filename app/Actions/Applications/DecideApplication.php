<?php

namespace App\Actions\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DecideApplication
{
    /**
     * Approve or reject a pending application, recording the decision in the audit trail.
     *
     * An application can only be decided once. The status check happens inside the UPDATE itself
     * (WHERE status = pending), so if two operators decide at the same moment the database lets
     * only one update through; the other affects 0 rows and is refused. The in-memory
     * $application->status is never trusted, because it may be stale.
     *
     * @throws ValidationException
     */
    public function handle(User $operator, Application $application, ApplicationStatus $decision, ?string $reason): void
    {
        if ($decision === ApplicationStatus::Pending) {
            throw new InvalidArgumentException('A decision must be approved or rejected.');
        }

        $reason = $decision === ApplicationStatus::Rejected ? $reason : null;

        DB::transaction(function () use ($operator, $application, $decision, $reason): void {
            $now = now();

            $updated = Application::query()
                ->whereKey($application->id)
                ->where('status', ApplicationStatus::Pending)
                ->update([
                    'status' => $decision,
                    'rejection_reason' => $reason,
                    'decided_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'decision' => 'This application has already been decided.',
                ]);
            }

            $application->auditEvents()->create([
                'user_id' => $operator->id,
                'action' => $decision === ApplicationStatus::Approved ? AuditAction::Approved : AuditAction::Rejected,
                'reason' => $reason,
            ]);
        });
    }
}
