@extends('layouts.app')

@section('title', 'Galería de Imágenes · MiNube')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Galería de Imágenes</h1>
            <p class="text-sm text-slate-500">Sube, visualiza, reemplaza o elimina tus imágenes en la nube.</p>
        </div>
        <span class="inline-flex items-center self-start px-3 py-1 rounded-full text-xs font-medium bg-slate-200/70 text-slate-700">
            {{ $photos->count() }} {{ $photos->count() === 1 ? 'imagen' : 'imágenes' }}
        </span>
    </div>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Subir nueva imagen</h2>

        <form action="{{ route('photos.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            @csrf

            <div class="md:col-span-5">
                <label for="photo-title" class="block text-sm font-medium text-slate-700 mb-1">Título</label>
                <input type="text"
                       id="photo-title"
                       name="title"
                       value="{{ old('title') }}"
                       required
                       placeholder="Ej. Vacaciones en la montaña"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="md:col-span-5">
                <label for="photo-image" class="block text-sm font-medium text-slate-700 mb-1">Archivo de imagen</label>
                <input type="file"
                       id="photo-image"
                       name="image"
                       accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                       required
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                <p class="mt-1 text-xs text-slate-400">JPEG, PNG, JPG, GIF o WEBP · Máx. 5 MB</p>
            </div>

            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 transition cursor-pointer">
                    Subir
                </button>
            </div>
        </form>
    </section>

    @if ($photos->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-12 text-center">
            <p class="text-sm font-medium text-slate-700">Todavía no hay imágenes en tu galería.</p>
            <p class="text-xs text-slate-500 mt-1">Usa el formulario superior para subir tu primera imagen.</p>
        </div>
    @else
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($photos as $photo)
                <article class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
                    <a href="{{ asset('storage/'.$photo->path) }}" target="_blank" rel="noopener noreferrer" class="block aspect-video bg-slate-100 overflow-hidden group">
                        <img src="{{ asset('storage/'.$photo->path) }}"
                             alt="{{ $photo->title }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </a>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                        <div>
                            <h3 class="font-semibold text-slate-900 truncate" title="{{ $photo->title }}">{{ $photo->title }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Subida {{ $photo->created_at?->diffForHumans() }}</p>
                        </div>

                        <details class="group border-t border-slate-100 pt-3">
                            <summary class="text-xs font-medium text-indigo-600 hover:text-indigo-700 cursor-pointer select-none list-none flex items-center justify-between">
                                <span>Reemplazar imagen o título</span>
                                <span class="text-slate-400 group-open:rotate-180 transition-transform">▾</span>
                            </summary>

                            <form action="{{ route('photos.update', $photo) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-2.5">
                                @csrf
                                @method('PUT')

                                <div>
                                    <label for="title-{{ $photo->id }}" class="block text-xs font-medium text-slate-600 mb-1">Título</label>
                                    <input type="text"
                                           id="title-{{ $photo->id }}"
                                           name="title"
                                           value="{{ $photo->title }}"
                                           required
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none">
                                </div>

                                <div>
                                    <label for="image-{{ $photo->id }}" class="block text-xs font-medium text-slate-600 mb-1">Nueva imagen (opcional)</label>
                                    <input type="file"
                                           id="image-{{ $photo->id }}"
                                           name="image"
                                           accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                                           class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer">
                                </div>

                                <button type="submit"
                                        class="w-full rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800 transition cursor-pointer">
                                    Guardar cambios
                                </button>
                            </form>
                        </details>

                        <form action="{{ route('photos.destroy', $photo) }}"
                              method="POST"
                              onsubmit="return confirm('¿Eliminar esta imagen? Se borrará también del servidor.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full rounded-lg border border-rose-200 bg-rose-50/60 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
