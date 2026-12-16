<?php

namespace Tests\Feature;

use App\Actions\Applications\SubmitApplication;
use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Models\Application;
use App\Models\Category;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubmitApplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $supplier;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->supplier = User::factory()->supplier()->create();
        $this->category = Category::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'category_id' => $this->category->id,
            'company_reg_number' => 'AB123456',
            'insurance_expires_at' => now()->addYear()->toDateString(),
            'statement' => 'We have 20 years of roofing experience.',
            ...$overrides,
        ];
    }

    public function test_the_form_lists_the_categories(): void
    {
        $this->actingAs($this->supplier)
            ->get(route('applications.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('applications/Create')
                ->where('categories.0.name', $this->category->name));
    }

    public function test_a_supplier_can_submit_an_application(): void
    {
        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload(['company_reg_number' => ' ab123456 ']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('applications.index'));

        $application = Application::sole();
        $this->assertSame($this->supplier->organisation_id, $application->organisation_id);
        $this->assertSame($this->category->id, $application->category_id);
        $this->assertSame(ApplicationStatus::Pending, $application->status);
        $this->assertSame('AB123456', $application->company_reg_number);

        $this->assertDatabaseHas('audit_events', [
            'application_id' => $application->id,
            'user_id' => $this->supplier->id,
            'action' => AuditAction::Submitted->value,
        ]);
    }

    public function test_the_organisation_and_status_cannot_be_set_from_the_request(): void
    {
        $otherOrganisation = Organisation::factory()->supplier()->create();

        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload([
                'organisation_id' => $otherOrganisation->id,
                'status' => ApplicationStatus::Approved->value,
            ]));

        $application = Application::sole();
        $this->assertSame($this->supplier->organisation_id, $application->organisation_id);
        $this->assertSame(ApplicationStatus::Pending, $application->status);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonSupplierTypes(): array
    {
        return [
            'operator' => ['operator'],
            'buyer' => ['buyer'],
        ];
    }

    #[DataProvider('nonSupplierTypes')]
    public function test_only_suppliers_can_submit(string $type): void
    {
        $this->actingAs(User::factory()->{$type}()->create())
            ->post(route('applications.store'), $this->validPayload())
            ->assertForbidden();

        $this->assertSame(0, Application::count());
    }

    public function test_insurance_expiring_in_exactly_30_days_is_accepted(): void
    {
        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload([
                'insurance_expires_at' => now()->addDays(30)->toDateString(),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Application::count());
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidFields(): array
    {
        return [
            'category missing' => ['category_id', null],
            'category does not exist' => ['category_id', 999],
            'reg number missing' => ['company_reg_number', null],
            'reg number too short' => ['company_reg_number', 'AB12345'],
            'reg number too long' => ['company_reg_number', 'AB1234567'],
            'reg number has a symbol' => ['company_reg_number', 'AB12-456'],
            'insurance missing' => ['insurance_expires_at', null],
            'insurance not a date' => ['insurance_expires_at', 'next year'],
            'insurance expires in 29 days' => ['insurance_expires_at', '+29 days'],
            'insurance already expired' => ['insurance_expires_at', '-1 day'],
            'statement missing' => ['statement', null],
            'statement over 1000 characters' => ['statement', str_repeat('a', 1001)],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_input_is_rejected(string $field, mixed $value): void
    {
        if ($field === 'insurance_expires_at' && is_string($value) && preg_match('/^[+-]\d+ days?$/', $value)) {
            $value = now()->modify($value)->toDateString();
        }

        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload([$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Application::count());
    }

    public function test_a_statement_of_exactly_1000_characters_is_accepted(): void
    {
        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload(['statement' => str_repeat('a', 1000)]))
            ->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function activeStatuses(): array
    {
        return [
            'pending' => ['pending'],
            'approved' => ['approved'],
        ];
    }

    #[DataProvider('activeStatuses')]
    public function test_an_organisation_cannot_apply_twice_while_an_application_is_active(string $state): void
    {
        $existing = Application::factory()->for($this->supplier->organisation)->for($this->category);
        $state === 'approved' ? $existing->approved()->create() : $existing->create();

        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload())
            ->assertSessionHasErrors('category_id');

        $this->assertSame(1, Application::count());
    }

    public function test_an_organisation_can_reapply_after_a_rejection(): void
    {
        Application::factory()->for($this->supplier->organisation)->for($this->category)->rejected()->create();

        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Application::count());
    }

    public function test_another_organisations_application_does_not_block_this_one(): void
    {
        Application::factory()->for($this->category)->create();

        $this->actingAs($this->supplier)
            ->post(route('applications.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Application::count());
    }

    public function test_the_action_refuses_a_duplicate_even_without_the_form_request(): void
    {
        Application::factory()->for($this->supplier->organisation)->for($this->category)->create();

        $this->expectException(ValidationException::class);

        try {
            app(SubmitApplication::class)->handle($this->supplier, $this->validPayload());
        } finally {
            $this->assertSame(1, Application::count());
            $this->assertDatabaseCount('audit_events', 0);
        }
    }
}
