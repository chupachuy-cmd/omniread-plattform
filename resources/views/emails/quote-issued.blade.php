@component('mail::message')
# Hola, {{ $order->user->name }}

Se emitió la cotización **{{ $quote?->number }}** para tu proyecto **{{ $order->book?->title }}**.

**Total:** {{ \App\Support\Money::format($order->total_cents, $order->currency) }}
@if ($quote?->valid_until)
**Vigente hasta:** {{ $quote->valid_until->format('d/m/Y') }}
@endif

Puedes revisarla y aceptarla desde tu panel de OmniRead Studio.

@component('mail::button', ['url' => route('orders.show', $order)])
Ver cotización
@endcomponent

Gracias,<br>
OmniRead Studio
@endcomponent
