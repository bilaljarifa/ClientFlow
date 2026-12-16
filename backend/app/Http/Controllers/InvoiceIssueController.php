<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceIssued;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InvoiceIssueController extends Controller
{
    public function issue(Request $request, string $client, string $project, string $invoice): JsonResponse
    {
        return DB::transaction(function () use ($request, $client, $project, $invoice) {
            $customer = $request->user()->clients()->lockForUpdate()->findOrFail($client);
            $parent = $customer->projects()->lockForUpdate()->findOrFail($project);
            $record = $parent->invoices()->lockForUpdate()->findOrFail($invoice)->load('items');
            if ($record->issue_state === 'issued') {
                return response()->json(['data' => $record]);
            }
            if ($record->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Add at least one line before issuing the invoice.']);
            }
            if (blank($customer->billing_address) || blank($customer->display_name)) {
                throw ValidationException::withMessages(['client' => 'Set the billing name and address on the client before issuing.']);
            }

            $record->issue_state = 'issued';
            $record->issued_at = now()->toDateTimeString();
            $record->billed_name = $customer->display_name;
            $record->billed_address = $customer->billing_address;
            $record->save();

            $recipient = User::whereKey($customer->portal_user_id)->where('role', 'client')
                ->where('account_status', 'active')->first();
            if ($recipient) {
                InboxNotification::create([
                    'recipient_id' => $recipient->id,
                    'type' => 'invoice_issued',
                    'payload' => ['invoice_id' => $record->id, 'invoice_number' => $record->invoice_number,
                        'project_id' => $parent->id, 'total' => $record->total, 'currency' => $record->currency],
                ]);
                // The database queue commits its job alongside the invoice and inbox entry.
                Mail::to($recipient->email)->queue((new InvoiceIssued(
                    $record->invoice_number, $record->total, $record->currency, $record->due_date
                ))->onConnection('database')->beforeCommit());
            }

            return response()->json(['data' => $record]);
        }, 3);
    }

    public function pdf(Request $request, string $client, string $project, string $invoice): Response
    {
        $parent = Project::ownedByClient($request->user(), $client, $project)->firstOrFail();
        $record = $parent->invoices()->with('items')->findOrFail($invoice);
        abort_unless($record->issue_state === 'issued', 409, 'Issue the invoice before downloading its PDF.');

        $pdf = new Dompdf;
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('invoices.pdf', ['invoice' => $record])->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$record->invoice_number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
