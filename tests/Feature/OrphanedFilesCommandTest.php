<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrphanedFilesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_reports_missing_and_unreferenced_files(): void
    {
        Storage::fake('private');

        $book = Book::factory()->create();

        $missing = BookFile::factory()->for($book)->create([
            'storage_path' => 'books/1/missing.docx',
        ]);

        $present = BookFile::factory()->for($book)->create([
            'storage_path' => 'books/1/present.docx',
        ]);

        Storage::disk('private')->put('books/1/present.docx', 'ok');
        Storage::disk('private')->put('books/1/orphan.docx', 'orphan');
        Storage::disk('private')->put('deliverables/1/orphan.epub', 'orphan');
        Storage::disk('private')->put('.gitignore', '*');

        $this->artisan('storage:orphans')
            ->expectsOutputToContain("Falta el archivo fuente #{$missing->id}")
            ->expectsOutputToContain('Archivo no referenciado: books/1/orphan.docx')
            ->expectsOutputToContain('Archivo no referenciado: deliverables/1/orphan.epub')
            ->expectsOutputToContain('Registros sin archivo: 1. Archivos no referenciados: 2.')
            ->assertSuccessful();

        $this->assertTrue(Storage::disk('private')->exists($present->storage_path));
    }

    public function test_command_deletes_only_unreferenced_files_when_requested(): void
    {
        Storage::fake('private');

        $book = Book::factory()->create();
        $present = BookFile::factory()->for($book)->create([
            'storage_path' => 'books/1/present.docx',
        ]);

        Storage::disk('private')->put('books/1/present.docx', 'ok');
        Storage::disk('private')->put('books/1/orphan.docx', 'orphan');

        $this->artisan('storage:orphans', ['--delete' => true])
            ->expectsOutputToContain('Archivos eliminados: 1.')
            ->assertSuccessful();

        $this->assertTrue(Storage::disk('private')->exists($present->storage_path));
        $this->assertFalse(Storage::disk('private')->exists('books/1/orphan.docx'));
    }
}
