<?php

namespace App\Http\Controllers;

use App\Actions\Applications\SubmitApplication;
use App\Http\Requests\StoreApplicationRequest;
use App\Models\Application;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    /**
     * The supplier's own organisation's applications. Scoped in the query, so there is no ID to tamper with.
     */
    public function index(Request $request): Response
    {
        $applications = Application::query()
            ->where('organisation_id', $request->user()->organisation_id)
            ->with('category:id,name')
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (Application $application): array => [
                'id' => $application->id,
                'category' => $application->category->name,
                'status' => $application->status->value,
                'rejection_reason' => $application->rejection_reason,
                'submitted_at' => $application->created_at?->toDateString(),
                'decided_at' => $application->decided_at?->toDateString(),
            ]);

        return Inertia::render('applications/Index', [
            'applications' => $applications,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('applications/Create', [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'earliestInsuranceExpiry' => now()->addDays(30)->toDateString(),
        ]);
    }

    public function store(StoreApplicationRequest $request, SubmitApplication $submitApplication): RedirectResponse
    {
        $submitApplication->handle($request->user(), $request->applicationData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application submitted.')]);

        return to_route('applications.index');
    }
}
