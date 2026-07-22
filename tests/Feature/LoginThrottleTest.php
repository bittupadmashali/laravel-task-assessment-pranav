<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create(['email' => 'asim@example.com', 'password' => 'password123']);

        $payload = ['email' => 'asim@example.com', 'password' => 'wrong-password'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', $payload)->assertUnauthorized();
        }

        $this->postJson('/api/login', $payload)
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_the_limiter_is_scoped_per_email_address(): void
    {
        User::factory()->create(['email' => 'first@example.com', 'password' => 'password123']);
        User::factory()->create(['email' => 'second@example.com', 'password' => 'password123']);

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/login', ['email' => 'first@example.com', 'password' => 'wrong'])
                ->assertUnauthorized();
        }

        // A different account must not be locked out by the first one's failures.
        $this->postJson('/api/login', [
            'email' => 'second@example.com',
            'password' => 'password123',
        ])->assertOk();
    }
}
