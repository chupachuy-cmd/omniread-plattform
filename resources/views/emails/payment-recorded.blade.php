@component('mail::message')
# Hola, {{ $order->user->name }}

Registramos tu pago de **{{ \App\Support\Money::format($payment->amount_cents, $payment->currency) }}** para el proyecto **{{ $order->book?->title }}**.

@if ($payment->receipt)
**Recibo:** {{ $payment->receipt->number }}
@endif

@component('mail::button', ['url' => route('orders.show', $order)])
Ver estado de cuenta
@endcomponent

Gracias,<br>
OmniRead Studio
@endcomponent
