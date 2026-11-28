<div class="media-progress-overlay d-none" data-media-progress-overlay>
    <div class="media-progress-card" role="status" aria-live="polite">
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="spinner-border spinner-border-sm text-primary" aria-hidden="true"></span>
            <strong class="small" data-progress-title>Uploading media&hellip;</strong>
        </div>

        <div class="progress media-progress-track" role="progressbar"
             aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-progress-track>
            <div class="progress-bar progress-bar-striped" data-progress-bar style="width: 0%"></div>
        </div>

        <p class="text-muted small mb-0 mt-2" data-progress-hint>
            Files over {{ (int) round(config('media.min_size') / 1048576) }} MB are compressed after upload.
            This can take a minute for large videos, so keep this tab open.
        </p>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var overlay = document.querySelector('[data-media-progress-overlay]');

                if (!overlay) {
                    return;
                }

                var title = overlay.querySelector('[data-progress-title]');
                var hint = overlay.querySelector('[data-progress-hint]');
                var track = overlay.querySelector('[data-progress-track]');
                var bar = overlay.querySelector('[data-progress-bar]');
                var form = null;

                function show(text, percent, indeterminate) {
                    overlay.classList.remove('d-none');
                    title.textContent = text;
                    track.setAttribute('aria-valuenow', indeterminate ? '0' : String(percent));
                    bar.classList.toggle('progress-bar-animated', indeterminate);
                    bar.style.width = indeterminate ? '100%' : percent + '%';
                }

                function hide() {
                    overlay.classList.add('d-none');
                }

                function showErrors(errors) {
                    var messages = [];

                    Object.keys(errors || {}).forEach(function (key) {
                        [].concat(errors[key]).forEach(function (message) {
                            messages.push(message);
                        });
                    });

                    if (!messages.length) {
                        messages.push('The upload failed. Please try again.');
                    }

                    var alert = form.querySelector('[data-form-errors]');

                    if (!alert) {
                        alert = document.createElement('div');
                        alert.className = 'alert alert-danger';
                        alert.setAttribute('data-form-errors', '');
                        form.insertBefore(alert, form.firstChild);
                    }

                    alert.textContent = '';

                    var heading = document.createElement('div');
                    heading.className = 'fw-semibold mb-1';
                    heading.textContent = 'Please fix the following:';

                    var list = document.createElement('ul');
                    list.className = 'mb-0 small';

                    messages.forEach(function (message) {
                        var item = document.createElement('li');
                        item.textContent = message;
                        list.appendChild(item);
                    });

                    alert.appendChild(heading);
                    alert.appendChild(list);
                    alert.scrollIntoView({behavior: 'smooth', block: 'center'});
                }

                function filesIn(target) {
                    return Array.prototype.slice.call(target.querySelectorAll('input[type="file"]'))
                        .reduce(function (all, input) {
                            return all.concat(Array.prototype.slice.call(input.files));
                        }, []);
                }

                function send(files) {
                    var threshold = parseInt(form.getAttribute('data-compress-min-bytes') || '0', 10);
                    var compressEnabled = form.getAttribute('data-compress-enabled') !== '0';
                    var willCompress = compressEnabled && files.some(function (file) {
                        return file.size > threshold;
                    });

                    var request = new XMLHttpRequest();
                    request.open('POST', form.action, true);
                    request.setRequestHeader('Accept', 'application/json');
                    request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    show('Uploading media…', 0, false);

                    request.upload.addEventListener('progress', function (event) {
                        if (!event.lengthComputable) {
                            return;
                        }

                        var percent = Math.min(100, Math.round((event.loaded / event.total) * 100));

                        if (percent < 100) {
                            show('Uploading media… ' + percent + '%', percent, false);
                        }
                    });

                    request.upload.addEventListener('load', function () {
                        if (willCompress) {
                            show('Compressing media…', 100, true);
                            hint.textContent = 'Large files are being re-encoded. This can take a minute, so keep this tab open.';
                        } else {
                            show('Saving…', 100, true);
                        }
                    });

                    request.addEventListener('load', function () {
                        form.removeAttribute('data-submitting');

                        var payload = null;

                        try {
                            payload = JSON.parse(request.responseText);
                        } catch (error) {
                            payload = null;
                        }

                        if (request.status >= 200 && request.status < 300) {
                            show('Saved', 100, false);
                            window.location.assign(payload && payload.redirect ? payload.redirect : request.responseURL);

                            return;
                        }

                        hide();

                        if (request.status === 422 && payload && payload.errors) {
                            showErrors(payload.errors);

                            return;
                        }

                        showErrors({form: [payload && payload.message ? payload.message : 'The upload failed (' + request.status + '). Please try again.']});
                    });

                    request.addEventListener('error', function () {
                        form.removeAttribute('data-submitting');
                        hide();
                        showErrors({form: ['The upload was interrupted. Check your connection and try again.']});
                    });

                    request.send(new FormData(form));
                }

                document.querySelectorAll('form[data-media-progress]').forEach(function (candidate) {
                    candidate.addEventListener('submit', function (event) {
                        if (candidate.getAttribute('data-submitting') === '1') {
                            event.preventDefault();

                            return;
                        }

                        var files = filesIn(candidate);

                        if (!files.length || typeof XMLHttpRequest === 'undefined' || typeof FormData === 'undefined') {
                            return;
                        }

                        event.preventDefault();
                        form = candidate;
                        candidate.setAttribute('data-submitting', '1');

                        // Let the rich text editors copy their HTML into the textareas first.
                        setTimeout(function () {
                            send(files);
                        }, 0);
                    });
                });

                window.addEventListener('pageshow', function () {
                    hide();
                    document.querySelectorAll('form[data-submitting]').forEach(function (candidate) {
                        candidate.removeAttribute('data-submitting');
                    });
                });
            });
        </script>
    @endpush
@endonce
