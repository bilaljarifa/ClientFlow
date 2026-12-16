<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_freelancer_can_track_multiple_projects_for_one_client(): void
    {
        $owner = User::factory()->create();
        $this->withToken($owner->createToken('test')->plainTextToken);
        $client = $this->postJson('/api/clients', ['display_name' => 'Omar'])->assertCreated()->json('data.id');
        $url = "/api/clients/{$client}/projects";
        $id = $this->postJson($url, ['name' => 'Logo design', 'due_date' => '2027-01-15'])
            ->assertCreated()->assertJsonPath('data.client_id', $client)
            ->assertJsonPath('data.status', 'planned')->json('data.id');
        $this->postJson($url, ['name' => 'Website redesign'])->assertCreated()->assertJsonPath('data.due_date', null);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $id);
        $this->patchJson("$url/$id", ['status' => 'in_progress'])->assertOk();
        $this->getJson("$url/$id")->assertOk()->assertJsonPath('data.name', 'Logo design')
            ->assertJsonPath('data.status', 'in_progress')->assertJsonPath('data.due_date', '2027-01-15');
        $this->patchJson("$url/$id", ['name' => 'Final logo', 'status' => 'completed', 'due_date' => null])
            ->assertOk();
        $this->assertDatabaseHas('projects', ['id' => $id, 'name' => 'Final logo', 'status' => 'completed', 'due_date' => null]);
    }

    public function test_project_access_requires_both_the_owner_and_the_correct_parent_client(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $private = $other->clients()->create(['display_name' => 'Other client']);
        $first = $owner->clients()->create(['display_name' => 'First client']);
        $second = $owner->clients()->create(['display_name' => 'Second client']);
        $privateProject = $private->projects()->create(['name' => 'Private project']);
        $ownProject = $second->projects()->create(['name' => 'Second project']);
        $this->withToken($owner->createToken('test')->plainTextToken);

        $privateUrl = "/api/clients/{$private->id}/projects";
        $firstUrl = "/api/clients/{$first->id}/projects";
        $this->getJson($privateUrl)->assertNotFound();
        $this->postJson($privateUrl, ['name' => 'New project'])->assertNotFound();
        $this->getJson("$privateUrl/$privateProject->id")->assertNotFound();
        $this->patchJson("$privateUrl/$privateProject->id", ['status' => 'completed'])->assertNotFound();
        $this->getJson($firstUrl)->assertOk()->assertJsonCount(0, 'data');
        foreach ([$privateProject, $ownProject] as $project) {
            $this->getJson("$firstUrl/$project->id")->assertNotFound();
            $this->patchJson("$firstUrl/$project->id", ['name' => 'Changed'])->assertNotFound();
        }
        $this->assertDatabaseCount('projects', 2);
    }

    public function test_invalid_project_data_is_rejected_without_changing_the_project(): void
    {
        $owner = User::factory()->create();
        $client = $owner->clients()->create(['display_name' => 'Omar']);
        $project = $client->projects()->create(['name' => 'Logo design']);
        $url = "/api/clients/{$client->id}/projects";
        $this->withToken($owner->createToken('test')->plainTextToken);
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson("$url/$project->id", [
            'name' => '', 'status' => 'archived', 'due_date' => '2027-02-30',
            'client_id' => $client->id, 'owner_id' => $owner->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'status', 'due_date', 'client_id', 'owner_id']);
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Logo design', 'status' => 'planned']);
    }

    public static function restrictedAccounts(): array
    {
        return [
            'guest' => [null, null, 401],
            'portal user' => ['client', 'active', 403],
            'disabled freelancer' => ['freelancer', 'disabled', 403],
        ];
    }

    #[DataProvider('restrictedAccounts')]
    public function test_project_routes_require_an_active_freelancer(?string $role, ?string $status, int $expected): void
    {
        if ($role !== null) {
            $user = User::factory()->create(['role' => $role, 'account_status' => $status]);
            $this->withToken($user->createToken('test')->plainTextToken);
        }

        $this->getJson('/api/clients/1/projects')->assertStatus($expected);
        $this->postJson('/api/clients/1/projects', ['name' => 'Logo design'])->assertStatus($expected);
        $this->getJson('/api/clients/1/projects/1')->assertStatus($expected);
        $this->patchJson('/api/clients/1/projects/1', ['status' => 'completed'])->assertStatus($expected);
    }
}
