import { useEffect } from 'react';

const ACTIVITY_REPORT_INTERVAL_MS = 5 * 60 * 1000;
const STATUS_CHECK_INTERVAL_MS = 15 * 1000;

const ACTIVITY_URL = '/auth/activity';
const STATUS_URL = '/auth/activity/status';
const AUTH_REDIRECT_URL = '/auth/elsewhere/redirect';

function csrfHeaders(): Record<string, string> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const cookie = document.cookie
        .split('; ')
        .find((value) => value.startsWith('XSRF-TOKEN='));

    if (cookie) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(
            cookie.substring('XSRF-TOKEN='.length),
        );
    } else {
        const token = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        if (token) {
            headers['X-CSRF-TOKEN'] = token;
        }
    }

    return headers;
}

export default function usePerfect10Inactivity(): void {
    useEffect(() => {
        let disposed = false;
        let redirecting = false;

        let activityRequestPending = false;
        let statusRequest: Promise<boolean> | null = null;

        let lastActivityReportAt = 0;
        let lastStatusAttemptAt = 0;
        let lastSuccessfulStatusAt = 0;

        const controller = new AbortController();

        function handleSessionResponse(status: number): void {
            if (disposed || redirecting) {
                return;
            }

            if (status === 401) {
                redirecting = true;
                window.location.assign(AUTH_REDIRECT_URL);
                return;
            }

            if (status === 403 || status === 419) {
                redirecting = true;
                window.location.reload();
            }
        }

        async function checkSession(
            force = false,
        ): Promise<boolean> {
            if (
                disposed ||
                redirecting ||
                document.visibilityState !== 'visible'
            ) {
                return false;
            }

            if (statusRequest) {
                return statusRequest;
            }

            const now = Date.now();

            if (
                !force &&
                lastSuccessfulStatusAt > 0 &&
                now - lastSuccessfulStatusAt <
                    STATUS_CHECK_INTERVAL_MS
            ) {
                return true;
            }

            if (
                lastStatusAttemptAt > 0 &&
                now - lastStatusAttemptAt <
                    STATUS_CHECK_INTERVAL_MS
            ) {
                return false;
            }

            lastStatusAttemptAt = now;

            const request = (async (): Promise<boolean> => {
                try {
                    const response = await fetch(STATUS_URL, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: controller.signal,
                    });

                    if (disposed) {
                        return false;
                    }

                    if (response.ok) {
                        lastSuccessfulStatusAt = Date.now();
                        return true;
                    }

                    handleSessionResponse(response.status);

                    return false;
                } catch {
                    // Network failure does not mean expiry.
                    return false;
                }
            })();

            statusRequest = request;

            try {
                return await request;
            } finally {
                if (statusRequest === request) {
                    statusRequest = null;
                }
            }
        }

        async function reportActivity(): Promise<void> {
            if (
                disposed ||
                redirecting ||
                activityRequestPending ||
                document.visibilityState !== 'visible'
            ) {
                return;
            }

            const now = Date.now();

            if (
                lastActivityReportAt > 0 &&
                now - lastActivityReportAt <
                    ACTIVITY_REPORT_INTERVAL_MS
            ) {
                return;
            }

            activityRequestPending = true;

            try {
                // Validate before allowing the POST.
                const valid = await checkSession();

                if (
                    !valid ||
                    disposed ||
                    redirecting ||
                    document.visibilityState !== 'visible'
                ) {
                    return;
                }

                const response = await fetch(ACTIVITY_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: csrfHeaders(),
                    signal: controller.signal,
                });

                if (disposed) {
                    return;
                }

                if (response.ok) {
                    lastActivityReportAt = Date.now();
                } else {
                    handleSessionResponse(response.status);
                }
            } catch {
                // Temporary network failure: retain the session.
            } finally {
                activityRequestPending = false;
            }
        }

        function onMeaningfulActivity(event: Event): void {
            // Ignore synthetic events dispatched by JavaScript.
            if (!event.isTrusted) {
                return;
            }

            void reportActivity();
        }

        function onVisibilityChange(): void {
            if (document.visibilityState === 'visible') {
                void checkSession(true);
            }
        }

        function onFocus(): void {
            void checkSession(true);
        }

        document.addEventListener(
            'pointerdown',
            onMeaningfulActivity,
            { passive: true },
        );

        document.addEventListener(
            'keydown',
            onMeaningfulActivity,
        );

        document.addEventListener(
            'wheel',
            onMeaningfulActivity,
            { passive: true },
        );

        document.addEventListener(
            'touchstart',
            onMeaningfulActivity,
            { passive: true },
        );

        document.addEventListener(
            'visibilitychange',
            onVisibilityChange,
        );

        window.addEventListener('focus', onFocus);
        window.addEventListener('pageshow', onFocus);
        window.addEventListener('online', onFocus);

        // Check on mount without reporting user activity.
        void checkSession();

        return () => {
            disposed = true;

            controller.abort();

            document.removeEventListener(
                'pointerdown',
                onMeaningfulActivity,
            );

            document.removeEventListener(
                'keydown',
                onMeaningfulActivity,
            );

            document.removeEventListener(
                'wheel',
                onMeaningfulActivity,
            );

            document.removeEventListener(
                'touchstart',
                onMeaningfulActivity,
            );

            document.removeEventListener(
                'visibilitychange',
                onVisibilityChange,
            );

            window.removeEventListener('focus', onFocus);
            window.removeEventListener('pageshow', onFocus);
            window.removeEventListener('online', onFocus);
        };
    }, []);
}