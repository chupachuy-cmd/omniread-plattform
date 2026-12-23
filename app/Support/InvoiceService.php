<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Mail\InvoiceIssued;
use App\Models\AuditEvent;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private NumberSequence $numberSequence,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function issue(Order $order, User $actor, array $data = [], ?Request $request = null): Invoice
    {
        if ($order->status !== OrderStatus::Accepted) {
            throw ValidationException::withMessages([
                'order' => 'Solo puede facturarse una orden aceptada por el cliente.',
            ]);
        }

        $alreadyInvoiced = $order->invoices()
            ->whereIn('status', [
                InvoiceStatus::Issued->value,
                InvoiceStatus::PartiallyPaid->value,
                InvoiceStatus::Paid->value,
            ])
            ->exists();

        if ($alreadyInvoiced) {
            throw ValidationException::withMessages([
                'order' => 'Esta orden ya tiene una factura activa.',
            ]);
        }

        $dueAt = $data['due_at'] ?? Carbon::now()->addDays((int) config('billing.invoice_due_days'))->toDateString();

        $invoice = DB::transaction(function () use ($order, $data, $dueAt): Invoice {
            $invoice = Invoice::query()->create([
                'order_id' => $order->id,
                'number' => $this->numberSequence->next('invoice'),
                'status' => InvoiceStatus::Issued,
                'currency' => $order->currency,
                'subtotal_cents' => $order->subtotal_cents,
                'tax_total_cents' => $order->tax_total_cents,
                'total_cents' => $order->total_cents,
                'amount_paid_cents' => 0,
                'issued_at' => Carbon::now(),
                'due_at' => $dueAt,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->update([
                'status' => OrderStatus::Invoiced,
                'invoiced_at' => Carbon::now(),
            ]);

            return $invoice;
        });

        $order->loadMissing('user');

        $this->auditLogger->log($invoice, $actor, AuditEvent::ACTION_INVOICE_ISSUED, [
            'number' => $invoice->number,
            'total_cents' => $invoice->total_cents,
        ], $request);

        try {
            if ($order->user !== null) {
                Mail::to($order->user->email)->send(new InvoiceIssued($order, $invoice));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $invoice->load('order.user');
    }

    public function void(Invoice $invoice, User $actor, ?Request $request = null): void
    {
        if ($invoice->amount_paid_cents > 0 || $invoice->status === InvoiceStatus::Paid) {
            throw ValidationException::withMessages([
                'invoice' => 'No se puede anular una factura con pagos registrados.',
            ]);
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->update([
                'status' => InvoiceStatus::Void,
                'voided_at' => Carbon::now(),
            ]);

            $invoice->order()->update([
                'status' => OrderStatus::Accepted,
                'invoiced_at' => null,
            ]);
        });

        $this->auditLogger->log($invoice, $actor, AuditEvent::ACTION_INVOICE_VOIDED, [
            'number' => $invoice->number,
        ], $request);
    }
}
