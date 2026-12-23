@component('mail::message')
# Hola, {{ $order->user->name }}

Se emitió la factura **{{ $invoice->number }}** para tu proyecto **{{ $order->book?->title }}**.

**Total:** {{ \App\Support\Money::format($invoice->total_cents, $invoice->currency) }}
@if ($invoice->due_at)
**Fecha límite:** {{ $invoice->due_at->format('d/m/Y') }}
@endif

@component('mail::button', ['url' => route('orders.show', $order)])
Ver factura
@endcomponent

Gracias,<br>
OmniRead Studio
@endcomponent
