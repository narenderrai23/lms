{{--
    Magic-link login modal + handler.

    @include this once on any backend list whose rows render the magic-link
    button (action_column with ->with('magicLinkType', '<panel>')). Clicking a
    `.magic-link-btn` POSTs to its data-generate-url, then shows the returned
    signed URL here for the admin to copy / share. A `.magic-link-login-btn`
    instead opens the signed link straight away in a new tab (one-click login).

    NOTE: this partial is itself @included from inside the page's
    @push('after-scripts') block, so we must NOT open another @push here (a
    nested push to the same stack reorders the <script> ahead of the markup).
    The inline <script> below therefore runs on DOMContentLoaded so the modal
    DOM is guaranteed to exist regardless of emission order.
--}}
@once
    <div class="modal fade" id="magicLinkModal" tabindex="-1" aria-labelledby="magicLinkModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="magicLinkModalLabel">
                        <i class="ti ti-link me-1"></i>{{ __('Magic link login') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2 text-muted" id="magicLinkIntro">{{ __('Share this one-time login link with the user.') }}</p>

                    <div class="input-group">
                        <input type="text" readonly class="form-control" id="magicLinkUrl" value="" aria-label="{{ __('Magic link URL') }}">
                        <button class="btn btn-primary" type="button" id="magicLinkCopyBtn">
                            <i class="ti ti-copy me-1"></i>{{ __('Copy') }}
                        </button>
                    </div>

                    <small class="text-warning d-block mt-2" id="magicLinkExpiry"></small>

                    <div class="alert alert-danger d-none mt-3 mb-0" id="magicLinkError"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            function initMagicLink() {
                var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                var modalEl   = document.getElementById('magicLinkModal');
                var urlInput  = document.getElementById('magicLinkUrl');
                var intro     = document.getElementById('magicLinkIntro');
                var expiry    = document.getElementById('magicLinkExpiry');
                var errorBox  = document.getElementById('magicLinkError');
                var copyBtn   = document.getElementById('magicLinkCopyBtn');
                var modal     = (modalEl && window.bootstrap) ? new bootstrap.Modal(modalEl) : null;

                if (!modal) {
                    console.error('[magic-link] modal element or bootstrap unavailable');
                    return;
                }

                function showError(msg) {
                    errorBox.textContent = msg;
                    errorBox.classList.remove('d-none');
                }

                function mint(btn) {
                    return fetch(btn.dataset.generateUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    }).then(function (res) {
                        if (!res.ok) throw new Error('{{ __('Could not generate the login link.') }}');
                        return res.json();
                    });
                }

                // Copy-link flow: show the modal with the generated URL.
                document.addEventListener('click', function (e) {
                    var btn = e.target.closest('.magic-link-btn');
                    if (!btn) return;

                    e.preventDefault();

                    urlInput.value = '';
                    expiry.textContent = '';
                    errorBox.classList.add('d-none');
                    intro.textContent = '{{ __('Generating link…') }}';
                    modal.show();

                    var original = btn.innerHTML;
                    btn.disabled = true;

                    mint(btn)
                        .then(function (data) {
                            intro.textContent = (data.label || '') + ' · ' + (data.name || '');
                            urlInput.value = data.url;
                            expiry.textContent = '{{ __('This link expires in') }} ' + (data.expires_in || '');
                        })
                        .catch(function (err) {
                            intro.textContent = '';
                            showError(err.message);
                        })
                        .finally(function () {
                            btn.disabled = false;
                            btn.innerHTML = original;
                        });
                });

                // One-click login: mint the link and open it straight in a new tab.
                // The tab is opened synchronously on click (then redirected once the
                // link is ready) so it isn't blocked as a popup.
                document.addEventListener('click', function (e) {
                    var btn = e.target.closest('.magic-link-login-btn');
                    if (!btn) return;

                    e.preventDefault();

                    var win = window.open('', '_blank');

                    var original = btn.innerHTML;
                    btn.disabled = true;

                    mint(btn)
                        .then(function (data) {
                            if (win) {
                                win.location = data.url;
                            } else {
                                // Popup blocked — navigate the current tab instead.
                                window.location = data.url;
                            }
                        })
                        .catch(function (err) {
                            if (win) win.close();
                            showError(err.message);
                            modal.show();
                        })
                        .finally(function () {
                            btn.disabled = false;
                            btn.innerHTML = original;
                        });
                });

                copyBtn.addEventListener('click', function () {
                    if (!urlInput.value) return;
                    urlInput.select();
                    urlInput.setSelectionRange(0, 99999);

                    var done = function () {
                        copyBtn.innerHTML = '<i class="ti ti-check me-1"></i>{{ __('Copied') }}';
                        setTimeout(function () {
                            copyBtn.innerHTML = '<i class="ti ti-copy me-1"></i>{{ __('Copy') }}';
                        }, 1500);
                    };

                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(urlInput.value).then(done, function () {
                            document.execCommand('copy');
                            done();
                        });
                    } else {
                        document.execCommand('copy');
                        done();
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMagicLink);
            } else {
                initMagicLink();
            }
        })();
    </script>
@endonce
