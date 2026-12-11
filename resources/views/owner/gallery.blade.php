@extends('layouts.dashboard')
@section('title', __('nav.camp_gallery'))

@section('content')
    @php
        $remainingSlots = max(0, 20 - $campsite->images->count());
        $maxBatch = min(12, $remainingSlots);
    @endphp

    <div class="card card-pad" style="max-width:960px;">
        <div class="flex-between wrap">
            <div>
                <div class="eyebrow">{{ __('owner.gallery_eyebrow') }}</div>
                <h3 class="mb-0">{{ __('owner.gallery_title') }}</h3>
                <p class="text-muted mb-0" style="font-size:13px;">{{ __('owner.gallery_hint') }}</p>
            </div>
            <span class="badge badge-gold">{{ $campsite->images->count() }} / 20</span>
        </div>

        <form method="POST" action="{{ route('owner.campsite.images.store') }}" enctype="multipart/form-data" class="mt-3" id="gallery-upload-form">
            @csrf
            <input type="file" id="gallery-file-input" name="images[]" accept="image/jpeg,image/png,image/webp" multiple hidden>

            <div class="gallery-dropzone" id="gallery-dropzone" tabindex="0" role="button" aria-label="{{ __('owner.gallery_drop_title') }}">
                <div class="gallery-dropzone-icon">@include('partials.icon', ['name' => 'image'])</div>
                <div class="gallery-dropzone-title">{{ __('owner.gallery_drop_title') }}</div>
                <div class="gallery-dropzone-sub">{{ __('owner.gallery_drop_sub') }}</div>
                <div class="error" style="margin-top:4px;">{{ __('owner.gallery_upload_hint') }}</div>
            </div>

            <div id="gallery-drop-notice" class="flash flash-warning mt-2" style="display:none;background:#fff4e2;color:#8a6416;border-color:#f6dfae;"></div>

            <div class="gallery-stage" id="gallery-staging" hidden>
                <div class="flex-between wrap" style="gap:12px;">
                    <div>
                        <strong id="gallery-stage-count">0</strong> ·
                        <span class="text-muted" style="font-size:13px;">{{ __('owner.gallery_selected') }}</span>
                    </div>
                    <div class="flex wrap" style="gap:8px;">
                        <button type="button" class="btn btn-ghost btn-sm" id="gallery-clear-btn">{{ __('owner.gallery_clear_all') }}</button>
                        <button type="submit" class="btn btn-gold btn-sm" id="gallery-submit-btn">{{ __('owner.gallery_upload_button') }}</button>
                    </div>
                </div>
                <div class="gallery-stage-grid" id="gallery-stage-grid"></div>
            </div>
        </form>

        @if ($campsite->images->isNotEmpty())
            @php $hasExplicitMain = $campsite->images->contains('is_main', true); @endphp
            <div class="gallery-grid mt-3">
                @foreach ($campsite->images as $image)
                    @php $isMain = $image->is_main || (! $hasExplicitMain && $loop->first); @endphp
                    <div class="gallery-item {{ $isMain ? 'is-main' : '' }}">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt ?: $campsite->name }}" loading="lazy">
                        <div class="gallery-top-left">
                            @if ($isMain)
                                <span class="badge badge-gold gallery-main-badge">★ {{ __('owner.gallery_main_badge') }}</span>
                            @else
                                <form method="POST" action="{{ route('owner.campsite.images.main', $image) }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm gallery-main-btn" title="{{ __('owner.gallery_set_main') }}">★ {{ __('owner.gallery_set_main') }}</button>
                                </form>
                            @endif
                        </div>
                        <div class="gallery-caption">{{ $image->caption ?: $image->alt }}</div>
                        <form method="POST" action="{{ route('owner.campsite.images.destroy', $image) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')" class="gallery-remove">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" title="{{ __('common.delete') }}">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <div class="map-empty mt-3" style="border-radius:var(--radius-sm);">
                <div style="font-size:32px;">▧</div>
                <p class="mb-0">{{ __('owner.gallery_empty') }}</p>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('gallery-upload-form');
    const dropzone = document.getElementById('gallery-dropzone');
    const fileInput = document.getElementById('gallery-file-input');
    const staging = document.getElementById('gallery-staging');
    const stageGrid = document.getElementById('gallery-stage-grid');
    const stageCount = document.getElementById('gallery-stage-count');
    const clearBtn = document.getElementById('gallery-clear-btn');
    const notice = document.getElementById('gallery-drop-notice');

    if (!form || !dropzone || !fileInput) return;

    const maxBatch = {{ $maxBatch }};
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const captionPlaceholder = @json(__('owner.gallery_caption_hint'));
    const removeLabel = @json(__('owner.gallery_remove_file'));
    const limitMessage = @json(__('owner.gallery_batch_limit', ['max' => $maxBatch]));
    const fullMessage = @json(__('owner.gallery_limit'));

    let stagedFiles = [];
    let objectUrls = [];

    function showNotice(message) {
        if (!message) {
            notice.style.display = 'none';
            notice.textContent = '';
            return;
        }
        notice.textContent = message;
        notice.style.display = 'block';
    }

    function formatBytes(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    function syncFileInput() {
        const dt = new DataTransfer();
        stagedFiles.forEach((item) => dt.items.add(item.file));
        fileInput.files = dt.files;
    }

    function renderStage() {
        objectUrls.forEach((url) => URL.revokeObjectURL(url));
        objectUrls = [];
        stageGrid.innerHTML = '';

        staging.hidden = stagedFiles.length === 0;
        stageCount.textContent = `${stagedFiles.length}`;

        stagedFiles.forEach((item, index) => {
            const url = URL.createObjectURL(item.file);
            objectUrls.push(url);

            const card = document.createElement('div');
            card.className = 'gallery-stage-item';

            const thumb = document.createElement('div');
            thumb.className = 'gallery-stage-thumb';

            const img = document.createElement('img');
            img.src = url;
            img.alt = item.file.name;

            const removeWrap = document.createElement('div');
            removeWrap.className = 'gallery-remove';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn btn-danger btn-sm';
            removeBtn.title = removeLabel;
            removeBtn.textContent = '×';
            removeBtn.addEventListener('click', () => {
                stagedFiles.splice(index, 1);
                showNotice('');
                syncFileInput();
                renderStage();
            });

            removeWrap.appendChild(removeBtn);
            thumb.appendChild(img);
            thumb.appendChild(removeWrap);

            const body = document.createElement('div');
            body.className = 'gallery-stage-body';

            const meta = document.createElement('div');
            meta.className = 'gallery-stage-meta';
            meta.textContent = `${item.file.name} (${formatBytes(item.file.size)})`;

            const captionInput = document.createElement('input');
            captionInput.type = 'text';
            captionInput.name = `captions[${index}]`;
            captionInput.className = 'input';
            captionInput.maxLength = 120;
            captionInput.placeholder = captionPlaceholder;
            captionInput.value = item.caption;
            captionInput.addEventListener('input', (e) => {
                item.caption = e.target.value;
            });

            body.appendChild(meta);
            body.appendChild(captionInput);

            card.appendChild(thumb);
            card.appendChild(body);
            stageGrid.appendChild(card);
        });
    }

    function addFiles(fileList) {
        if (maxBatch <= 0) {
            showNotice(fullMessage);
            return;
        }

        let warnedLimit = false;
        showNotice('');

        Array.from(fileList).forEach((file) => {
            const isValidImage = allowedTypes.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
            if (!isValidImage) return;

            if (stagedFiles.length >= maxBatch) {
                warnedLimit = true;
                return;
            }

            const duplicate = stagedFiles.some(
                (existing) => existing.file.name === file.name && existing.file.size === file.size && existing.file.lastModified === file.lastModified
            );
            if (!duplicate) {
                stagedFiles.push({ file, caption: '' });
            }
        });

        if (warnedLimit) {
            showNotice(limitMessage);
        }

        syncFileInput();
        renderStage();
    }

    dropzone.addEventListener('click', () => fileInput.click());
    dropzone.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            fileInput.click();
        }
    });

    ['dragenter', 'dragover'].forEach((evt) => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'dragend'].forEach((evt) => {
        dropzone.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('is-dragover');
        });
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('is-dragover');
        if (e.dataTransfer?.files?.length) {
            addFiles(e.dataTransfer.files);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files?.length) {
            addFiles(e.target.files);
        }
    });

    clearBtn?.addEventListener('click', () => {
        stagedFiles = [];
        fileInput.value = '';
        showNotice('');
        renderStage();
    });

    form.addEventListener('submit', (e) => {
        if (stagedFiles.length === 0) {
            e.preventDefault();
            return;
        }
        syncFileInput();
    });
})();
</script>
@endpush
