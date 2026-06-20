@push("after-scripts")
    <script>
        // Live preview for any <input type="file"> carrying the .has-preview class.
        // Images render as a thumbnail; other files (e.g. PDFs) show a named chip.
        // Delegated, so it also covers inputs added to the DOM later.
        document.addEventListener('change', function (e) {
            const input = e.target;
            if (! (input instanceof HTMLInputElement) || input.type !== 'file' || ! input.classList.contains('has-preview')) {
                return;
            }

            const host = input.closest('.form-group') || input.parentElement;
            let preview = host.querySelector(':scope > .file-preview');
            if (! preview) {
                preview = document.createElement('div');
                preview.className = 'file-preview d-flex flex-wrap gap-2 mt-2';
                host.appendChild(preview);
            }

            preview.innerHTML = '';

            Array.from(input.files || []).forEach(function (file) {
                if (file.type.startsWith('image/')) {
                    const url = URL.createObjectURL(file);
                    const img = document.createElement('img');
                    img.src = url;
                    img.className = 'img-thumbnail rounded';
                    img.style.cssText = 'height:74px;width:74px;object-fit:cover;';
                    img.title = file.name;
                    img.onload = function () { URL.revokeObjectURL(url); };
                    preview.appendChild(img);
                } else if (file.type === 'application/pdf') {
                    // Embed a small inline preview of the selected PDF. The blob
                    // URL is left alive (not revoked) so the iframe keeps rendering.
                    const url = URL.createObjectURL(file);
                    const wrap = document.createElement('div');
                    wrap.className = 'd-inline-block text-center';

                    const frame = document.createElement('iframe');
                    frame.src = url + '#toolbar=0&navpanes=0&view=FitH';
                    frame.className = 'border rounded';
                    frame.style.cssText = 'width:110px;height:140px;';
                    frame.title = file.name;

                    const link = document.createElement('a');
                    link.href = url;
                    link.target = '_blank';
                    link.className = 'd-block small text-truncate mt-1';
                    link.style.maxWidth = '110px';
                    link.title = file.name;
                    link.innerHTML = '<i class="ti ti-file-type-pdf me-1"></i>';
                    link.appendChild(document.createTextNode(file.name));

                    wrap.appendChild(frame);
                    wrap.appendChild(link);
                    preview.appendChild(wrap);
                } else {
                    const chip = document.createElement('span');
                    chip.className = 'badge bg-light text-dark border d-inline-flex align-items-center';
                    chip.innerHTML = '<i class="ti ti-file me-1"></i>';
                    chip.appendChild(document.createTextNode(file.name));
                    preview.appendChild(chip);
                }
            });
        });
    </script>
@endpush
