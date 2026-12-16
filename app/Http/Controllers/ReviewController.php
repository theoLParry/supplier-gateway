<?php

namespace App\Http\Controllers;

use App\Actions\Applications\DecideApplication;
use App\Enums\ApplicationStatus;
use App\Http\Requests\DecideApplicationRequest;
use App\Models\Application;
use App\Models\AuditEvent;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /**
     * Pending applications from every organisation, oldest first (uses the status/created_at index).
     */
    public function index(): Response
    {
        $applications = Application::query()
            ->where('status', ApplicationStatus::Pending)
            ->with(['organisation:id,name', 'category:id,name'])
            ->oldest()
            ->oldest('id')
            ->get()
            ->map(fn (Application $application): array => [
                'id' => $application->id,
                'organisation' => $application->organisation->name,
                'category' => $application->category->name,
                'submitted_at' => $application->created_at?->toIso8601String(),
            ]);

        return Inertia::render('review/Index', [
            'applications' => $applications,
        ]);
    }

    /**
     * Operators can review any organisation's application, so there is no ownership check.
     */
    public function show(Application $application): Response
    {
        $application->load([
            'organisation:id,name',
            'category:id,name',
            'auditEvents' => fn ($query) => $query->oldest()->oldest('id')->with('user:id,name'),
        ]);

        return Inertia::render('review/Show', [
            'application' => [
                'id' => $application->id,
                'organisation' => $application->organisation->name,
                'category' => $application->category->name,
                'company_reg_number' => $application->company_reg_number,
                'insurance_expires_at' => $application->insurance_expires_at->toDateString(),
                'statement' => $application->statement,
                'status' => $application->status->value,
                'rejection_reason' => $application->rejection_reason,
                'submitted_at' => $application->created_at?->toIso8601String(),
                'decided_at' => $application->decided_at?->toIso8601String(),
            ],
            'auditTrail' => $application->auditEvents->map(fn (AuditEvent $event): array => [
                'id' => $event->id,
                'action' => $event->action->value,
                'user' => $event->user->name,
                'reason' => $event->reason,
                'at' => $event->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function decide(DecideApplicationRequest $request, Application $application, DecideApplication $decideApplication): RedirectResponse
    {
        $decision = $request->decision();

        $decideApplication->handle($request->user(), $application, $decision, $request->reason());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $decision === ApplicationStatus::Approved ? __('Application approved.') : __('Application rejected.'),
        ]);

        return to_route('review.index');
    }
}
