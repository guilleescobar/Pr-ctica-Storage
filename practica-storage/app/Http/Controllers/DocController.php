<?php

namespace App\Http\Controllers;

use App\Models\Doc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocController extends Controller
{
    /**
     * Display a listing of the documents.
     */
    public function index(): View
    {
        try {
            $docs = Doc::query()->latest()->get();

            return view('docs.index', compact('docs'));
        } catch (\Throwable $e) {
            session()->flash('error', 'No se pudieron cargar los documentos: '.$e->getMessage());

            return view('docs.index', ['docs' => collect()]);
        }
    }

    /**
     * Store a newly uploaded PDF document in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'document' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            ], [
                'title.required' => 'El título es obligatorio.',
                'title.max' => 'El título no puede superar los 255 caracteres.',
                'document.required' => 'Debes seleccionar un archivo PDF.',
                'document.file' => 'El archivo subido no es válido.',
                'document.mimes' => 'El documento debe estar en formato PDF.',
                'document.max' => 'El documento no puede superar los 10 MB.',
            ]);

            $path = $request->file('document')->store('docs', 'public');

            Doc::query()->create([
                'title' => $validated['title'],
                'path' => $path,
            ]);

            return redirect()
                ->route('docs.index')
                ->with('success', 'Documento PDF subido correctamente.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return redirect()
                ->route('docs.index')
                ->with('error', 'Error al subir el documento: '.$e->getMessage());
        }
    }

    /**
     * Update the specified document and replace its file if a new one is uploaded.
     */
    public function update(Request $request, Doc $doc): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            ], [
                'title.required' => 'El título es obligatorio.',
                'title.max' => 'El título no puede superar los 255 caracteres.',
                'document.file' => 'El archivo subido no es válido.',
                'document.mimes' => 'El documento debe estar en formato PDF.',
                'document.max' => 'El documento no puede superar los 10 MB.',
            ]);

            $newPath = $doc->path;

            if ($request->hasFile('document')) {
                $newPath = $request->file('document')->store('docs', 'public');

                if ($doc->path && Storage::disk('public')->exists($doc->path)) {
                    Storage::disk('public')->delete($doc->path);
                }
            }

            $doc->update([
                'title' => $validated['title'],
                'path' => $newPath,
            ]);

            return redirect()
                ->route('docs.index')
                ->with('success', 'Documento actualizado correctamente.');
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return redirect()
                ->route('docs.index')
                ->with('error', 'Error al actualizar el documento: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified document and its physical file from storage.
     */
    public function destroy(Doc $doc): RedirectResponse
    {
        try {
            if ($doc->path && Storage::disk('public')->exists($doc->path)) {
                Storage::disk('public')->delete($doc->path);
            }

            $doc->delete();

            return redirect()
                ->route('docs.index')
                ->with('success', 'Documento eliminado correctamente.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('docs.index')
                ->with('error', 'Error al eliminar el documento: '.$e->getMessage());
        }
    }
}
