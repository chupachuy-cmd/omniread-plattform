@component('mail::message')
# Hola, {{ $book->user->name }}

El estado de tu proyecto **{{ $book->title }}** cambió de **{{ $previousStatus->label() }}** a **{{ $currentStatus->label() }}**.

@if ($currentStatus === \App\Enums\BookStatus::ReadyForDownload)
Los entregables finales ya están disponibles para descarga en tu panel de OmniRead Studio.
@endif

@component('mail::button', ['url' => route('books.show', $book)])
Ver proyecto
@endcomponent

Gracias,<br>
OmniRead Studio
@endcomponent
