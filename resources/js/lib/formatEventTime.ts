export function formatEventTime(
    unixTs: number,
    timezone: string,
    options: Intl.DateTimeFormatOptions = {},
): string {
    const defaults: Intl.DateTimeFormatOptions = {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZone: timezone,
        timeZoneName: 'short',
    };

    try {
        return new Intl.DateTimeFormat('en-US', {
            ...defaults,
            ...options,
        }).format(unixTs * 1000);
    } catch {
        return new Intl.DateTimeFormat('en-US', {
            ...defaults,
            ...options,
            timeZone: 'UTC',
        }).format(unixTs * 1000);
    }
}

export function formatEventMonth(unixTs: number): string {
    return new Intl.DateTimeFormat('en-US', {
        month: 'long',
        year: 'numeric',
    }).format(unixTs * 1000);
}

export function formatPrice(price: number | null, currency: string): string {
    if (price === null) {
        return 'Free';
    }

    if (price === 0) {
        return 'Free';
    }

    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(price);
}
