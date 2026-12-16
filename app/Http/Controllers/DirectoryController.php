<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DirectoryController extends Controller
{
    /**
     * Without a category: the list of categories to choose from.
     * With one: approved suppliers in that category whose insurance has not expired.
     */
    public function index(Request $request): Response
    {
        $request->validate([
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $category = $request->filled('category')
            ? Category::query()->findOrFail($request->integer('category'), ['id', 'name'])
            : null;

        return Inertia::render('directory/Index', [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'selectedCategory' => $category,
            'suppliers' => $category ? $this->approvedSuppliersIn($category) : [],
        ]);
    }

    /**
     * An approved supplier is hidden once their insurance has expired; expiring today still counts as valid.
     *
     * @return list<array{application_id: int, name: string, company_reg_number: string, insurance_expires_at: string, approved_at: string|null}>
     */
    private function approvedSuppliersIn(Category $category): array
    {
        return array_values(Application::query()
            ->where('status', ApplicationStatus::Approved)
            ->where('category_id', $category->id)
            ->whereDate('insurance_expires_at', '>=', today())
            ->with('organisation:id,name')
            ->get()
            ->sortBy('organisation.name')
            ->map(fn (Application $application): array => [
                'application_id' => $application->id,
                'name' => $application->organisation->name,
                'company_reg_number' => $application->company_reg_number,
                'insurance_expires_at' => $application->insurance_expires_at->toDateString(),
                'approved_at' => $application->decided_at?->toDateString(),
            ])
            ->all());
    }
}
