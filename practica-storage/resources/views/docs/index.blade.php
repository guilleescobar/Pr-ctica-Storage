@extends('layouts.app')

@section('title', 'Gestor de Documentos · MiNube')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Gestor de Documentos PDF</h1>
            <p class="text-sm text-slate-500">Sube archivos PDF, ábrelos en una pestaña nueva, reemplázalos o elimínalos.</p>
        </div>
        <span class="inline-flex items-center self-start px-3 py-1 rounded-full text-xs font-medium bg-slate-200/70 text-slate-700">
            {{ $docs->count() }} {{ $docs->count() === 1 ? 'documento' : 'documentos' }}
        </span>
    </div>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Subir nuevo documento PDF</h2>

        <form action="{{ route('docs.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf

            <div class="md:col-span-5">
                <label for="doc-title" class="block text-sm font-medium text-slate-700 mb-1">Título</label>
                <input type="text"
                       id="doc-title"
                       name="title"
                       value="{{ old('title') }}"
                       required
                       placeholder="Ej. Contrato de servicios 2026"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="md:col-span-5">
                <label for="doc-file" class="block text-sm font-medium text-slate-700 mb-1">Archivo PDF</label>
                <input type="file"
                       id="doc-file"
                       name="document"
                       accept="application/pdf,.pdf"
                       required
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                <p class="mt-1 text-xs text-slate-400">Solo formato PDF · Máx. 10 MB</p>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 transition cursor-pointer">
                    Subir PDF
                </button>
            </div>
        </form>
    </section>

    @if ($docs->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <p class="text-sm font-medium text-slate-700">Todavía no hay documentos PDF guardados.</p>
            <p class="text-xs text-slate-500 mt-1">Usa el formulario superior para subir tu primer documento.</p>
        </div>
    @else
        <section class="bg-white rounded-2xl border border-slate-200 shadow-xs divide-y divide-slate-200">
            @foreach ($docs as $doc)
                <div class="p-4 sm:p-5 flex flex-col gap-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <a href="{{ asset('storage/'.$doc->path) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="flex items-center gap-3 group min-w-0">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-600/15 shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 group-hover:text-indigo-600 transition truncate">
                                    {{ $doc->title }}
                                </p>
                                <p class="text-xs text-slate-400">
                                    Subido {{ $doc->created_at?->diffForHumans() }} · Pulsar para abrir en nueva pestaña
                                </p>
                            </div>
                        </a>

                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ asset('storage/'.$doc->path) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                                Abrir PDF
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                </svg>
                            </a>

                            <form action="{{ route('docs.destroy', $doc) }}"
                                  method="POST"
                                  onsubmit="return confirm('¿Eliminar este documento? Se borrará también del servidor.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="rounded-lg border border-rose-200 bg-rose-50/60 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                    Eliminar
                                </button>
                            </form>
                        </div>
                    </div>

                    <details class="group border-t border-slate-100 pt-3">
                        <summary class="text-xs font-medium text-indigo-600 hover:text-indigo-700 cursor-pointer select-none list-none inline-flex items-center gap-1">
                            <span>Reemplazar documento o título</span>
                            <span class="text-slate-400 group-open:rotate-180 transition-transform">▾</span>
                        </summary>

                        <form action="{{ route('docs.update', $doc) }}" method="POST" enctype="multipart/form-data" class="mt-3 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            @csrf
                            @method('PUT')

                            <div class="md:col-span-5">
                                <label for="doc-title-{{ $doc->id }}" class="block text-xs font-medium text-slate-600 mb-1">Título</label>
                                <input type="text"
                                       id="doc-title-{{ $doc->id }}"
                                       name="title"
                                       value="{{ $doc->title }}"
                                       required
                                       class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                            </div>

                            <div class="md:col-span-5">
                                <label for="doc-file-{{ $doc->id }}" class="block text-xs font-medium text-slate-600 mb-1">Nuevo PDF (opcional)</label>
                                <input type="file"
                                       id="doc-file-{{ $doc->id }}"
                                       name="document"
                                       accept="application/pdf,.pdf"
                                       class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                            </div>

                            <div class="md:col-span-2">
                                <button type="submit"
                                        class="w-full rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800 transition cursor-pointer">
                                    Guardar cambios
                                </button>
                            </div>
                        </form>
                    </details>
                </div>
            @endforeach
        </section>
    @endif
@endsection
