<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Client $client;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->client = $this->owner->clients()->create(['display_name' => 'Omar']);
        $project = $this->client->projects()->create(['name' => 'Logo design']);
        $this->url = "/api/clients/{$this->client->id}/projects/{$project->id}/invoices";
    }

    public function test_empty_drafts_and_itemized_drafts_can_be_saved_and_reloaded(): void
    {
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $empty = $this->postJson($this->url)->assertCreated()->assertJsonPath('data.total', '0.00')
            ->assertJsonPath('data.items', [])->json('data.invoice_number');
        $lines = [
            ['description' => 'Design', 'quantity' => 2, 'unit_price' => '500.00'],
            ['description' => 'Review', 'quantity' => 3, 'unit_price' => 75],
        ];
        $result = $this->postJson($this->url, ['due_date' => '2027-01-31', 'items' => $lines])->assertCreated()
            ->assertJsonPath('data.issue_state', 'draft')->assertJsonPath('data.currency', config('billing.currency'))
            ->assertJsonPath('data.items.0.line_total', '1000.00')->assertJsonPath('data.items.1.unit_price', '75.00')
            ->assertJsonPath('data.total', '1225.00');
        $this->assertNotSame($empty, $result->json('data.invoice_number'));
        $url = $this->url.'/'.$result->json('data.id');
        $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.total', '1225.00');
        $this->patchJson($url, ['due_date' => null])->assertOk()->assertJsonPath('data.total', '1225.00');
        $this->getJson($url)->assertOk()->assertJsonPath('data.due_date', null)->assertJsonCount(2, 'data.items');
        $this->patchJson($url, ['items' => [$lines[1]]])->assertOk()->assertJsonPath('data.total', '225.00');
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.description', 'Review');
        $this->patchJson($url, ['items' => []])->assertOk()->assertJsonPath('data.total', '0.00');
        $this->assertDatabaseEmpty('invoice_items');
    }

    public function test_totals_remain_exact_for_the_full_supported_quantity_and_price_range(): void
    {
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $this->postJson($this->url, ['items' => [
            ['description' => 'Test line', 'quantity' => 4294967295, 'unit_price' => '9999999999.00'],
            ['description' => 'Extra', 'quantity' => 1, 'unit_price' => '1.00'],
        ]])->assertCreated()->assertJsonPath('data.items.0.line_total', '42949672945705032705.00')
            ->assertJsonPath('data.total', '42949672945705032706.00');
    }

    public function test_invalid_replacements_and_edits_to_issued_invoices_preserve_saved_data(): void
    {
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $line = ['description' => 'Design', 'quantity' => 2, 'unit_price' => '500.00'];
        $id = $this->postJson($this->url, ['items' => [$line]])->assertCreated()->json('data.id');
        $url = $this->url.'/'.$id;
        $this->patchJson($url, [
            'items' => [$line, ['description' => '', 'quantity' => -1, 'unit_price' => '1.50']],
            'due_date' => '2027-02-30', 'issue_state' => 'issued', 'currency' => 'USD', 'total' => '0.00',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'items.1.description', 'items.1.quantity', 'items.1.unit_price', 'due_date', 'issue_state', 'currency', 'total',
        ]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.total', '1000.00')->assertJsonCount(1, 'data.items');
        DB::table('invoices')->where('id', $id)->update([
            'issue_state' => 'issued', 'issued_at' => now(), 'billed_name' => 'Omar', 'billed_address' => 'Rabat',
        ]);
        $this->patchJson($url, ['items' => []])->assertConflict();
        $this->getJson($url)->assertOk()->assertJsonPath('data.total', '1000.00');
    }

    public function test_a_draft_is_only_accessible_through_its_owner_client_and_project(): void
    {
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $id = $this->postJson($this->url)->assertCreated()->json('data.id');
        $sibling = $this->client->projects()->create(['name' => 'Website']);
        $siblingUrl = "/api/clients/{$this->client->id}/projects/{$sibling->id}/invoices";
        $this->getJson($siblingUrl)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$siblingUrl/$id")->assertNotFound();
        $this->patchJson("$siblingUrl/$id", ['items' => []])->assertNotFound();
        $otherClient = $this->owner->clients()->create(['display_name' => 'Another client']);
        $this->getJson("/api/clients/{$otherClient->id}/projects/{$sibling->id}/invoices")->assertNotFound();

        $this->app['auth']->forgetGuards();
        $other = User::factory()->create();
        $this->withToken($other->createToken('test')->plainTextToken);
        $this->getJson($this->url)->assertNotFound();
        $this->postJson($this->url)->assertNotFound();
        $this->getJson($this->url.'/'.$id)->assertNotFound();
        $this->patchJson($this->url.'/'.$id, ['items' => []])->assertNotFound();
        $this->postJson($this->url.'/'.$id.'/issue')->assertNotFound();
        $this->get($this->url.'/'.$id.'/pdf')->assertNotFound();
    }

    public function test_issuance_freezes_the_invoice_and_notifies_only_the_linked_portal_account_once(): void
    {
        $recipient = User::factory()->create(['role' => 'client']);
        $this->client->billing_address = "42 Avenue des Arts\nRabat";
        $this->client->portal_user_id = $recipient->id;
        $this->client->save();
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $id = $this->postJson($this->url, [
            'due_date' => '2027-02-20',
            'items' => [['description' => 'Logo design', 'quantity' => 2, 'unit_price' => '500.00']],
        ])->assertCreated()->json('data.id');
        $url = $this->url.'/'.$id;
        $this->get($url.'/pdf')->assertConflict();
        $issued = $this->postJson($url.'/issue')->assertOk()->assertJsonPath('data.issue_state', 'issued')
            ->assertJsonPath('data.billed_name', 'Omar')->assertJsonPath('data.billed_address', "42 Avenue des Arts\nRabat")
            ->assertJsonPath('data.total', '1000.00')->json('data');
        $this->assertNotEmpty($issued['issued_at']);
        $this->client->update(['display_name' => 'New name', 'billing_address' => 'New address']);
        $this->travel(1)->day();
        $this->postJson($url.'/issue')->assertOk()->assertJsonPath('data', $issued);
        $this->patchJson($url, ['items' => []])->assertConflict();
        $pdf = $this->get($url.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload($issued['invoice_number'].'.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(0, 'data');
        $this->app['auth']->forgetGuards();
        $this->withToken($recipient->createToken('test')->plainTextToken)
            ->getJson('/api/notifications')->assertOk()->assertJsonPath('data.0.payload.invoice_id', $id)
            ->assertJsonPath('data.0.type', 'invoice_issued');

        $this->artisan('queue:work database --once')->assertSuccessful();
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame($recipient->email, $message->getTo()[0]->getAddress());
        $this->assertStringContainsString($issued['invoice_number'], $message->getSubject());
        $this->assertStringContainsString('1000.00 MAD', $message->getTextBody());
    }

    public function test_issuance_requires_lines_and_billing_details_but_a_portal_login_is_optional(): void
    {
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $id = $this->postJson($this->url)->assertCreated()->json('data.id');
        $url = $this->url.'/'.$id;
        $this->postJson($url.'/issue')->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->patchJson($url, ['items' => [['description' => 'Design', 'quantity' => 1, 'unit_price' => 100]]])->assertOk();
        $this->postJson($url.'/issue')->assertUnprocessable()->assertJsonValidationErrors('client');
        $this->getJson($url)->assertOk()->assertJsonPath('data.issue_state', 'draft')->assertJsonPath('data.issued_at', null);
        $this->client->update(['billing_address' => 'Rabat']);
        $this->postJson($url.'/issue')->assertOk()->assertJsonPath('data.issue_state', 'issued');
        $this->assertDatabaseEmpty('notifications');
        $this->assertDatabaseEmpty('jobs');
    }

    public function test_queue_failure_rolls_back_issuance_so_it_can_be_retried(): void
    {
        $recipient = User::factory()->create(['role' => 'client']);
        $this->client->billing_address = 'Rabat';
        $this->client->portal_user_id = $recipient->id;
        $this->client->save();
        $this->withToken($this->owner->createToken('test')->plainTextToken);
        $id = $this->postJson($this->url, ['items' => [
            ['description' => 'Logo', 'quantity' => 1, 'unit_price' => 200],
        ]])->assertCreated()->json('data.id');
        config(['queue.connections.database.table' => 'unavailable_queue']);
        $this->postJson($this->url.'/'.$id.'/issue')->assertInternalServerError();
        $this->assertDatabaseHas('invoices', ['id' => $id, 'issue_state' => 'draft', 'issued_at' => null]);
        $this->assertDatabaseEmpty('notifications');
        $this->assertDatabaseEmpty('jobs');
    }

    public static function restrictedAccounts(): array
    {
        return [
            'guest' => [null, 'active', 401],
            'linked portal user' => ['client', 'active', 403],
            'disabled freelancer' => ['freelancer', 'disabled', 403],
        ];
    }

    #[DataProvider('restrictedAccounts')]
    public function test_invoice_routes_require_an_active_freelancer(?string $role, string $status, int $expected): void
    {
        if ($role !== null) {
            $user = User::factory()->create(['role' => $role, 'account_status' => $status]);
            if ($role === 'client') {
                $this->client->portal_user_id = $user->id;
                $this->client->save();
            }
            $this->withToken($user->createToken('test')->plainTextToken);
        }
        $this->getJson($this->url)->assertStatus($expected);
        $this->postJson($this->url)->assertStatus($expected);
        $this->getJson($this->url.'/1')->assertStatus($expected);
        $this->patchJson($this->url.'/1', ['items' => []])->assertStatus($expected);
        $this->postJson($this->url.'/1/issue')->assertStatus($expected);
        $this->get($this->url.'/1/pdf')->assertStatus($expected);
    }
}
