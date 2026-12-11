<?php

use App\Models\Doc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('docs page renders list with new-tab links and navigation', function () {
    $doc = Doc::factory()->create([
        'title' => 'Manual de usuario',
        'path' => 'docs/manual.pdf',
    ]);

    $this->get(route('docs.index'))
        ->assertSuccessful()
        ->assertSee('Gestor de Documentos PDF')
        ->assertSee('Manual de usuario')
        ->assertSee('target="_blank"', false)
        ->assertSee(route('photos.index'));
});

test('user can upload a pdf document with a title to public disk', function () {
    Storage::fake('public');

    $pdf = UploadedFile::fake()->create('contrato.pdf', 500, 'application/pdf');

    $response = $this->post(route('docs.store'), [
        'title' => 'Contrato 2026',
        'document' => $pdf,
    ]);

    $response->assertRedirect(route('docs.index'))
        ->assertSessionHas('success');

    $doc = Doc::query()->first();

    expect($doc)->not->toBeNull()
        ->and($doc->title)->toBe('Contrato 2026')
        ->and($doc->path)->toStartWith('docs/');

    Storage::disk('public')->assertExists($doc->path);
});

test('doc upload validates required fields, pdf format, and max size', function () {
    Storage::fake('public');

    $this->post(route('docs.store'), [])
        ->assertSessionHasErrors(['title', 'document']);

    $image = UploadedFile::fake()->image('foto.jpg');
    $this->post(route('docs.store'), [
        'title' => 'No es PDF',
        'document' => $image,
    ])->assertSessionHasErrors(['document']);

    $oversized = UploadedFile::fake()->create('pesado.pdf', 11000, 'application/pdf');
    $this->post(route('docs.store'), [
        'title' => 'PDF muy grande',
        'document' => $oversized,
    ])->assertSessionHasErrors(['document']);
});

test('updating a doc replaces the old physical pdf file on disk', function () {
    Storage::fake('public');

    $oldPdf = UploadedFile::fake()->create('v1.pdf', 200, 'application/pdf');
    $oldPath = $oldPdf->store('docs', 'public');
    $doc = Doc::factory()->create([
        'title' => 'Informe v1',
        'path' => $oldPath,
    ]);

    $newPdf = UploadedFile::fake()->create('v2.pdf', 250, 'application/pdf');

    $response = $this->put(route('docs.update', $doc), [
        'title' => 'Informe v2',
        'document' => $newPdf,
    ]);

    $response->assertRedirect(route('docs.index'))
        ->assertSessionHas('success');

    $doc->refresh();

    expect($doc->title)->toBe('Informe v2')
        ->and($doc->path)->not->toBe($oldPath)
        ->and($doc->path)->toStartWith('docs/');

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($doc->path);
});

test('deleting a doc removes both database record and physical file', function () {
    Storage::fake('public');

    $pdf = UploadedFile::fake()->create('borrar.pdf', 150, 'application/pdf');
    $path = $pdf->store('docs', 'public');
    $doc = Doc::factory()->create([
        'title' => 'Para eliminar',
        'path' => $path,
    ]);

    $response = $this->delete(route('docs.destroy', $doc));

    $response->assertRedirect(route('docs.index'))
        ->assertSessionHas('success');

    expect(Doc::query()->find($doc->id))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});
