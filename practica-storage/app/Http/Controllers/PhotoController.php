<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PhotoController extends Controller
{
    /**
     * Display a listing of the photos.
     */
    public function index(): View
    {
        try {
            $photos = Photo::query()->latest()->get();

            return view('photos.index', compact('photos'));
        } catch (\Throwable $e) {
            session()->flash('error', 'No se pudieron cargar las imágenes: '.$e->getMessage());

            return view('photos.index', ['photos' => collect()]);
        }
    }

    /**
     * Store a newly uploaded photo in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            ], [
                'title.required' => 'El título es obligatorio.',
                'title.max' => 'El título no puede superar los 255 caracteres.',
                'image.required' => 'Debes seleccionar una imagen.',
                'image.image' => 'El archivo debe ser una imagen válida.',
                'image.mimes' => 'Formatos permitidos: JPEG, PNG, JPG, GIF o WEBP.',
                'image.max' => 'La imagen no puede superar los 5 MB.',
            ]);

            $path = $request->file('image')->store('photos', 'public');

            Photo::query()->create([
                'title' => $validated['title'],
                'path' => $path,
            ]);

            return redirect()
                ->route('photos.index')
                ->with('success', 'Imagen subida correctamente.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return redirect()
                ->route('photos.index')
                ->with('error', 'Error al subir la imagen: '.$e->getMessage());
        }
    }

    /**
     * Update the specified photo and replace its file if a new one is uploaded.
     */
    public function update(Request $request, Photo $photo): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            ], [
                'title.required' => 'El título es obligatorio.',
                'title.max' => 'El título no puede superar los 255 caracteres.',
                'image.image' => 'El archivo debe ser una imagen válida.',
                'image.mimes' => 'Formatos permitidos: JPEG, PNG, JPG, GIF o WEBP.',
                'image.max' => 'La imagen no puede superar los 5 MB.',
            ]);

            $newPath = $photo->path;

            if ($request->hasFile('image')) {
                $newPath = $request->file('image')->store('photos', 'public');

                if ($photo->path && Storage::disk('public')->exists($photo->path)) {
                    Storage::disk('public')->delete($photo->path);
                }
            }

            $photo->update([
                'title' => $validated['title'],
                'path' => $newPath,
            ]);

            return redirect()
                ->route('photos.index')
                ->with('success', 'Imagen actualizada correctamente.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return redirect()
                ->route('photos.index')
                ->with('error', 'Error al actualizar la imagen: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified photo and its physical file from storage.
     */
    public function destroy(Photo $photo): RedirectResponse
    {
        try {
            if ($photo->path && Storage::disk('public')->exists($photo->path)) {
                Storage::disk('public')->delete($photo->path);
            }

            $photo->delete();

            return redirect()
                ->route('photos.index')
                ->with('success', 'Imagen eliminada correctamente.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('photos.index')
                ->with('error', 'Error al eliminar la imagen: '.$e->getMessage());
        }
    }
}
