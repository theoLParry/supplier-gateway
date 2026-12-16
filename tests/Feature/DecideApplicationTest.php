<?php

namespace Tests\Feature;

use App\Actions\Applications\DecideApplication;
use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DecideApplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Application $application;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
        $this->application = Application::factory()->create();
    }

    public function test_an_operator_can_approve_an_application(): void
    {
        $this->actingAs($this->operator)
            ->post(route('review.decide', $this->application), [
                'decision' => 'approved',
                'reason' => 'Should be ignored for approvals.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('review.index'));

        $this->application->refresh();
        $this->assertSame(ApplicationStatus::Approved, $this->application->status);
        $this->assertNull($this->application->rejection_reason);
        $this->assertNotNull($this->application->decided_at);

        $this->assertDatabaseHas('audit_events', [
            'application_id' => $this->application->id,
            'user_id' => $this->operator->id,
            'action' => AuditAction::Approved->value,
            'reason' => null,
        ]);
    }

    public function test_an_operator_can_reject_an_application_with_a_reason(): void
    {
        $this->actingAs($this->operator)
            ->post(route('review.decide', $this->application), [
                'decision' => 'rejected',
                'reason' => 'Insurance certificate is unreadable.',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('review.index'));

        $this->application->refresh();
        $this->assertSame(ApplicationStatus::Rejected, $this->application->status);
        $this->assertSame('Insurance certificate is unreadable.', $this->application->rejection_reason);

        $this->assertDatabaseHas('audit_events', [
            'application_id' => $this->application->id,
            'user_id' => $this->operator->id,
            'action' => AuditAction::Rejected->value,
            'reason' => 'Insurance certificate is unreadable.',
        ]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidDecisions(): array
    {
        return [
            'rejection without a reason' => [['decision' => 'rejected'], 'reason'],
            'rejection with a blank reason' => [['decision' => 'rejected', 'reason' => '   '], 'reason'],
            'reason over 1000 characters' => [['decision' => 'rejected', 'reason' => str_repeat('a', 1001)], 'reason'],
            'decision missing' => [[], 'decision'],
            'decision is pending' => [['decision' => 'pending'], 'decision'],
            'decision is made up' => [['decision' => 'maybe'], 'decision'],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidDecisions')]
    public function test_invalid_decisions_are_refused(array $payload, string $errorField): void
    {
        $this->actingAs($this->operator)
            ->post(route('review.decide', $this->application), $payload)
            ->assertSessionHasErrors($errorField);

        $this->assertSame(ApplicationStatus::Pending, $this->application->refresh()->status);
        $this->assertDatabaseCount('audit_events', 0);
    }

    public function test_an_application_that_is_already_decided_cannot_be_decided_again(): void
    {
        $approved = Application::factory()->approved()->create();

        $this->actingAs($this->operator)
            ->post(route('review.decide', $approved), ['decision' => 'rejected', 'reason' => 'Changed my mind.'])
            ->assertSessionHasErrors('decision');

        $approved->refresh();
        $this->assertSame(ApplicationStatus::Approved, $approved->status);
        $this->assertNull($approved->rejection_reason);
        $this->assertDatabaseCount('audit_events', 0);
    }

    /**
     * Two operators open the same pending application, then both submit. Each request has its
     * own copy of the model, loaded while it was still pending, so only the database can tell
     * them apart. The first decision wins; the second must be refused and leave no trace.
     */
    public function test_only_the_first_of_two_simultaneous_decisions_counts(): void
    {
        $secondOperator = User::factory()->operator()->create();

        $firstOperatorsCopy = Application::findOrFail($this->application->id);
        $secondOperatorsCopy = Application::findOrFail($this->application->id);

        $action = app(DecideApplication::class);
        $action->handle($this->operator, $firstOperatorsCopy, ApplicationStatus::Approved, null);

        $this->assertSame(ApplicationStatus::Pending, $secondOperatorsCopy->status, 'The second copy should still look pending in memory.');

        try {
            $action->handle($secondOperator, $secondOperatorsCopy, ApplicationStatus::Rejected, 'Too late.');
            $this->fail('The second decision should have been refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('decision', $exception->errors());
        }

        $this->application->refresh();
        $this->assertSame(ApplicationStatus::Approved, $this->application->status);
        $this->assertNull($this->application->rejection_reason);
        $this->assertSame(1, $this->application->auditEvents()->count());
        $this->assertSame($this->operator->id, $this->application->auditEvents()->sole()->user_id);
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
    public function test_only_operators_can_decide(string $type): void
    {
        $user = User::factory()->{$type}()->create();

        $this->actingAs($user)
            ->post(route('review.decide', $this->application), ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Pending, $this->application->refresh()->status);
    }
}
