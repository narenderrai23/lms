/**
 * Chunked Uppy (S3-multipart) uploader as a composable — shared by every backend
 * content/reel form. Reads the vendored Uppy bundle off window.Uppy (loaded by
 * the host page) and drives the private-disk multipart endpoints
 * (backend.chunk-upload.*). Exposes:
 *   - mount:      ref to attach to the Uppy Dashboard target element,
 *   - uploading:  ref true while a file is uploading (disable submit),
 *   - token:      ref holding the finished uploadId (the "upload_token").
 *
 * @param {{ createUrl: string, mpBase: string }} cfg
 */
import { ref, onMounted, onBeforeUnmount } from 'vue';

export function useChunkedUpload({ createUrl, mpBase }) {
    const mount = ref(null);
    const uploading = ref(false);
    const token = ref(null);
    let uppy = null;

    function csrf() {
        const m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }
    function jsonHeaders() {
        return { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() };
    }

    function init() {
        const Bundle = window.Uppy || {};
        const UppyCore = Bundle.Uppy;
        const Dashboard = Bundle.Dashboard;
        const AwsS3 = Bundle.AwsS3;
        if (!UppyCore || !Dashboard || !AwsS3 || !mount.value) {
            return;
        }

        const csrfToken = csrf();

        uppy = new UppyCore({
            autoProceed: true,
            restrictions: { maxNumberOfFiles: 1, maxFileSize: 512000 * 1024 },
        });
        uppy.use(Dashboard, {
            inline: true,
            target: mount.value,
            height: 240,
            proudlyDisplayPoweredByUppy: false,
            showProgressDetails: true,
            note: 'Up to 500 MB - large files upload in chunks and resume on interruption.',
        });
        uppy.use(AwsS3, {
            shouldUseMultipart: () => true,
            getChunkSize: () => 5 * 1024 * 1024,
            createMultipartUpload: (file) => fetch(createUrl, {
                method: 'POST', headers: jsonHeaders(),
                body: JSON.stringify({ filename: file.name, type: file.type }),
            }).then((r) => r.json()).then((d) => ({ uploadId: d.uploadId, key: d.key })),
            signPart: (file, data) => fetch(mpBase + '/' + data.uploadId + '/' + data.partNumber, {
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            }).then((r) => r.json()),
            listParts: (file, data) => fetch(mpBase + '/' + data.uploadId, {
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            }).then((r) => r.json()),
            completeMultipartUpload: (file, data) => fetch(mpBase + '/' + data.uploadId + '/complete', {
                method: 'POST', headers: jsonHeaders(),
                body: JSON.stringify({ parts: data.parts }),
            }).then((r) => r.json()).then((d) => {
                token.value = data.uploadId;
                return { location: d.location };
            }),
            abortMultipartUpload: (file, data) => fetch(mpBase + '/' + data.uploadId, {
                method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
            }).then(() => {}),
        });

        uppy.on('file-added', () => { token.value = null; uploading.value = true; });
        uppy.on('upload', () => { uploading.value = true; });
        uppy.on('complete', () => { uploading.value = false; });
        uppy.on('upload-error', () => { uploading.value = false; });
        uppy.on('error', () => { uploading.value = false; });
        uppy.on('file-removed', () => { token.value = null; uploading.value = false; });
    }

    onMounted(init);
    onBeforeUnmount(() => {
        if (uppy) {
            try { uppy.close({ reason: 'unmount' }); } catch (e) { /* older Uppy */ }
            uppy = null;
        }
    });

    return { mount, uploading, token };
}
