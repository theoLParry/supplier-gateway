<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_redirects_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function homePageForEachType(): array
    {
        return [
            'supplier goes to their applications' => ['supplier', 'applications.index'],
            'operator goes to the review queue' => ['operator', 'review.index'],
            'buyer goes to the directory' => ['buyer', 'directory.index'],
        ];
    }

    #[DataProvider('homePageForEachType')]
    public function test_dashboard_redirects_each_user_type_to_their_home_page(string $type, string $routeName): void
    {
        $user = User::factory()->{$type}()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route($routeName));
        $this->actingAs($user)->get(route($routeName))->assertOk();
    }
}
