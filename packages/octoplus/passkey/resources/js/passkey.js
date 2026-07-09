const baseUrl = '/_native/api/call';
const defaultRoutes = {
    registerOptions: '/user/passkeys/options',
    registerStore: '/user/passkeys',
    verifyOptions: '/passkeys/login/options',
    verifySubmit: '/passkeys/login',
};

async function bridgeCall(method, params = {}) {
    const response = await fetch(baseUrl, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...csrfHeaders(),
        },
        credentials: 'same-origin',
        body: JSON.stringify({ method, params }),
    });
    const result = await response.json();

    if (!response.ok || result.status === 'error') {
        throw nativeError(result);
    }

    return result.data;
}

function csrfHeaders() {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    if (token) {
        return { 'X-CSRF-TOKEN': token };
    }

    const cookie = document.cookie
        .split('; ')
        .find((value) => value.startsWith('XSRF-TOKEN='));

    if (!cookie) {
        return {};
    }

    return {
        'X-XSRF-TOKEN': decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)),
    };
}

function nativeError(result) {
    if (result.code === 'USER_CANCELLED') {
        return new UserCancelledError();
    }

    return new PasskeyError(
        result.message || 'The native passkey operation failed.',
        result.code,
    );
}

async function getJson(url) {
    const response = await fetch(url, {
        method: 'GET',
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
    });

    return responseJson(response);
}

async function postJson(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...csrfHeaders(),
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });

    return responseJson(response);
}

async function responseJson(response) {
    const result = await response.json();

    if (!response.ok) {
        throw new PasskeyError(
            result.message || `Request failed with status ${response.status}.`,
            'HTTP_ERROR',
        );
    }

    return result;
}

function routes(options, defaults) {
    return {
        options: nativeEndpoint(options.routes?.options ?? defaults.options),
        submit: nativeEndpoint(options.routes?.submit ?? defaults.submit),
    };
}

function nativeEndpoint(url) {
    if (!isAndroidNativeRuntime()) {
        return url;
    }

    const endpoint = new URL(url, window.location.origin);

    return `${endpoint.pathname}${endpoint.search}${endpoint.hash}`;
}

export class PasskeyError extends Error {
    constructor(message, code = 'PASSKEY_ERROR') {
        super(message);
        this.name = 'PasskeyError';
        this.code = code;
    }
}

export class UserCancelledError extends PasskeyError {
    constructor() {
        super('The passkey operation was cancelled.', 'USER_CANCELLED');
        this.name = 'UserCancelledError';
    }
}

export function isAndroidNativeRuntime() {
    return typeof window !== 'undefined' && typeof window.AndroidBridge !== 'undefined';
}

export async function isAvailable() {
    if (!isAndroidNativeRuntime()) {
        return false;
    }

    const status = await bridgeCall('Passkey.IsAvailable');

    return status?.available === true;
}

export async function create(options) {
    const result = await bridgeCall('Passkey.Create', {
        optionsJson: JSON.stringify(options),
    });

    return JSON.parse(result.credentialJson);
}

export async function get(options) {
    const result = await bridgeCall('Passkey.Get', {
        optionsJson: JSON.stringify(options),
    });

    return JSON.parse(result.credentialJson);
}

export const passkey = {
    create,
    get,
    isAvailable,
    isAndroidNativeRuntime,
};

export const LaravelNativePasskeys = {
    isSupported() {
        return isAndroidNativeRuntime();
    },

    async isAutofillSupported() {
        return false;
    },

    async register(options) {
        const endpoints = routes(options, {
            options: defaultRoutes.registerOptions,
            submit: defaultRoutes.registerStore,
        });
        const response = await getJson(endpoints.options);
        const credential = await create(response.options);

        return postJson(endpoints.submit, {
            name: options.name,
            credential,
        });
    },

    async verify(options = {}) {
        const endpoints = routes(options, {
            options: defaultRoutes.verifyOptions,
            submit: defaultRoutes.verifySubmit,
        });
        const response = await getJson(endpoints.options);
        const credential = await get(response.options);

        const result = await postJson(endpoints.submit, { credential });

        if (result.redirect) {
            result.redirect = nativeEndpoint(result.redirect);
        }

        return result;
    },

    async autofill() {
        return undefined;
    },

    cancel() {},
};

export default passkey;
