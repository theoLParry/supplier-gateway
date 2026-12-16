<?php

namespace App\Actions\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Models\Application;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitApplication
{
    /**
     * Submit an application for the user's organisation, recording it in the audit trail.
     *
     * An organisation may hold at most one pending or approved application per category.
     * The organisation row is locked so two submissions at the same moment run one after the other.
     *
     * @param  array{category_id: int, company_reg_number: string, insurance_expires_at: string, statement: string}  $data
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $data): Application
    {
        return DB::transaction(function () use ($user, $data): Application {
            $organisation = Organisation::query()->lockForUpdate()->findOrFail($user->organisation_id);

            $alreadyActive = $organisation->applications()
                ->where('category_id', $data['category_id'])
                ->whereIn('status', [ApplicationStatus::Pending, ApplicationStatus::Approved])
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages([
                    'category_id' => 'Your organisation already has a pending or approved application for this category.',
                ]);
            }

            $application = $organisation->applications()->create($data);

            $application->auditEvents()->create([
                'user_id' => $user->id,
                'action' => AuditAction::Submitted,
            ]);

            return $application;
        });
    }
}
