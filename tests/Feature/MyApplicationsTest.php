<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MyApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_supplier_only_sees_their_own_organisations_applications(): void
    {
        $supplier = User::factory()->supplier()->create();
        $colleague = User::factory()->for($supplier->organisation)->create();

        $own = Application::factory()->for($supplier->organisation)->create();
        $colleaguesOwn = Application::factory()->for($colleague->organisation)->create();
        Application::factory()->create();

        $this->actingAs($supplier)
            ->get(route('applications.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('applications/Index')
                ->has('applications', 2)
                ->where('applications', fn ($applications) => collect($applications)->pluck('id')->sort()->values()->all()
                    === collect([$own->id, $colleaguesOwn->id])->sort()->values()->all()));
    }

    public function test_it_shows_the_status_and_rejection_reason(): void
    {
        $supplier = User::factory()->supplier()->create();
        $category = Category::factory()->create(['name' => 'Roofing']);

        Application::factory()
            ->for($supplier->organisation)
            ->for($category)
            ->rejected('Insurance certificate was unreadable.')
            ->create();

        $this->actingAs($supplier)
            ->get(route('applications.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('applications.0.category', 'Roofing')
                ->where('applications.0.status', 'rejected')
                ->where('applications.0.rejection_reason', 'Insurance certificate was unreadable.'));
    }

    public function test_newest_applications_are_listed_first(): void
    {
        $supplier = User::factory()->supplier()->create();

        $older = Application::factory()->for($supplier->organisation)->create(['created_at' => now()->subDays(5)]);
        $newer = Application::factory()->for($supplier->organisation)->create(['created_at' => now()->subDay()]);

        $this->actingAs($supplier)
            ->get(route('applications.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('applications.0.id', $newer->id)
                ->where('applications.1.id', $older->id));
    }
}
