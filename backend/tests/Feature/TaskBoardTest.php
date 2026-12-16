<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TaskBoardTest extends TestCase
{
    use RefreshDatabase;

    private function createBoard(User $owner): string
    {
        $client = $owner->clients()->create(['display_name' => 'Omar']);
        $project = $client->projects()->create(['name' => 'Logo design']);

        return "/api/clients/{$client->id}/projects/{$project->id}/tasks";
    }

    public function test_moves_preserve_the_saved_order_in_both_columns(): void
    {
        $owner = User::factory()->create();
        $url = $this->createBoard($owner);
        $this->withToken($owner->createToken('test')->plainTextToken);
        $this->getJson($url)->assertExactJson(['data' => ['todo' => [], 'in_progress' => [], 'done' => []]]);

        $sketch = $this->postJson($url, ['title' => 'Sketch concepts'])->assertCreated()
            ->assertJsonPath('data.position', 0)->assertJsonPath('data.status', 'todo')->json('data.id');
        $proofs = $this->postJson($url, ['title' => 'Send proofs', 'due_date' => '2027-01-20'])->assertCreated()
            ->assertJsonPath('data.position', 1)->json('data.id');
        $review = $this->postJson($url, ['title' => 'Review feedback'])->assertCreated()->json('data.id');
        $brief = $this->postJson($url, ['title' => 'Read brief', 'status' => 'done'])->assertCreated()->json('data.id');

        $this->patchJson("$url/$review/move", ['status' => 'todo', 'position' => 0])->assertOk();
        $this->assertColumn($url, 'todo', [$review, $sketch, $proofs]);
        $this->patchJson("$url/$review/move", ['status' => 'todo', 'position' => 2])->assertOk();
        $this->assertColumn($url, 'todo', [$sketch, $proofs, $review]);

        $move = ['status' => 'done', 'position' => 0];
        $this->patchJson("$url/$proofs/move", $move)->assertOk()->assertJsonPath('data.due_date', '2027-01-20');
        $this->patchJson("$url/$proofs/move", $move)->assertOk();
        $this->assertColumn($url, 'todo', [$sketch, $review]);
        $this->assertColumn($url, 'done', [$proofs, $brief]);
        $this->patchJson("$url/$sketch/move", ['status' => 'in_progress', 'position' => 0])->assertOk();
        $this->assertColumn($url, 'in_progress', [$sketch]);
        $this->patchJson("$url/$sketch/move", ['status' => 'done', 'position' => 2])->assertOk();
        $this->assertColumn($url, 'done', [$proofs, $brief, $sketch]);
    }

    private function assertColumn(string $url, string $status, array $ids): void
    {
        $tasks = $this->getJson($url)->assertOk()->json("data.$status");
        $this->assertSame($ids, array_column($tasks, 'id'));
        $this->assertSame(array_keys($ids), array_column($tasks, 'position'));
    }

    public function test_invalid_moves_leave_the_board_unchanged(): void
    {
        $owner = User::factory()->create();
        $this->withToken($owner->createToken('test')->plainTextToken);
        $url = $this->createBoard($owner);
        $this->postJson($url, ['title' => '', 'position' => 10, 'due_date' => '2027-02-30', 'status' => 'other'])
            ->assertUnprocessable()->assertJsonValidationErrors(['title', 'position', 'due_date', 'status']);
        $id = $this->postJson($url, ['title' => 'Sketch concepts'])->assertCreated()->json('data.id');
        $this->patchJson("$url/$id/move", ['status' => 'done', 'position' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('position');
        $this->patchJson("$url/$id/move", ['status' => 'archived', 'position' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['position', 'status']);
        $this->assertColumn($url, 'todo', [$id]);
        $this->assertColumn($url, 'done', []);
    }

    public function test_tasks_are_scoped_to_the_freelancer_client_and_project(): void
    {
        $owner = User::factory()->create();
        $this->withToken($owner->createToken('test')->plainTextToken);
        $url = $this->createBoard($owner);
        $otherClient = $owner->clients()->create(['display_name' => 'Another client']);
        $foreignBoard = $this->createBoard(User::factory()->create());
        $id = $this->postJson($url, ['title' => 'Private task'])->assertCreated()->json('data.id');

        $client = $owner->clients()->orderBy('id')->firstOrFail();
        $sibling = $client->projects()->create(['name' => 'Website']);
        $siblingUrl = "/api/clients/{$client->id}/projects/{$sibling->id}/tasks";
        $wrongParent = "/api/clients/{$otherClient->id}/projects/{$sibling->id}/tasks";
        foreach ([$wrongParent, $foreignBoard] as $hidden) {
            $this->getJson($hidden)->assertNotFound();
            $this->postJson($hidden, ['title' => 'Another task'])->assertNotFound();
            $this->patchJson("$hidden/$id/move", ['status' => 'done', 'position' => 0])->assertNotFound();
        }
        $this->assertColumn($siblingUrl, 'todo', []);
        $this->patchJson("$siblingUrl/$id/move", ['status' => 'done', 'position' => 0])->assertNotFound();
        $this->assertColumn($url, 'todo', [$id]);
    }

    public static function restrictedAccounts(): array
    {
        return [
            'guest' => [null, null, 401],
            'client portal' => ['client', 'active', 403],
            'disabled freelancer' => ['freelancer', 'disabled', 403],
        ];
    }

    #[DataProvider('restrictedAccounts')]
    public function test_board_routes_require_an_active_freelancer(?string $role, ?string $status, int $expected): void
    {
        if ($role !== null) {
            $user = User::factory()->create(['role' => $role, 'account_status' => $status]);
            $this->withToken($user->createToken('test')->plainTextToken);
        }
        $url = '/api/clients/1/projects/1/tasks';
        $this->getJson($url)->assertStatus($expected);
        $this->postJson($url, ['title' => 'Private task'])->assertStatus($expected);
        $this->patchJson("$url/1/move", ['status' => 'done', 'position' => 0])->assertStatus($expected);
    }
}
