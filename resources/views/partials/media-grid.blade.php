@php
    $folders = $folders ?? [];
    $currentFolder = $currentFolder ?? '';
    $trashed = $trashed ?? false;
@endphp

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:0.75rem;">
    @if (!$trashed && $currentFolder)
        @php
            $parentFolder = str_contains($currentFolder, '/')
                ? implode('/', array_slice(explode('/', $currentFolder), 0, -1))
                : '';
        @endphp
        <a href="{{ route('media-library.index', array_filter(array_merge(request()->query(), ['folder_filter' => $parentFolder]))) }}"
            style="border:1px dashed #7a8699;border-radius:8px;padding:0.5rem;background:#f9fafb;text-decoration:none;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:140px;">
            .. Back
        </a>
    @endif

    @if (!$trashed)
        @foreach ($folders as $folder)
            <a href="{{ route('media-library.index', array_filter(array_merge(request()->query(), ['folder_filter' => $folder['path']]))) }}"
                style="border:1px dashed #7a8699;border-radius:8px;padding:0.5rem;background:#f9fafb;text-decoration:none;color:#1f2937;display:flex;align-items:center;justify-content:center;min-height:140px;">
                {{ $folder['name'] }}
            </a>
        @endforeach
    @endif

    @forelse ($media as $item)
        <article class="media-grid-item"
            style="border:1px solid #ddd;border-radius:8px;padding:0.5rem;position:relative;">
            @if ($trashed)
                <button type="button" data-media-restore data-id="{{ $item->id }}"
                    style="position:absolute;right:2.2rem;top:0.4rem;border:none;background:#117a37;color:#fff;border-radius:4px;padding:0.15rem 0.4rem;cursor:pointer;">
                    R
                </button>
            @endif

            <button type="button" data-media-delete data-id="{{ $item->id }}"
                style="position:absolute;right:0.4rem;top:0.4rem;border:none;background:#b42318;color:#fff;border-radius:4px;padding:0.15rem 0.4rem;cursor:pointer;">
                x
            </button>

            @if (!$trashed)
                <button type="button" data-media-move data-id="{{ $item->id }}"
                    style="position:absolute;left:0.4rem;top:0.4rem;border:none;background:#1d4ed8;color:#fff;border-radius:4px;padding:0.15rem 0.4rem;cursor:pointer;">
                    M
                </button>
            @endif

            @if ($item->isImage())
                <img src="{{ $item->thumbnail_url ?? $item->url }}" alt="{{ $item->alt_text }}"
                    style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px;">
            @else
                <div
                    style="width:100%;aspect-ratio:4/3;background:#f6f6f6;border-radius:6px;display:flex;align-items:center;justify-content:center;font-weight:600;">
                    {{ strtoupper($item->extension ?? 'FILE') }}
                </div>
            @endif

            <div style="margin-top:0.5rem;font-size:0.85rem;line-height:1.3;">
                <div style="font-weight:600;word-break:break-word;">{{ $item->file_name }}</div>
                <div style="color:#666;">{{ $item->type }} | {{ number_format(((int) $item->size) / 1024, 1) }} KB
                </div>
                @if ($item->directory)
                    <div style="color:#777;font-size:.75rem;">{{ $item->directory }}</div>
                @endif
            </div>
        </article>
    @empty
        <p style="grid-column:1/-1;color:#777;">No media found.</p>
    @endforelse
</div>

<div style="margin-top:1rem;">
    {{ $media->withQueryString()->links() }}
</div>

<script>
    (function() {
        if (window.__mediaGridDeleteHandlerBound) {
            return;
        }
        window.__mediaGridDeleteHandlerBound = true;

        document.addEventListener('click', async function(event) {
            const trigger = event.target.closest('[data-media-delete]');
            if (!trigger) {
                return;
            }

            const id = trigger.getAttribute('data-id');
            if (!id || !confirm('Delete this media item?')) {
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('{{ route('media-library.destroy', ['id' => '__id__']) }}'
                .replace('__id__', id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': token || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

            if (!response.ok) {
                alert('Could not delete media.');
                return;
            }

            window.location.reload();
        });

        document.addEventListener('click', async function(event) {
            const trigger = event.target.closest('[data-media-restore]');
            if (!trigger) {
                return;
            }

            const id = trigger.getAttribute('data-id');
            if (!id) {
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('{{ route('media-library.restore', ['id' => '__id__']) }}'
                .replace('__id__', id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

            if (!response.ok) {
                alert('Could not restore media.');
                return;
            }

            window.location.reload();
        });

        document.addEventListener('click', async function(event) {
            const trigger = event.target.closest('[data-media-move]');
            if (!trigger) {
                return;
            }

            const id = trigger.getAttribute('data-id');
            if (!id) {
                return;
            }

            const folder = prompt('Move to folder (empty for root):', '');
            if (folder === null) {
                return;
            }

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('{{ route('media-library.move', ['id' => '__id__']) }}'
                .replace('__id__', id), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token || '',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        folder
                    })
                });

            if (!response.ok) {
                alert('Could not move media.');
                return;
            }

            window.location.reload();
        });
    })();
</script>
