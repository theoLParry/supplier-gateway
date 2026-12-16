<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouteGroupAuthorisationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every user type paired with a route group that belongs to a different type.
     *
     * @return array<string, array{string, string}>
     */
    public static function forbiddenRoutes(): array
    {
        return [
            'supplier cannot see the review queue' => ['supplier', 'review.index'],
            'supplier cannot see the directory' => ['supplier', 'directory.index'],
            'operator cannot see supplier applications' => ['operator', 'applications.index'],
            'operator cannot open the apply form' => ['operator', 'applications.create'],
            'operator cannot see the directory' => ['operator', 'directory.index'],
            'buyer cannot see supplier applications' => ['buyer', 'applications.index'],
            'buyer cannot open the apply form' => ['buyer', 'applications.create'],
            'buyer cannot see the review queue' => ['buyer', 'review.index'],
        ];
    }

    #[DataProvider('forbiddenRoutes')]
    public function test_users_cannot_reach_another_types_routes(string $type, string $routeName): void
    {
        $user = User::factory()->{$type}()->create();

        $this->actingAs($user)->get(route($routeName))->assertForbidden();
    }
}
