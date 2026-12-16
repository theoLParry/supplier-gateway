<?php

namespace Tests\Feature;

use App\Enums\OrganisationType;
use App\Models\Category;
use App\Models\Organisation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_organisations_users_and_categories_the_brief_requires(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, Organisation::where('type', OrganisationType::Operator)->count());
        $this->assertSame(3, Organisation::where('type', OrganisationType::Supplier)->count());
        $this->assertSame(1, Organisation::where('type', OrganisationType::Buyer)->count());

        Organisation::withCount('users')->get()->each(
            fn (Organisation $organisation) => $this->assertSame(1, $organisation->users_count, $organisation->name),
        );

        $this->assertEqualsCanonicalizing(
            ['Roofing', 'Electrical', 'Groundworks'],
            Category::pluck('name')->all(),
        );
    }
}
