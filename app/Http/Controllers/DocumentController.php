<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Http\Requests\ReviewDocumentRequest;
use App\Http\Requests\StoreCommercialDocumentRequest;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Order;
use App\Support\AuditLogger;
use App\Support\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function store(
        StoreCommercialDocumentRequest $request,
        Order $order,
        DocumentService $documentService,
    ): RedirectResponse {
        $validated = $request->validated();

        $documentService->storeInbound(
            $order,
            $request->user(),
            $request->file('file'),
            DocumentType::from($validated['type']),
            $validated['notes'] ?? null,
            $request,
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Documento recibido correctamente.');
    }

    public function download(
        Request $request,
        Document $document,
        AuditLogger $auditLogger,
    ): StreamedResponse {
        Gate::authorize('download', $document);

        $disk = Storage::disk('private');

        if (! $disk->exists($document->storage_path)) {
            abort(404, 'El documento solicitado no se encuentra disponible.');
        }

        $auditLogger->log($document, $request->user(), AuditEvent::ACTION_DOCUMENT_DOWNLOADED, [
            'original_filename' => $document->original_filename,
            'version' => $document->version,
        ], $request);

        return $disk->download($document->storage_path, $document->original_filename);
    }

    public function review(
        ReviewDocumentRequest $request,
        Document $document,
        DocumentService $documentService,
    ): RedirectResponse {
        $validated = $request->validated();

        $documentService->review(
            $document,
            $request->user(),
            DocumentStatus::from($validated['status']),
            $validated['notes'] ?? null,
            $request,
        );

        return back()->with('status', 'Documento revisado correctamente.');
    }
}
