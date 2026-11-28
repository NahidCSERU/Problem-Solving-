@php
    $inputId = $inputId ?? 'attachments';
    $inputName = $inputName ?? 'attachments[]';
    $maxFiles = $maxFiles ?? 10;
    $maxSizeMb = $maxSizeMb ?? 5;
    $maxVideoSizeMb = $maxVideoSizeMb ?? 50;
    $allowPdf = $allowPdf ?? true;
    $allowVideo = $allowVideo ?? true;

    $accept = ['.jpg', '.jpeg', '.png', '.webp', '.gif'];

    if ($allowVideo) {
        $accept = array_merge($accept, ['.mp4', '.webm', '.ogv', '.mov']);
    }

    if ($allowPdf) {
        $accept[] = '.pdf';
    }

    $accept = implode(',', $accept);

    $hint = $hint ?? 'JPG, PNG, WebP, GIF'.($allowVideo ? ', MP4, WebM, OGG, MOV' : '')
        .($allowPdf ? ' or PDF' : '').'. Up to '.$maxFiles.' files, '.$maxSizeMb
        .' MB each'.($allowVideo ? ' (videos up to '.$maxVideoSizeMb.' MB)' : '').'.';
@endphp

<div class="uploader"
     data-uploader
     data-max-files="{{ $maxFiles }}"
     data-max-size-mb="{{ $maxSizeMb }}"
     data-max-video-size-mb="{{ $maxVideoSizeMb }}"
     data-allow-pdf="{{ $allowPdf ? '1' : '0' }}"
     data-allow-video="{{ $allowVideo ? '1' : '0' }}">
    <div class="upload-zone" data-upload-zone tabindex="0" role="button"
         aria-label="Choose images{{ $allowVideo ? ', videos' : '' }}{{ $allowPdf ? ' or PDF files' : '' }} to upload">
        <i class="bi bi-cloud-arrow-up upload-zone-icon" aria-hidden="true"></i>
        <div class="fw-semibold small">Drag &amp; drop files here</div>
        <div class="meta my-1">or</div>

        <label class="btn btn-sm btn-light border mb-0" for="{{ $inputId }}">
            <i class="bi bi-folder2-open me-1"></i>Browse files
        </label>

        <div class="form-text mb-0 mt-2">{{ $hint }}</div>

        <input type="file"
               id="{{ $inputId }}"
               name="{{ $inputName }}"
               accept="{{ $accept }}"
               class="visually-hidden"
               multiple
               data-upload-input>
    </div>

    <div class="upload-preview mt-3 d-none" data-upload-preview></div>

    <div class="upload-error text-danger small mt-2 d-none" data-upload-error role="alert"></div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-uploader]').forEach(function (root) {
                    var input = root.querySelector('[data-upload-input]');
                    var zone = root.querySelector('[data-upload-zone]');
                    var preview = root.querySelector('[data-upload-preview]');
                    var errorBox = root.querySelector('[data-upload-error]');

                    if (!input || !zone || !preview || !errorBox) {
                        return;
                    }

                    var maxFiles = parseInt(root.getAttribute('data-max-files') || '10', 10);
                    var maxSizeMb = parseInt(root.getAttribute('data-max-size-mb') || '5', 10);
                    var maxVideoSizeMb = parseInt(root.getAttribute('data-max-video-size-mb') || '50', 10);
                    var allowPdf = root.getAttribute('data-allow-pdf') === '1';
                    var allowVideo = root.getAttribute('data-allow-video') === '1';
                    var maxBytes = maxSizeMb * 1024 * 1024;
                    var maxVideoBytes = maxVideoSizeMb * 1024 * 1024;
                    var imageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    var videoTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
                    var imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
                    var videoExtensions = ['mp4', 'webm', 'ogv', 'ogg', 'mov'];
                    var selected = [];
                    var objectUrls = [];

                    // Rebuilding a file input from a DataTransfer is the only way to keep a
                    // curated list of files, but some browsers refuse the assignment and then
                    // submit nothing at all. Detect that up front and, when unsupported, leave
                    // the browser's own FileList untouched.
                    var canRebuildInput = (function () {
                        try {
                            var transfer = new DataTransfer();
                            transfer.items.add(new File(['x'], 'probe.txt', {type: 'text/plain'}));
                            var probe = document.createElement('input');
                            probe.type = 'file';
                            probe.multiple = true;
                            probe.files = transfer.files;

                            return probe.files.length === 1;
                        } catch (error) {
                            return false;
                        }
                    })();

                    function extensionOf(name) {
                        var dot = name.lastIndexOf('.');

                        return dot === -1 ? '' : name.slice(dot + 1).toLowerCase();
                    }

                    function formatSize(bytes) {
                        if (bytes >= 1048576) {
                            return (bytes / 1048576).toFixed(1) + ' MB';
                        }

                        if (bytes >= 1024) {
                            return Math.round(bytes / 1024) + ' KB';
                        }

                        return bytes + ' B';
                    }

                    function isVideo(file) {
                        return file.type.indexOf('video/') === 0;
                    }

                    function isAllowed(file) {
                        if (imageTypes.indexOf(file.type) !== -1) {
                            return true;
                        }

                        if (allowVideo && videoTypes.indexOf(file.type) !== -1) {
                            return true;
                        }

                        if (allowPdf && file.type === 'application/pdf') {
                            return true;
                        }

                        // Files from some operating systems arrive without a MIME type,
                        // so fall back to the extension and let the server validate it.
                        if (!file.type) {
                            var extension = extensionOf(file.name);

                            if (imageExtensions.indexOf(extension) !== -1) {
                                return true;
                            }

                            return allowVideo && videoExtensions.indexOf(extension) !== -1;
                        }

                        return false;
                    }

                    function showErrors(messages) {
                        var unique = messages.filter(function (message, index) {
                            return messages.indexOf(message) === index;
                        });

                        if (!unique.length) {
                            errorBox.textContent = '';
                            errorBox.classList.add('d-none');
                            return;
                        }

                        errorBox.textContent = unique.join(' ');
                        errorBox.classList.remove('d-none');
                    }

                    function syncInput() {
                        if (!canRebuildInput) {
                            return;
                        }

                        var transfer = new DataTransfer();

                        selected.forEach(function (file) {
                            transfer.items.add(file);
                        });

                        input.files = transfer.files;
                    }

                    function createVideoPreview(file) {
                        var url = URL.createObjectURL(file);
                        objectUrls.push(url);

                        var video = document.createElement('video');
                        video.src = url;
                        video.controls = true;
                        video.preload = 'metadata';
                        video.playsInline = true;
                        video.className = 'upload-item-video';

                        return video;
                    }

                    function renderPreview() {
                        // Detach the old nodes before revoking their blob URLs, so
                        // the browser never tries to reload a revoked preview.
                        preview.innerHTML = '';

                        objectUrls.forEach(function (url) {
                            URL.revokeObjectURL(url);
                        });
                        objectUrls = [];

                        if (!selected.length) {
                            preview.classList.add('d-none');
                            return;
                        }

                        preview.classList.remove('d-none');

                        selected.forEach(function (file, index) {
                            var item = document.createElement('div');
                            item.className = 'upload-item';

                            var thumb = document.createElement('div');
                            thumb.className = 'upload-item-thumb';

                            if (file.type.indexOf('image/') === 0) {
                                var url = URL.createObjectURL(file);
                                objectUrls.push(url);

                                var image = document.createElement('img');
                                image.src = url;
                                image.alt = file.name;
                                thumb.appendChild(image);
                            } else if (isVideo(file)) {
                                thumb.appendChild(createVideoPreview(file));
                            } else {
                                var icon = document.createElement('i');
                                icon.className = 'bi bi-file-earmark-pdf fs-3 text-danger';
                                icon.setAttribute('aria-hidden', 'true');
                                thumb.appendChild(icon);
                            }

                            var body = document.createElement('div');
                            body.className = 'upload-item-body';

                            var name = document.createElement('div');
                            name.className = 'upload-item-name';
                            name.textContent = file.name;
                            name.title = file.name;

                            var size = document.createElement('div');
                            size.className = 'upload-item-size';
                            size.textContent = formatSize(file.size);

                            body.appendChild(name);
                            body.appendChild(size);

                            var remove = document.createElement('button');
                            remove.type = 'button';
                            remove.className = 'upload-item-remove';
                            remove.title = 'Remove this file';
                            remove.setAttribute('aria-label', 'Remove ' + file.name);
                            remove.innerHTML = '<i class="bi bi-x-lg"></i>';
                            if (!canRebuildInput) {
                                remove.classList.add('d-none');
                            }

                            remove.addEventListener('click', function () {
                                selected.splice(index, 1);
                                syncInput();
                                renderPreview();
                            });

                            item.appendChild(thumb);
                            item.appendChild(body);
                            item.appendChild(remove);
                            preview.appendChild(item);
                        });
                    }

                    function addFiles(fileList) {
                        var messages = [];

                        Array.prototype.forEach.call(fileList, function (file) {
                            if (selected.length >= maxFiles) {
                                messages.push('You can upload at most ' + maxFiles + ' files at once.');
                                return;
                            }

                            if (!isAllowed(file)) {
                                messages.push(file.name + ' is not a supported file type.');
                                return;
                            }

                            if (isVideo(file) ? file.size > maxVideoBytes : file.size > maxBytes) {
                                var limit = isVideo(file) ? maxVideoSizeMb : maxSizeMb;
                                messages.push(file.name + ' is larger than ' + limit + ' MB.');
                                return;
                            }

                            var duplicate = selected.some(function (existing) {
                                return existing.name === file.name
                                    && existing.size === file.size
                                    && existing.lastModified === file.lastModified;
                            });

                            if (!duplicate) {
                                selected.push(file);
                            }
                        });

                        showErrors(messages);
                        syncInput();
                        renderPreview();
                    }

                    input.addEventListener('change', function () {
                        var chosen = Array.prototype.slice.call(input.files);

                        if (canRebuildInput) {
                            input.value = '';
                        }

                        addFiles(chosen);
                    });

                    zone.addEventListener('click', function (event) {
                        if (event.target === input || event.target.closest('label')) {
                            return;
                        }

                        input.click();
                    });

                    zone.addEventListener('keydown', function (event) {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            input.click();
                        }
                    });

                    ['dragenter', 'dragover'].forEach(function (eventName) {
                        zone.addEventListener(eventName, function (event) {
                            event.preventDefault();
                            zone.classList.add('is-dragover');
                        });
                    });

                    ['dragleave', 'dragend'].forEach(function (eventName) {
                        zone.addEventListener(eventName, function () {
                            zone.classList.remove('is-dragover');
                        });
                    });

                    zone.addEventListener('drop', function (event) {
                        event.preventDefault();
                        zone.classList.remove('is-dragover');
                        addFiles(event.dataTransfer.files);
                    });
                });
            });
        </script>
    @endpush
@endonce
