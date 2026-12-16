<?php

namespace App\Http\Controllers;

use App\Actions\Applications\SubmitApplication;
use App\Http\Requests\StoreApplicationRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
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
