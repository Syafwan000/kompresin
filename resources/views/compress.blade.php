{{-- Simpan di: resources/views/compress.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kompres Gambar</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">
<div class="max-w-4xl mx-auto px-6 py-6">
    <h1 class="text-2xl font-semibold mb-6">Kompres Gambar</h1>

    <form method="POST" action="{{ url('/compress') }}" enctype="multipart/form-data" class="space-y-5"
          onsubmit="const b=document.getElementById('btn'); b.disabled=true; b.textContent='Memproses...';">
        @csrf

        {{-- Input file biasa --}}
        <div>
            <label class="block text-sm font-medium mb-1">Pilih gambar (maks. {{ $maxFiles }} file)</label>
            <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp"
                   class="block w-full text-sm border rounded p-2 bg-white">
            @error('files') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            @foreach ($errors->get('files.*') as $messages)
                @foreach ($messages as $message)
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @endforeach
            @endforeach
        </div>

        {{-- Pengaturan --}}
        <div class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium mb-1">Format output</label>
                <select name="format" id="format" class="border rounded p-2 bg-white">
                    @foreach (['webp' => 'WebP', 'jpg' => 'JPG', 'png' => 'PNG'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('format', 'webp') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 flex-1">
                <label class="block text-sm font-medium mb-1">
                    Kualitas: <span id="quality-label">{{ old('quality', 80) }}</span>
                    <span id="png-note" class="text-gray-500 hidden">(tidak berlaku untuk PNG)</span>
                </label>
                <input type="range" name="quality" id="quality" min="1" max="100"
                       value="{{ old('quality', 80) }}" class="w-full">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Folder tujuan</label>
            <input type="text" name="output_folder" value="{{ old('output_folder', $outputFolder) }}"
                   class="block w-full border rounded p-2 text-sm bg-white">
            @error('output_folder') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit" id="btn" class="bg-blue-600 text-white px-5 py-2 rounded disabled:opacity-50">
            Kompres Semua
        </button>
    </form>

    {{-- Hasil --}}
    @if (count($results))
        <div class="mt-8">
            <h2 class="text-lg font-medium mb-3">Hasil</h2>
            <div class="max-h-72 overflow-y-auto border rounded divide-y bg-white">
                @foreach ($results as $r)
                    <div class="flex items-center gap-3 p-3 text-sm">
                        <div class="min-w-0 flex-1 truncate">{{ $r['name'] }}</div>

                        @if ($r['status'] === 'success')
                            <div class="shrink-0 text-gray-600">
                                {{ number_format($r['original_size'] / 1024, 0) }} KB
                                → {{ number_format($r['new_size'] / 1024, 0) }} KB
                            </div>
                            <div class="shrink-0 w-16 text-right font-medium text-green-700">-{{ $r['saved_percent'] }}%</div>
                        @else
                            <div class="shrink-0 text-red-600">{{ $r['message'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
    // Update angka kualitas, dan nonaktifkan slider kalau format PNG
    const quality = document.getElementById('quality');
    const label = document.getElementById('quality-label');
    const format = document.getElementById('format');
    const note = document.getElementById('png-note');

    function sync() {
        label.textContent = quality.value;
        const isPng = format.value === 'png';
        quality.disabled = isPng;
        note.classList.toggle('hidden', !isPng);
    }
    quality.addEventListener('input', sync);
    format.addEventListener('change', sync);
    sync();
</script>
</body>
</html>
