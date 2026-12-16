<?php

namespace Database\Seeders;

use App\Enums\AuditAction;
use App\Enums\OrganisationType;
use App\Models\Application;
use App\Models\Category;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Every seeded user has the password "password".
     */
    public function run(): void
    {
        $categories = collect(['Roofing', 'Electrical', 'Groundworks'])
            ->mapWithKeys(fn (string $name) => [$name => Category::factory()->create(['name' => $name])]);

        $operator = $this->organisationWithUser('Framework Operator', OrganisationType::Operator, 'operator@example.com');
        $acme = $this->organisationWithUser('Acme Roofing Ltd', OrganisationType::Supplier, 'acme@example.com');
        $bright = $this->organisationWithUser('Bright Sparks Electrical Ltd', OrganisationType::Supplier, 'bright@example.com');
        $solid = $this->organisationWithUser('Solid Ground Ltd', OrganisationType::Supplier, 'solid@example.com');
        $this->organisationWithUser('Preston City Council', OrganisationType::Buyer, 'buyer@example.com');

        $this->sampleApplication($acme, $categories['Roofing'], submittedDaysAgo: 3);
        $this->sampleApplication($solid, $categories['Roofing'], submittedDaysAgo: 1);
        $this->sampleApplication($bright, $categories['Electrical'], submittedDaysAgo: 10, decision: AuditAction::Approved, decidedBy: $operator);
        $this->sampleApplication($solid, $categories['Groundworks'], submittedDaysAgo: 400, decision: AuditAction::Approved, decidedBy: $operator, insuranceExpired: true);
        $this->sampleApplication($acme, $categories['Electrical'], submittedDaysAgo: 7, decision: AuditAction::Rejected, decidedBy: $operator);
    }

    private function organisationWithUser(string $name, OrganisationType $type, string $email): User
    {
        $organisation = Organisation::factory()->create(['name' => $name, 'type' => $type]);

        return User::factory()->for($organisation)->create([
            'name' => "{$name} User",
            'email' => $email,
        ]);
    }

    /**
     * Create an application with an audit trail that matches its status.
     */
    private function sampleApplication(
        User $supplier,
        Category $category,
        int $submittedDaysAgo,
        ?AuditAction $decision = null,
        ?User $decidedBy = null,
        bool $insuranceExpired = false,
    ): void {
        $submittedAt = now()->subDays($submittedDaysAgo);

        $factory = Application::factory()
            ->for($supplier->organisation)
            ->for($category);

        $factory = match ($decision) {
            AuditAction::Approved => $factory->approved(),
            AuditAction::Rejected => $factory->rejected(),
            default => $factory,
        };

        if ($insuranceExpired) {
            $factory = $factory->insuranceExpired();
        }

        $application = $factory->create([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
            'decided_at' => $decision ? $submittedAt->addDay() : null,
        ]);

        $application->auditEvents()->forceCreate([
            'user_id' => $supplier->id,
            'action' => AuditAction::Submitted,
            'created_at' => $submittedAt,
        ]);

        if ($decision && $decidedBy) {
            $application->auditEvents()->forceCreate([
                'user_id' => $decidedBy->id,
                'action' => $decision,
                'reason' => $application->rejection_reason,
                'created_at' => $submittedAt->addDay(),
            ]);
        }
    }
}
