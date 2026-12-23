<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\PaymentRecorded;
use App\Models\AuditEvent;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentRecorder
{
    public function __construct(
        private AuditLogger $auditLogger,
        private NumberSequence $numberSequence,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Invoice $invoice, User $actor, array $data, ?Request $request = null): Payment
    {
        $amountCents = Money::toCents($data['amount'] ?? 0);
        $idempotencyKey = (string) ($data['idempotency_key'] ?? '');

        if ($amountCents <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'El monto del pago debe ser mayor que cero.',
            ]);
        }

        if (Payment::query()->where('idempotency_key', $idempotencyKey)->exists()) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Este pago ya fue registrado (clave de idempotencia duplicada).',
            ]);
        }

        $payment = DB::transaction(function () use ($invoice, $actor, $data, $amountCents, $idempotencyKey): Payment {
            /** @var Invoice $locked */
            $locked = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if (! $locked->status->acceptsPayments()) {
                throw ValidationException::withMessages([
                    'invoice' => 'La factura no admite pagos en su estado actual.',
                ]);
            }

            if ($amountCents > $locked->remainingCents()) {
                throw ValidationException::withMessages([
                    'amount' => 'El monto excede el saldo pendiente de la factura.',
                ]);
            }

            $payment = $locked->payments()->create([
                'amount_cents' => $amountCents,
                'currency' => $locked->currency,
                'method' => $data['method'],
                'status' => PaymentStatus::Confirmed,
                'reference' => $data['reference'] ?? null,
                'received_at' => $data['received_at'] ?? Carbon::now()->toDateString(),
                'recorded_by' => $actor->id,
                'confirmed_at' => Carbon::now(),
                'confirmed_by' => $actor->id,
                'idempotency_key' => $idempotencyKey,
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = $locked->amount_paid_cents + $amountCents;
            $invoiceStatus = $newPaid >= $locked->total_cents
                ? InvoiceStatus::Paid
                : InvoiceStatus::PartiallyPaid;

            $locked->update([
                'amount_paid_cents' => $newPaid,
                'status' => $invoiceStatus,
            ]);

            $receipt = $payment->receipt()->create([
                'number' => $this->numberSequence->next('receipt'),
                'issued_at' => Carbon::now(),
            ]);

            $order = $locked->order;
            $order->update([
                'status' => $invoiceStatus === InvoiceStatus::Paid
                    ? OrderStatus::Paid
                    : OrderStatus::PartiallyPaid,
                'paid_at' => $invoiceStatus === InvoiceStatus::Paid ? Carbon::now() : null,
            ]);

            $payment->setRelation('receipt', $receipt);

            return $payment;
        });

        $payment->loadMissing('invoice.order.user');

        $this->auditLogger->log($payment, $actor, AuditEvent::ACTION_PAYMENT_RECORDED, [
            'invoice_id' => $payment->invoice_id,
            'amount_cents' => $payment->amount_cents,
            'method' => $payment->method->value,
        ], $request);

        if ($payment->receipt !== null) {
            $this->auditLogger->log($payment->receipt, $actor, AuditEvent::ACTION_RECEIPT_ISSUED, [
                'number' => $payment->receipt->number,
            ], $request);
        }

        $order = $payment->invoice?->order;

        try {
            if ($order?->user !== null) {
                Mail::to($order->user->email)->send(new PaymentRecorded($order, $payment));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return $payment->load(['receipt', 'invoice.order.user']);
    }
}
