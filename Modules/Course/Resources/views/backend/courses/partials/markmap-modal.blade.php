{{-- Shared mind-map outline preview popup, opened by any .content-markmap-preview-btn. --}}
<div class="modal fade" id="markmap-preview-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title d-inline-flex align-items-center gap-2">
                    <i class="ti ti-sitemap"></i> @lang('course::text.mindmap_outline')
                </h5>
                <div class="d-inline-flex align-items-center gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm markmap-fullscreen-btn"
                        title="@lang('course::text.fullscreen')">
                        <i class="ti ti-arrows-maximize"></i>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                        aria-label="@lang('course::text.exit_fullscreen')"></button>
                </div>
            </div>
            <div class="modal-body p-0">
                <div class="content-markmap-preview" style="height:90vh;">
                    <svg class="content-markmap-preview-svg" style="width:100%;height:100%;display:block;"></svg>
                </div>
            </div>
        </div>
    </div>
</div>
