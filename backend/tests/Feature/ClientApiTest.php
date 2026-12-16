<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClientApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_local_account_command_creates_a_freelancer_who_can_sign_in(): void
    {
        $this->artisan('clientflow:freelancer omar@example.test')
            ->expectsQuestion('Name', 'Omar')
            ->expectsQuestion('Password (12 to 72 bytes)', 'example-password')
            ->assertSuccessful();

        $this->postJson('/api/login', ['email' => 'omar@example.test', 'password' => 'example-password'])
            ->assertOk()->assertJsonStructure(['token']);
    }

    public function test_a_freelancer_can_manage_a_client_and_revoke_their_token(): void
    {
        $owner = User::factory()->create();
        $credentials = ['email' => $owner->email, 'password' => 'password'];
        $token = $this->postJson('/api/login', $credentials)->assertOk()->json('token');
        $this->withToken($token);

        $client = $this->postJson('/api/clients', ['display_name' => 'Omar'])
            ->assertCreated()->assertJsonPath('data.owner_id', $owner->id)->json('data.id');
        $url = '/api/clients/'.$client;
        $this->getJson('/api/clients')->assertOk()->assertJsonPath('data.0.id', $client);
        $this->getJson($url)->assertOk()->assertJsonPath('data.display_name', 'Omar');
        $this->patchJson($url, ['contact_email' => 'omar@example.test'])->assertOk()
            ->assertJsonPath('data.contact_email', 'omar@example.test');
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();

        $this->postJson('/api/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson('/api/clients')->assertUnauthorized();
    }

    public function test_clients_are_scoped_to_the_signed_in_freelancer(): void
    {
        $owner = User::factory()->create();
        $client = $owner->clients()->create(['display_name' => 'Private client']);
        $other = User::factory()->create();
        $this->withToken($other->createToken('test')->plainTextToken);

        $url = '/api/clients/'.$client->id;
        $this->getJson('/api/clients')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url)->assertNotFound();
        $this->patchJson($url, ['display_name' => 'Changed'])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->postJson('/api/clients', ['display_name' => 'Test', 'owner_id' => $owner->id])
            ->assertUnprocessable()->assertJsonValidationErrors('owner_id');
    }

    public function test_a_client_with_a_project_is_retained(): void
    {
        $owner = User::factory()->create();
        $client = $owner->clients()->create(['display_name' => 'Omar']);
        DB::table('projects')->insert(['client_id' => $client->id, 'name' => 'Logo design']);
        $this->withToken($owner->createToken('test')->plainTextToken)
            ->deleteJson('/api/clients/'.$client->id)->assertConflict();
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_guest_portal_and_disabled_accounts_cannot_manage_clients(): void
    {
        $this->get('/api/clients')->assertUnauthorized();
        $portal = User::factory()->create(['role' => 'client']);
        $this->withToken($portal->createToken('test')->plainTextToken)
            ->getJson('/api/clients')->assertForbidden();

        $disabled = User::factory()->create();
        $token = $disabled->createToken('test')->plainTextToken;
        $disabled->account_status = 'disabled';
        $disabled->save();
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/clients')->assertForbidden();
        $this->postJson('/api/login', ['email' => $disabled->email, 'password' => 'password'])
            ->assertUnauthorized();
    }
}
