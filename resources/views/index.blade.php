<div class="media-library-page" style="padding: 1rem;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
        <h1 style="margin:0;">Media Library</h1>
        <button type="button" data-open-media-picker="ml-index-picker" class="btn btn-primary">Add Media</button>
    </div>

    <form method="GET" action="{{ route('media-library.index') }}"
        style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0.75rem;margin:1rem 0;">
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search media..."
            class="form-control">
        <select name="type_filter" class="form-control">
            <option value="">All Types</option>
            <option value="image" @selected(($filters['type_filter'] ?? null) === 'image')>Images</option>
            <option value="document" @selected(($filters['type_filter'] ?? null) === 'document')>Documents</option>
            <option value="audio" @selected(($filters['type_filter'] ?? null) === 'audio')>Audio</option>
            <option value="video" @selected(($filters['type_filter'] ?? null) === 'video')>Videos</option>
            <option value="file" @selected(($filters['type_filter'] ?? null) === 'file')>Files</option>
        </select>
        <select name="date_filter" class="form-control">
            <option value="">All Dates</option>
            <option value="today" @selected(($filters['date_filter'] ?? null) === 'today')>Today</option>
            <option value="week" @selected(($filters['date_filter'] ?? null) === 'week')>This week</option>
            <option value="month" @selected(($filters['date_filter'] ?? null) === 'month')>This month</option>
            <option value="year" @selected(($filters['date_filter'] ?? null) === 'year')>This year</option>
        </select>
        <input type="text" name="folder_filter" value="{{ $filters['folder_filter'] ?? '' }}" placeholder="Folder"
            class="form-control">
        <input type="text" name="collection" value="{{ $filters['collection'] ?? '' }}" placeholder="Collection"
            class="form-control">
        <label style="display:flex;align-items:center;gap:.35rem;">
            <input type="checkbox" name="trashed" value="1" {{ !empty($filters['trashed']) ? 'checked' : '' }}>
            Trashed
        </label>
        <button type="submit" class="btn btn-secondary">Filter</button>
    </form>

    @if (!empty($currentFolder))
        <p style="margin:.3rem 0 1rem;color:#555;">Current folder: {{ $currentFolder }}</p>
    @endif

    <div id="media-library-grid-container">
        @include('media-library::partials.media-grid', [
            'media' => $media,
            'folders' => $folders ?? [],
            'currentFolder' => $currentFolder ?? '',
            'trashed' => $trashed ?? false,
        ])
    </div>

    <x-media-picker modalId="ml-index-picker" title="Select or Upload Media" :allowMultiple="false" :allowUpload="true"
        :allowView="true" />
</div>
