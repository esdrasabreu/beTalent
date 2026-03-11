<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Gateway;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create(['role' => UserRole::ADMIN->value]);
    }

    private function managerUser(): User
    {
        return User::factory()->create(['role' => UserRole::MANAGER->value]);
    }

    private function financeUser(): User
    {
        return User::factory()->create(['role' => UserRole::FINANCE->value]);
    }

    private function regularUser(): User
    {
        return User::factory()->create(['role' => UserRole::USER->value]);
    }

    // ──────────────────── Auth ────────────────────────────────────────────────

    /** @test */
    public function it_returns_token_on_valid_login(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret')]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }

    /** @test */
    public function it_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret')]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable();
    }

    // ──────────────────── Gateways ───────────────────────────────────────────

    /** @test */
    public function admin_can_list_gateways(): void
    {
        $admin = $this->adminUser();
        Gateway::factory()->count(2)->create();

        $this->actingAs($admin)->getJson('/api/gateways')
            ->assertOk()
            ->assertJsonCount(2);
    }

    /** @test */
    public function non_admin_cannot_access_gateways(): void
    {
        $manager = $this->managerUser();

        $this->actingAs($manager)->getJson('/api/gateways')
            ->assertForbidden();
    }

    /** @test */
    public function admin_can_toggle_gateway_status(): void
    {
        $admin = $this->adminUser();
        $gateway = Gateway::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patchJson("/api/gateways/{$gateway->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('gateway.is_active', false);
    }

    /** @test */
    public function admin_can_update_gateway_priority(): void
    {
        $admin = $this->adminUser();
        $gateway = Gateway::factory()->create(['priority' => 1]);

        $this->actingAs($admin)
            ->patchJson("/api/gateways/{$gateway->id}/priority", ['priority' => 3])
            ->assertOk()
            ->assertJsonPath('gateway.priority', 3);
    }

    // ──────────────────── Users ──────────────────────────────────────────────

    /** @test */
    public function admin_can_create_user(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->postJson('/api/users', [
            'name'     => 'New Manager',
            'email'    => 'manager@test.com',
            'password' => 'password123',
            'role'     => UserRole::MANAGER->value,
        ])->assertCreated()
          ->assertJsonPath('role', UserRole::MANAGER->value);
    }

    /** @test */
    public function finance_user_cannot_manage_users(): void
    {
        $finance = $this->financeUser();

        $this->actingAs($finance)->getJson('/api/users')
            ->assertForbidden();
    }

    /** @test */
    public function manager_can_crud_users(): void
    {
        $manager = $this->managerUser();
        $user    = User::factory()->create();

        $this->actingAs($manager)->getJson('/api/users')->assertOk();
        $this->actingAs($manager)->getJson("/api/users/{$user->id}")->assertOk();
        $this->actingAs($manager)->deleteJson("/api/users/{$user->id}")->assertOk();
    }

    // ──────────────────── Products ───────────────────────────────────────────

    /** @test */
    public function finance_can_manage_products(): void
    {
        $finance = $this->financeUser();
        $product = Product::factory()->create();

        $this->actingAs($finance)->getJson('/api/products')->assertOk();

        $this->actingAs($finance)->postJson('/api/products', [
            'name'   => 'Product A',
            'amount' => 2000,
        ])->assertCreated();

        $this->actingAs($finance)->patchJson("/api/products/{$product->id}", ['amount' => 3000])
            ->assertOk()
            ->assertJsonPath('amount', 3000);
    }

    /** @test */
    public function regular_user_cannot_manage_products(): void
    {
        $user = $this->regularUser();

        $this->actingAs($user)->postJson('/api/products', ['name' => 'X', 'amount' => 100])
            ->assertForbidden();
    }

    // ──────────────────── Clients ────────────────────────────────────────────

    /** @test */
    public function authenticated_user_can_list_clients(): void
    {
        $this->actingAs($this->regularUser())
            ->getJson('/api/clients')
            ->assertOk();
    }

    // ──────────────────── Transactions ───────────────────────────────────────

    /** @test */
    public function authenticated_user_can_list_transactions(): void
    {
        $this->actingAs($this->regularUser())
            ->getJson('/api/transactions')
            ->assertOk();
    }

    /** @test */
    public function only_admin_and_finance_can_refund(): void
    {
        $manager = $this->managerUser();

        // Create a transaction manually to avoid gateway calls
        $gateway = Gateway::factory()->create();
        $client  = \App\Models\Client::factory()->create();
        $transaction = \App\Models\Transaction::factory()->create([
            'client_id'  => $client->id,
            'gateway_id' => $gateway->id,
            'status'     => \App\Enums\TransactionStatus::PAID,
        ]);

        $this->actingAs($manager)
            ->postJson("/api/transactions/{$transaction->id}/refund")
            ->assertForbidden();
    }

    /** @test */
    public function unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/transactions')->assertUnauthorized();
        $this->getJson('/api/clients')->assertUnauthorized();
    }
}
