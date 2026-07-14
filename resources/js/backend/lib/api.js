/**
 * Tiny JSON fetch helper shared by the backend Vue islands. Adds the CSRF token
 * + JSON headers, parses the response, and throws a rich error on non-2xx
 * (carrying Laravel's 422 `errors` map so forms can surface per-field messages).
 */

export function csrfToken() {
    const el = document.querySelector('meta[name="csrf-token"]');
    return el ? el.getAttribute('content') : '';
}

/**
 * @param {string} url
 * @param {{ method?: string, body?: object|FormData|null }} [opts]
 * @returns {Promise<object>}
 */
export async function request(url, { method = 'POST', body = null } = {}) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
    };

    let payload = body;
    if (body !== null && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const res = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });

    let data = {};
    try {
        data = await res.json();
    } catch (e) {
        // No/!JSON body — leave data empty.
    }

    if (!res.ok) {
        const err = new Error(data.message || 'Request failed (' + res.status + ')');
        err.status = res.status;
        err.errors = data.errors || {};
        err.data = data;
        throw err;
    }

    return data;
}
