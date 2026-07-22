<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_with_the_documented_payload(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Asim',
            'email' => 'asim@example.com',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'data' => ['user' => ['id', 'name', 'email'], 'token'], 'errors'])
            ->assertJsonPath('data.user.email', 'asim@example.com');

        $this->assertDatabaseHas('users', ['email' => 'asim@example.com']);
    }

    public function test_registration_rejects_a_duplicate_email_with_422(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Asim',
            'email' => 'taken@example.com',
            'password' => 'password123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email')
            ->assertJsonPath('data', null);
    }

    public function test_registration_rejects_a_short_password_with_422(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Asim',
            'email' => 'asim@example.com',
            'password' => 'short',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_a_user_can_login_and_receive_a_token(): void
    {
        User::factory()->create([
            'email' => 'asim@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'asim@example.com',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create(['email' => 'asim@example.com', 'password' => 'password123']);

        $this->postJson('/api/login', [
            'email' => 'asim@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_a_user_can_logout_and_the_token_is_revoked(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_routes_reject_guests_with_401_not_500(): void
    {
        // Regression test: a missing `login` route previously caused a
        // RouteNotFoundException (HTTP 500) for clients not sending Accept: application/json.
        $this->get('/api/tasks')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_password_is_never_exposed_in_responses(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/register', [
            'name' => 'Asim',
            'email' => 'new@example.com',
            'password' => 'password123',
        ]);

        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }
}
