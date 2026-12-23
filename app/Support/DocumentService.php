<?php

namespace App\Support;

use App\Enums\DocumentDirection;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DocumentService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private MalwareScanner $malwareScanner,
    ) {}

    public function storeInbound(
        Order $order,
        User $actor,
        UploadedFile $file,
        DocumentType $type,
        ?string $notes = null,
        ?Request $request = null,
    ): Document {
        if (! $type->isInbound()) {
            throw ValidationException::withMessages([
                'type' => 'El tipo de documento seleccionado no es un documento recibido.',
            ]);
        }

        if (! $this->malwareScanner->scan($file)) {
            throw ValidationException::withMessages([
                'file' => 'El archivo no pasó el análisis de seguridad. Contacta al equipo de OmniRead Studio.',
            ]);
        }

        $realPath = $file->getRealPath();
        $checksum = $realPath !== false ? (string) hash_file('sha256', $realPath) : '';

        $extension = strtolower($file->getClientOriginalExtension());
        $safeFilename = Str::uuid()->toString().($extension !== '' ? '.'.$extension : '');
        $directory = "commercial/orders/{$order->id}/documents/{$type->value}";

        $storagePath = Storage::disk('private')->putFileAs($directory, $file, $safeFilename);

        if ($storagePath === false) {
            throw new RuntimeException('No fue posible almacenar el documento en el disco privado.');
        }

        $version = 1 + (int) Document::query()
            ->where('documentable_type', $order->getMorphClass())
            ->where('documentable_id', $order->getKey())
            ->where('type', $type->value)
            ->max('version');

        try {
            $document = $order->documents()->create([
                'type' => $type,
                'direction' => DocumentDirection::Inbound,
                'status' => DocumentStatus::Received,
                'version' => $version,
                'storage_path' => $storagePath,
                'original_filename' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize() ?: 0,
                'checksum_sha256' => $checksum,
                'uploaded_by' => $actor->id,
                'client_visible' => true,
                'notes' => $notes,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($storagePath);

            throw $exception;
        }

        $this->auditLogger->log($document, $actor, AuditEvent::ACTION_DOCUMENT_UPLOADED, [
            'type' => $type->value,
            'version' => $version,
            'original_filename' => $document->original_filename,
            'checksum_sha256' => $checksum,
        ], $request);

        return $document;
    }

    public function review(
        Document $document,
        User $actor,
        DocumentStatus $status,
        ?string $notes = null,
        ?Request $request = null,
    ): Document {
        if (! in_array($status, [DocumentStatus::Accepted, DocumentStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'status' => 'El estado de revisión seleccionado no es válido.',
            ]);
        }

        if (! in_array($document->status, [DocumentStatus::Received, DocumentStatus::UnderReview], true)) {
            throw ValidationException::withMessages([
                'status' => 'El documento ya fue revisado.',
            ]);
        }

        $document->update([
            'status' => $status,
            'reviewed_by' => $actor->id,
            'reviewed_at' => Carbon::now(),
            'notes' => $notes ?? $document->notes,
        ]);

        $this->auditLogger->log($document, $actor, AuditEvent::ACTION_DOCUMENT_REVIEWED, [
            'status' => $status->value,
            'notes' => $notes,
        ], $request);

        return $document->refresh();
    }
}
