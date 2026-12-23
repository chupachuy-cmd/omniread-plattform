<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Models\Book;
use App\Models\Document;
use App\Models\Order;
use App\Models\User;
use App\Support\MalwareScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentReceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_upload_a_payment_proof(): void
    {
        Storage::fake('private');

        $client = User::factory()->authorSimple()->create();
        $order = $this->orderFor($client);

        $this->actingAs($client)
            ->post(route('documents.store', $order), [
                'type' => DocumentType::PaymentProof->value,
                'file' => UploadedFile::fake()->create('comprobante.pdf', 120, 'application/pdf'),
                'notes' => 'Transferencia SPEI',
            ])
            ->assertRedirect(route('orders.show', $order));

        $document = Document::query()->firstOrFail();
        $this->assertSame(DocumentType::PaymentProof, $document->type);
        $this->assertSame(DocumentStatus::Received, $document->status);
        $this->assertSame(1, $document->version);
        $this->assertSame($client->id, $document->uploaded_by);
        $this->assertSame(64, strlen($document->checksum_sha256));
        Storage::disk('private')->assertExists($document->storage_path);
    }

    public function test_non_owner_cannot_upload_documents(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $intruder = User::factory()->authorSimple()->create();
        $order = $this->orderFor($owner);

        $this->actingAs($intruder)
            ->post(route('documents.store', $order), [
                'type' => DocumentType::PaymentProof->value,
                'file' => UploadedFile::fake()->create('comprobante.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_admin_can_review_a_received_document(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->authorSimple()->create();
        $order = $this->orderFor($client);
        $document = Document::factory()->create([
            'documentable_type' => Order::class,
            'documentable_id' => $order->id,
            'uploaded_by' => $client->id,
        ]);

        $this->actingAs($admin)
            ->post(route('documents.review', $document), [
                'status' => DocumentStatus::Accepted->value,
                'notes' => 'Comprobante validado',
            ])
            ->assertRedirect();

        $document->refresh();
        $this->assertSame(DocumentStatus::Accepted, $document->status);
        $this->assertSame($admin->id, $document->reviewed_by);
    }

    public function test_owner_can_download_their_visible_document_but_others_cannot(): void
    {
        Storage::fake('private');

        $owner = User::factory()->authorSimple()->create();
        $intruder = User::factory()->authorSimple()->create();
        $order = $this->orderFor($owner);
        $path = 'commercial/orders/'.$order->id.'/documents/payment_proof/proof.pdf';
        Storage::disk('private')->put($path, 'contenido');

        $document = Document::factory()->create([
            'documentable_type' => Order::class,
            'documentable_id' => $order->id,
            'uploaded_by' => $owner->id,
            'storage_path' => $path,
            'original_filename' => 'proof.pdf',
            'client_visible' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('documents.download', $document))
            ->assertDownload('proof.pdf');

        $this->actingAs($intruder)
            ->get(route('documents.download', $document))
            ->assertForbidden();
    }

    public function test_unclean_file_is_rejected_by_the_scanner(): void
    {
        Storage::fake('private');

        $this->app->instance(MalwareScanner::class, new class implements MalwareScanner
        {
            public function scan(UploadedFile $file): bool
            {
                return false;
            }
        });

        $client = User::factory()->authorSimple()->create();
        $order = $this->orderFor($client);

        $this->actingAs($client)
            ->post(route('documents.store', $order), [
                'type' => DocumentType::PaymentProof->value,
                'file' => UploadedFile::fake()->create('malware.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_uploading_the_same_type_creates_a_new_version(): void
    {
        Storage::fake('private');

        $client = User::factory()->authorSimple()->create();
        $order = $this->orderFor($client);

        foreach (['v1.pdf', 'v2.pdf'] as $filename) {
            $this->actingAs($client)
                ->post(route('documents.store', $order), [
                    'type' => DocumentType::PaymentProof->value,
                    'file' => UploadedFile::fake()->create($filename, 120, 'application/pdf'),
                ])
                ->assertRedirect();
        }

        $versions = Document::query()->orderBy('version')->pluck('version')->all();
        $this->assertSame([1, 2], $versions);
    }

    private function orderFor(User $client): Order
    {
        $book = Book::factory()->for($client)->create();

        return Order::factory()->create([
            'book_id' => $book->id,
            'user_id' => $client->id,
        ]);
    }
}
