<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SupplierDirectoryTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;

    private Category $roofing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->buyer()->create();
        $this->roofing = Category::factory()->create(['name' => 'Roofing']);
    }

    private function supplierNamed(string $name): Organisation
    {
        return Organisation::factory()->supplier()->create(['name' => $name]);
    }

    public function test_without_a_category_it_lists_the_categories_and_no_suppliers(): void
    {
        Category::factory()->create(['name' => 'Electrical']);
        Application::factory()->for($this->roofing)->approved()->create();

        $this->actingAs($this->buyer)
            ->get(route('directory.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('directory/Index')
                ->has('categories', 2)
                ->where('selectedCategory', null)
                ->has('suppliers', 0));
    }

    public function test_it_lists_only_approved_suppliers_with_valid_insurance_in_the_chosen_category(): void
    {
        $electrical = Category::factory()->create(['name' => 'Electrical']);

        Application::factory()->for($this->supplierNamed('Valid Roofing'))->for($this->roofing)->approved()->create();
        Application::factory()->for($this->supplierNamed('Pending Roofing'))->for($this->roofing)->create();
        Application::factory()->for($this->supplierNamed('Rejected Roofing'))->for($this->roofing)->rejected()->create();
        Application::factory()->for($this->supplierNamed('Expired Roofing'))->for($this->roofing)->approved()->insuranceExpired()->create();
        Application::factory()->for($this->supplierNamed('Approved Electrician'))->for($electrical)->approved()->create();

        $this->actingAs($this->buyer)
            ->get(route('directory.index', ['category' => $this->roofing->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('selectedCategory.name', 'Roofing')
                ->has('suppliers', 1)
                ->where('suppliers.0.name', 'Valid Roofing'));
    }

    public function test_insurance_expiring_today_is_still_valid(): void
    {
        Application::factory()
            ->for($this->supplierNamed('Expires Today'))
            ->for($this->roofing)
            ->approved()
            ->create(['insurance_expires_at' => today()->toDateString()]);

        $this->actingAs($this->buyer)
            ->get(route('directory.index', ['category' => $this->roofing->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('suppliers', 1)
                ->where('suppliers.0.name', 'Expires Today'));
    }

    public function test_suppliers_are_listed_alphabetically(): void
    {
        Application::factory()->for($this->supplierNamed('Zenith Roofing'))->for($this->roofing)->approved()->create();
        Application::factory()->for($this->supplierNamed('Acme Roofing'))->for($this->roofing)->approved()->create();

        $this->actingAs($this->buyer)
            ->get(route('directory.index', ['category' => $this->roofing->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('suppliers.0.name', 'Acme Roofing')
                ->where('suppliers.1.name', 'Zenith Roofing'));
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $this->actingAs($this->buyer)
            ->get(route('directory.index', ['category' => 999]))
            ->assertSessionHasErrors('category');

        $this->actingAs($this->buyer)
            ->get(route('directory.index', ['category' => 'roofing']))
            ->assertSessionHasErrors('category');
    }
}
