export class ApiError extends Error {
    constructor(status, body) {
        super(body?.message ?? 'Не удалось выполнить запрос');
        this.status = status;
        this.errors = body?.errors ?? {};
    }
}

export async function api(path, { method = 'GET', data, signal } = {}) {
    const response = await fetch(`/api${path}`, {
        method,
        signal,
        headers: {
            Accept: 'application/json',
            ...(data && { 'Content-Type': 'application/json' }),
        },
        body: data && JSON.stringify(data),
    });

    const body = await response.json().catch(() => null);

    if (!response.ok) {
        throw new ApiError(response.status, body);
    }

    return body.data;
}

export const money = (cents) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD' }).format(cents / 100);
