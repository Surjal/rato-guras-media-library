<div id="{{ $modalId }}" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;">
    <div
        style="background:#fff;width:min(960px,95vw);height:min(88vh,760px);margin:4vh auto;border-radius:12px;display:flex;flex-direction:column;padding:1rem;overflow:hidden;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;">
            <h3 style="margin:0;">{{ $title }}</h3>
            <button type="button" data-close-media-picker="{{ $modalId }}"
                style="border:none;background:transparent;font-size:1.5rem;line-height:1;cursor:pointer;">x</button>
        </div>

        <div style="display:flex;gap:0.5rem;margin:0.8rem 0;flex-wrap:wrap;">
            <input type="text" id="{{ $modalId }}-search" placeholder="Search..."
                style="flex:1;min-width:180px;">
            <input type="text" id="{{ $modalId }}-directory" placeholder="Folder" value="{{ $directory }}">
            <input type="text" id="{{ $modalId }}-collection" placeholder="Collection"
                value="{{ $collection }}">
            <button type="button" id="{{ $modalId }}-search-btn">Search</button>
        </div>

        <div id="{{ $modalId }}-folder-bar"
            style="display:flex;gap:.4rem;align-items:center;margin-bottom:.6rem;flex-wrap:wrap;"></div>

        <div id="{{ $modalId }}-grid"
            style="flex:1;overflow:auto;border:1px solid #ddd;border-radius:8px;padding:0.75rem;"></div>

        @if ($allowUpload)
            <div
                style="margin-top:0.8rem;border-top:1px solid #eee;padding-top:0.8rem;display:grid;grid-template-columns:1fr auto;gap:0.5rem;align-items:end;">
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0.5rem;">
                    <input type="file" id="{{ $modalId }}-file" {{ $allowMultiple ? 'multiple' : '' }}
                        accept="{{ $acceptedTypes }}">
                    <input type="text" id="{{ $modalId }}-upload-directory" placeholder="Folder"
                        value="{{ $directory }}">
                    <input type="text" id="{{ $modalId }}-upload-collection" placeholder="Collection"
                        value="{{ $collection }}">
                </div>
                <button type="button" id="{{ $modalId }}-upload-btn">Upload</button>
            </div>

            <div style="margin-top:0.5rem;display:grid;grid-template-columns:1fr auto;gap:0.5rem;align-items:end;">
                <input type="text" id="{{ $modalId }}-new-folder" placeholder="Create folder name">
                <button type="button" id="{{ $modalId }}-create-folder-btn">Create Folder</button>
            </div>

            <div style="margin-top:0.5rem;display:grid;grid-template-columns:1fr auto;gap:0.5rem;align-items:end;">
                <input type="url" id="{{ $modalId }}-url" placeholder="https://example.com/file.jpg">
                <button type="button" id="{{ $modalId }}-url-btn">Download URL</button>
            </div>
        @endif
    </div>
</div>

<script>
    (function() {
        const modalId = @json($modalId);
        const allowMultiple = {{ $allowMultiple ? 'true' : 'false' }};
        const triggerSelector = @json($triggerSelector);
        const inputTarget = @json($inputTarget);
        const onSelectName = @json($onSelect);

        const modal = document.getElementById(modalId);
        if (!modal) return;

        let selected = allowMultiple ? [] : null;
        let currentFolder = document.getElementById(modalId + '-directory')?.value || '';

        const routeIndex = @json(route('media-library.picker'));
        const routeUpload = @json(route('media-library.upload'));
        const routeCreateFolder = @json(route('media-library.folder.create'));
        const routeUploadFromUrl = @json(route('media-library.upload-from-url'));

        function token() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        }

        function openPicker() {
            modal.style.display = 'block';
            loadGrid();
        }

        function closePicker() {
            modal.style.display = 'none';
        }

        async function loadGrid() {
            const search = document.getElementById(modalId + '-search').value || '';
            const directoryInput = document.getElementById(modalId + '-directory');
            const directory = (directoryInput?.value || currentFolder || '').trim();
            const collection = document.getElementById(modalId + '-collection').value || '';

            const url = new URL(routeIndex, window.location.origin);
            url.searchParams.set('picker', '1');
            if (search) url.searchParams.set('search', search);
            if (directory) {
                url.searchParams.set('folder_filter', directory);
                currentFolder = directory;
            }
            if (collection) url.searchParams.set('collection', collection);

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json'
                }
            });
            const payload = await response.json();

            const container = document.getElementById(modalId + '-grid');
            container.innerHTML = '';

            renderFolderBar(payload.folders || [], payload.current_folder || currentFolder || '');

            (payload.medias || []).forEach((item) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.dataset.id = item.id;
                card.dataset.url = item.url || '';
                card.style.cssText =
                    'display:inline-flex;flex-direction:column;align-items:center;width:140px;border:1px solid #ddd;border-radius:8px;padding:.5rem;margin:.25rem;background:#fff;';

                if ((item.type || '') === 'image') {
                    card.innerHTML = '<img src="' + (item.thumbnail_url || item.url || '') +
                        '" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px;"><span style="margin-top:.4rem;font-size:.8rem;word-break:break-word;">' +
                        (item.file_name || 'media') + '</span>';
                } else {
                    card.innerHTML =
                        '<div style="width:100%;aspect-ratio:4/3;background:#f2f2f2;border-radius:6px;display:flex;align-items:center;justify-content:center;font-weight:700;">' +
                        ((item.extension || 'file').toUpperCase()) +
                        '</div><span style="margin-top:.4rem;font-size:.8rem;word-break:break-word;">' +
                        (item.file_name || 'media') + '</span>';
                }

                card.addEventListener('click', () => {
                    if (allowMultiple) {
                        const idNum = Number(item.id);
                        if (selected.includes(idNum)) {
                            selected = selected.filter((x) => x !== idNum);
                            card.style.outline = '';
                        } else {
                            selected.push(idNum);
                            card.style.outline = '2px solid #2563eb';
                        }
                    } else {
                        selected = Number(item.id);
                        if (inputTarget) {
                            const input = document.querySelector(inputTarget);
                            if (input) input.value = String(item.id);
                        }

                        if (onSelectName && typeof window[onSelectName] === 'function') {
                            window[onSelectName](selected, {
                                modalId
                            });
                        }
                        closePicker();
                    }
                });

                container.appendChild(card);
            });

            if ((payload.medias || []).length === 0 && (payload.folders || []).length === 0) {
                const empty = document.createElement('div');
                empty.style.cssText = 'padding:1rem;color:#666;';
                empty.textContent = 'No media found.';
                container.appendChild(empty);
            }
        }

        function renderFolderBar(folders, folderPath) {
            const bar = document.getElementById(modalId + '-folder-bar');
            if (!bar) {
                return;
            }

            bar.innerHTML = '';

            const pathLabel = document.createElement('span');
            pathLabel.style.cssText = 'font-size:.85rem;color:#555;';
            pathLabel.textContent = folderPath ? ('Current folder: ' + folderPath) : 'Current folder: root';
            bar.appendChild(pathLabel);

            if (folderPath) {
                const parent = folderPath.includes('/') ? folderPath.split('/').slice(0, -1).join('/') : '';
                const backBtn = document.createElement('button');
                backBtn.type = 'button';
                backBtn.textContent = '.. Back';
                backBtn.style.cssText =
                    'padding:.2rem .45rem;border:1px solid #ccc;border-radius:4px;background:#fff;';
                backBtn.addEventListener('click', () => {
                    currentFolder = parent;
                    const input = document.getElementById(modalId + '-directory');
                    if (input) input.value = parent;
                    loadGrid();
                });
                bar.appendChild(backBtn);
            }

            (folders || []).forEach((folder) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = folder.name || folder.path;
                button.style.cssText =
                    'padding:.2rem .45rem;border:1px dashed #94a3b8;border-radius:4px;background:#f8fafc;';
                button.addEventListener('click', () => {
                    currentFolder = folder.path || '';
                    const input = document.getElementById(modalId + '-directory');
                    if (input) input.value = currentFolder;
                    const uploadInput = document.getElementById(modalId + '-upload-directory');
                    if (uploadInput) uploadInput.value = currentFolder;
                    loadGrid();
                });
                bar.appendChild(button);
            });
        }

        async function uploadFile() {
            const input = document.getElementById(modalId + '-file');
            if (!input || !input.files || input.files.length === 0) {
                return;
            }

            const directory = document.getElementById(modalId + '-upload-directory').value || '';
            const collection = document.getElementById(modalId + '-upload-collection').value || '';

            for (const file of input.files) {
                const formData = new FormData();
                formData.append('file', file);
                if (directory) formData.append('folder', directory);
                if (collection) formData.append('collection', collection);

                await fetch(routeUpload, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token(),
                        Accept: 'application/json',
                    },
                    body: formData,
                });
            }

            input.value = '';
            await loadGrid();
        }

        async function uploadFromUrl() {
            const urlInput = document.getElementById(modalId + '-url');
            const directory = document.getElementById(modalId + '-upload-directory').value || '';
            const collection = document.getElementById(modalId + '-upload-collection').value || '';

            if (!urlInput || !urlInput.value) {
                return;
            }

            const response = await fetch(routeUploadFromUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    url: urlInput.value,
                    folder: directory || null,
                    collection: collection || null,
                }),
            });

            if (response.ok) {
                urlInput.value = '';
                await loadGrid();
            }
        }

        async function createFolder() {
            const input = document.getElementById(modalId + '-new-folder');
            const value = (input?.value || '').trim();
            if (!value) {
                return;
            }

            const response = await fetch(routeCreateFolder, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token(),
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    folder: value
                }),
            });

            if (response.ok) {
                input.value = '';
                await loadGrid();
            }
        }

        document.addEventListener('click', (event) => {
            const openEl = event.target.closest('[data-open-media-picker="' + modalId + '"]');
            if (openEl) {
                openPicker();
            }

            const closeEl = event.target.closest('[data-close-media-picker="' + modalId + '"]');
            if (closeEl) {
                closePicker();
            }
        });

        if (triggerSelector) {
            document.addEventListener('click', (event) => {
                if (event.target.closest(triggerSelector)) {
                    openPicker();
                }
            });
        }

        const searchBtn = document.getElementById(modalId + '-search-btn');
        if (searchBtn) searchBtn.addEventListener('click', loadGrid);

        const uploadBtn = document.getElementById(modalId + '-upload-btn');
        if (uploadBtn) uploadBtn.addEventListener('click', uploadFile);

        const createFolderBtn = document.getElementById(modalId + '-create-folder-btn');
        if (createFolderBtn) createFolderBtn.addEventListener('click', createFolder);

        const urlBtn = document.getElementById(modalId + '-url-btn');
        if (urlBtn) urlBtn.addEventListener('click', uploadFromUrl);

        window.MediaPickerClass = window.MediaPickerClass || function(id, options) {
            const targetModal = document.getElementById(id);
            if (!targetModal) return;

            if (options && options.triggerSelector) {
                document.addEventListener('click', (event) => {
                    if (event.target.closest(options.triggerSelector)) {
                        targetModal.style.display = 'block';
                    }
                });
            }
        };
    })();
</script>
