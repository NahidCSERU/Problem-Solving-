@php
    $attachments = collect($attachments ?? []);
    $modalId = $modalId ?? 'mediaGalleryModal';
    $canDelete = $canDelete ?? false;
    $deleteUrl = $deleteUrl ?? null;
    $hasImages = $attachments->contains(fn ($attachment) => $attachment->isImage());
@endphp

@if ($attachments->isNotEmpty())
    <div class="media-gallery">
        @foreach ($attachments as $attachment)
            @php
                $isVideo = method_exists($attachment, 'isVideo') && $attachment->isVideo();
                $isImage = $attachment->isImage();
                $streamUrl = $attachment->streamUrl();
            @endphp

            <figure class="media-tile">
                @if ($isVideo)
                    <video class="media-video" controls preload="metadata" playsinline src="{{ $streamUrl }}">
                        <a href="{{ $streamUrl }}" target="_blank" rel="noopener noreferrer">
                            Open the video in a new tab
                        </a>
                    </video>
                @elseif ($isImage)
                    <button type="button"
                            class="media-image-btn"
                            data-media-zoom
                            data-media-target="#{{ $modalId }}"
                            data-media-src="{{ $streamUrl }}"
                            data-media-title="{{ $attachment->original_name }}"
                            aria-label="View {{ $attachment->original_name }} at full size">
                        <img src="{{ $streamUrl }}" alt="{{ $attachment->original_name }}" loading="lazy">
                        <span class="media-image-hint"><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i></span>
                    </button>
                @else
                    <a href="{{ $streamUrl }}" target="_blank" rel="noopener noreferrer" class="media-file">
                        <i class="bi {{ $attachment->icon() }}" aria-hidden="true"></i>
                        <span class="text-truncate">{{ $attachment->original_name }}</span>
                    </a>
                @endif

                <figcaption class="media-caption">
                    <span class="text-truncate" title="{{ $attachment->original_name }}">
                        <i class="bi {{ $attachment->icon() }} me-1" aria-hidden="true"></i>{{ $attachment->original_name }}
                    </span>

                    <span class="media-meta">
                        {{ $attachment->humanSize() }}

                        @if ($attachment->relationLoaded('uploader') && $attachment->uploader)
                            &middot; {{ $attachment->uploader->name }}
                        @endif

                        <a href="{{ $streamUrl }}" target="_blank" rel="noopener noreferrer"
                           class="text-secondary" title="Open in a new tab"
                           aria-label="Open {{ $attachment->original_name }} in a new tab">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                        </a>

                        @if ($canDelete && $deleteUrl)
                            <form action="{{ $deleteUrl($attachment) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Delete this attachment? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm p-0 align-baseline text-danger"
                                        title="Delete attachment"
                                        aria-label="Delete {{ $attachment->original_name }}">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        @endif
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>

    @if ($hasImages)
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1"
             aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6 text-truncate" id="{{ $modalId }}Label">Attachment</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body bg-dark p-2 p-lg-3">
                        <img src="" alt="" class="modal-full-image" data-media-modal-image>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <span class="text-muted small">Full size image</span>
                        <a href="#" target="_blank" rel="noopener noreferrer"
                           class="btn btn-sm btn-outline-secondary" data-media-modal-link>
                            <i class="bi bi-box-arrow-up-right me-1"></i>Open original in new tab
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @once
        @push('scripts')
            <script>
                document.addEventListener('click', function (event) {
                    var trigger = event.target.closest('[data-media-zoom]');

                    if (!trigger) {
                        return;
                    }

                    var modalElement = document.querySelector(trigger.getAttribute('data-media-target'));

                    if (!modalElement || typeof bootstrap === 'undefined') {
                        return;
                    }

                    var image = modalElement.querySelector('[data-media-modal-image]');
                    var link = modalElement.querySelector('[data-media-modal-link]');
                    var title = modalElement.querySelector('.modal-title');
                    var src = trigger.getAttribute('data-media-src');
                    var name = trigger.getAttribute('data-media-title') || 'Attachment';

                    image.setAttribute('src', src);
                    image.setAttribute('alt', name);
                    link.setAttribute('href', src);

                    if (title) {
                        title.textContent = name;
                    }

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            </script>
        @endpush
    @endonce
@endif
