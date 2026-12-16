<?php

namespace App\Http\Controllers;

use App\Enums\OrganisationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Send each user to the home page for their organisation type.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->organisation->type) {
            OrganisationType::Supplier => 'applications.index',
            OrganisationType::Operator => 'review.index',
            OrganisationType::Buyer => 'directory.index',
        });
    }
}
