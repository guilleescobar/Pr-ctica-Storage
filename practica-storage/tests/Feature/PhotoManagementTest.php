<?php

use App\Models\Photo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('home redirects to photos gallery and displays navigation', function () {
    $this->get('/')->assertRedirect(route('photos.index'));

    $this->get(route('photos.index'))
        ->assertSuccessful()
        ->assertSee('Galería de Imágenes')
        ->assertSee(route('docs.index'));
});

test('user can upload an image with a title to public disk', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('paisaje.jpg', 800, 600);

    $response = $this->post(route('photos.store'), [
        'title' => 'Paisaje de prueba',
        'image' => $file,
    ]);

    $response->assertRedirect(route('photos.index'))
        ->assertSessionHas('success');

    $photo = Photo::query()->first();

    expect($photo)->not->toBeNull()
        ->and($photo->title)->toBe('Paisaje de prueba')
        ->and($photo->path)->toStartWith('photos/');

    Storage::disk('public')->assertExists($photo->path);
});

test('photo upload validates required fields, format, and max size', function () {
    Storage::fake('public');

    $this->post(route('photos.store'), [])
        ->assertSessionHasErrors(['title', 'image']);

    $pdf = UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf');
    $this->post(route('photos.store'), [
        'title' => 'No es imagen',
        'image' => $pdf,
    ])->assertSessionHasErrors(['image']);

    $oversized = UploadedFile::fake()->image('grande.jpg')->size(6000);
    $this->post(route('photos.store'), [
        'title' => 'Muy pesada',
        'image' => $oversized,
    ])->assertSessionHasErrors(['image']);
});

test('updating a photo replaces the old physical file on disk', function () {
    Storage::fake('public');

    $oldFile = UploadedFile::fake()->image('antigua.png');
    $oldPath = $oldFile->store('photos', 'public');
    $photo = Photo::factory()->create([
        'title' => 'Título original',
        'path' => $oldPath,
    ]);

    $newFile = UploadedFile::fake()->image('nueva.webp');

    $response = $this->put(route('photos.update', $photo), [
        'title' => 'Título actualizado',
        'image' => $newFile,
    ]);

    $response->assertRedirect(route('photos.index'))
        ->assertSessionHas('success');

    $photo->refresh();

    expect($photo->title)->toBe('Título actualizado')
        ->and($photo->path)->not->toBe($oldPath)
        ->and($photo->path)->toStartWith('photos/');

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($photo->path);
});

test('deleting a photo removes both database record and physical file', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('borrar.jpg');
    $path = $file->store('photos', 'public');
    $photo = Photo::factory()->create([
        'title' => 'Para borrar',
        'path' => $path,
    ]);

    $response = $this->delete(route('photos.destroy', $photo));

    $response->assertRedirect(route('photos.index'))
        ->assertSessionHas('success');

    expect(Photo::query()->find($photo->id))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});
