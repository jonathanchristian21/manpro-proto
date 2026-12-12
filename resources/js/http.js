const DEFAULT_TIMEOUT = 15000;

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export class RequestError extends Error {
    constructor(message, { status = 0, payload = null, cause = null } = {}) {
        super(message);
        this.name = 'RequestError';
        this.status = status;
        this.payload = payload;
        this.cause = cause;
    }
}

const firstValidationMessage = (payload) => {
    const errors = payload?.errors;

    if (errors && typeof errors === 'object') {
        for (const value of Object.values(errors)) {
            const message = Array.isArray(value) ? value.find(Boolean) : value;

            if (message) {
                return String(message);
            }
        }
    }

    if (typeof payload?.message === 'string' && payload.message.trim() !== '') {
        return payload.message;
    }

    return null;
};

const parsePayload = async (response) => {
    if (response.status === 204) {
        return null;
    }

    return response.json().catch(() => null);
};

export async function requestJson(url, {
    method = 'GET',
    body = null,
    headers = {},
    signal = null,
    timeout = DEFAULT_TIMEOUT,
} = {}) {
    const controller = new AbortController();
    const requestMethod = method.toUpperCase();
    const mutating = !['GET', 'HEAD', 'OPTIONS'].includes(requestMethod);
    const hasBody = body !== null && body !== undefined;
    let timedOut = false;

    const timer = timeout > 0
        ? window.setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, timeout)
        : null;

    const forwardAbort = () => controller.abort(signal?.reason);

    if (signal) {
        if (signal.aborted) {
            forwardAbort();
        } else {
            signal.addEventListener('abort', forwardAbort, { once: true });
        }
    }

    try {
        const response = await fetch(url, {
            method: requestMethod,
            credentials: 'same-origin',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                ...(mutating ? { 'X-CSRF-TOKEN': csrfToken() } : {}),
                ...(hasBody ? { 'Content-Type': 'application/json' } : {}),
                ...headers,
            },
            ...(hasBody ? { body: typeof body === 'string' ? body : JSON.stringify(body) } : {}),
        });
        const payload = await parsePayload(response);

        if (!response.ok) {
            throw new RequestError(
                firstValidationMessage(payload) ?? `The request failed with status ${response.status}.`,
                { status: response.status, payload },
            );
        }

        return payload;
    } catch (error) {
        if (error instanceof RequestError) {
            throw error;
        }

        if (timedOut) {
            throw new RequestError('The request timed out. Check your connection and try again.', { cause: error });
        }

        if (error?.name === 'AbortError') {
            throw new RequestError('The request was cancelled.', { cause: error });
        }

        throw new RequestError('The server could not be reached. Check your connection and try again.', { cause: error });
    } finally {
        if (timer) {
            window.clearTimeout(timer);
        }

        signal?.removeEventListener('abort', forwardAbort);
    }
}
