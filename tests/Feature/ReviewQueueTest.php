<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\Application;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
    }

    public function test_the_queue_shows_only_pending_applications_oldest_first(): void
    {
        $newest = Application::factory()->create(['created_at' => now()->subDay()]);
        $oldest = Application::factory()->create(['created_at' => now()->subDays(5)]);
        $middle = Application::factory()->create(['created_at' => now()->subDays(3)]);
        Application::factory()->approved()->create(['created_at' => now()->subDays(10)]);
        Application::factory()->rejected()->create(['created_at' => now()->subDays(10)]);

        $this->actingAs($this->operator)
            ->get(route('review.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('review/Index')
                ->has('applications', 3)
                ->where('applications.0.id', $oldest->id)
                ->where('applications.1.id', $middle->id)
                ->where('applications.2.id', $newest->id));
    }

    public function test_the_application_page_shows_details_and_the_audit_trail_in_order(): void
    {
        $supplier = User::factory()->supplier()->create(['name' => 'Sam Supplier']);
        $application = Application::factory()->for($supplier->organisation)->rejected('Expired certificate.')->create();

        AuditEvent::factory()->for($application)->for($this->operator)->create([
            'action' => AuditAction::Rejected,
            'reason' => 'Expired certificate.',
            'created_at' => now(),
        ]);
        AuditEvent::factory()->for($application)->for($supplier)->create([
            'action' => AuditAction::Submitted,
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($this->operator)
            ->get(route('review.show', $application))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('review/Show')
                ->where('application.id', $application->id)
                ->where('application.company_reg_number', $application->company_reg_number)
                ->where('application.statement', $application->statement)
                ->where('application.rejection_reason', 'Expired certificate.')
                ->has('auditTrail', 2)
                ->where('auditTrail.0.action', 'submitted')
                ->where('auditTrail.0.user', 'Sam Supplier')
                ->where('auditTrail.1.action', 'rejected')
                ->where('auditTrail.1.user', $this->operator->name)
                ->where('auditTrail.1.reason', 'Expired certificate.'));
    }

    public function test_a_missing_application_returns_404(): void
    {
        $this->actingAs($this->operator)->get('/review/999')->assertNotFound();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonOperatorTypes(): array
    {
        return [
            'supplier' => ['supplier'],
            'buyer' => ['buyer'],
        ];
    }

    #[DataProvider('nonOperatorTypes')]
    public function test_only_operators_can_view_an_application_page(string $type): void
    {
        $user = User::factory()->{$type}()->create();
        $application = Application::factory()->for($user->organisation)->create();

        $this->actingAs($user)->get(route('review.show', $application))->assertForbidden();
    }
}
