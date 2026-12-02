const ACTIVITY_EVENTS = ['pointerdown', 'keydown', 'scroll', 'touchstart', 'mousemove', 'click'];
const ACTIVITY_THROTTLE_MS = 1_000;
const SERVER_PING_INTERVAL_MS = 60_000;
const LAST_ACTIVITY_STORAGE_KEY = 'it_inventory_last_activity_at';
const TIMED_OUT_STORAGE_KEY = 'it_inventory_session_timed_out';

function readStoredNumber(key) {
    try {
        const raw = window.localStorage.getItem(key);
        const parsed = Number(raw);
        return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
    } catch {
        return 0;
    }
}

function writeStoredValue(key, value) {
    try {
        window.localStorage.setItem(key, String(value));
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
}

function clearTimeoutFlag() {
    try {
        window.localStorage.removeItem(TIMED_OUT_STORAGE_KEY);
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
}

/**
 * Automatically log out the user when there is no browser activity for the configured idle timeout.
 */
export function initSessionIdleTimeout() {
    const body = document.body;
    if (!body) {
        return;
    }

    const timeoutMs = Number(body.dataset.sessionTimeoutMs);
    const pingUrl = body.dataset.sessionPingUrl;
    const logoutUrl = body.dataset.sessionLogoutUrl;
    const loginTimeoutUrl = body.dataset.sessionLoginTimeoutUrl;

    if (!Number.isFinite(timeoutMs) || timeoutMs <= 0 || !logoutUrl || !loginTimeoutUrl) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const listenerController = new AbortController();

    let lastActivityAt = Date.now();
    let lastPingAt = lastActivityAt;
    let timerId = null;
    let isLoggingOut = false;

    clearTimeoutFlag();
    writeStoredValue(LAST_ACTIVITY_STORAGE_KEY, lastActivityAt);

    function redirectToLogin() {
        window.location.assign(loginTimeoutUrl);
    }

    function performLogout() {
        if (isLoggingOut) {
            return;
        }
        isLoggingOut = true;

        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
        listenerController.abort();

        writeStoredValue(TIMED_OUT_STORAGE_KEY, Date.now());

        fetch(logoutUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            credentials: 'same-origin',
            keepalive: true,
        }).finally(redirectToLogin);
    }

    function syncActivityWithServer(now) {
        if (!pingUrl || now - lastPingAt < SERVER_PING_INTERVAL_MS) {
            return;
        }
        lastPingAt = now;

        fetch(pingUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        })
            .then((response) => {
                if (response.status === 401 || response.status === 419) {
                    performLogout();
                }
            })
            .catch(() => {
                // Network errors will be re-evaluated on the next check or navigation.
            });
    }

    function checkAndSchedule() {
        if (isLoggingOut) {
            return;
        }

        const effectiveLastActivity = Math.max(lastActivityAt, readStoredNumber(LAST_ACTIVITY_STORAGE_KEY));
        lastActivityAt = effectiveLastActivity;

        const elapsed = Date.now() - effectiveLastActivity;
        if (elapsed >= timeoutMs) {
            performLogout();
            return;
        }

        if (timerId !== null) {
            window.clearTimeout(timerId);
        }
        timerId = window.setTimeout(checkAndSchedule, timeoutMs - elapsed);
    }

    function handleUserActivity() {
        if (isLoggingOut) {
            return;
        }

        const now = Date.now();
        if (now - lastActivityAt < ACTIVITY_THROTTLE_MS) {
            return;
        }

        lastActivityAt = now;
        writeStoredValue(LAST_ACTIVITY_STORAGE_KEY, now);
        checkAndSchedule();
        syncActivityWithServer(now);
    }

    for (const eventName of ACTIVITY_EVENTS) {
        window.addEventListener(eventName, handleUserActivity, {
            passive: true,
            signal: listenerController.signal,
        });
    }

    window.addEventListener(
        'storage',
        (event) => {
            if (event.key === TIMED_OUT_STORAGE_KEY && event.newValue) {
                isLoggingOut = true;
                listenerController.abort();
                redirectToLogin();
                return;
            }

            if (event.key === LAST_ACTIVITY_STORAGE_KEY && event.newValue) {
                const syncedTime = Number(event.newValue);
                if (Number.isFinite(syncedTime) && syncedTime > lastActivityAt) {
                    lastActivityAt = syncedTime;
                    checkAndSchedule();
                }
            }
        },
        { signal: listenerController.signal },
    );

    const handleVisibilityOrFocus = () => {
        if (document.visibilityState === 'visible') {
            checkAndSchedule();
        }
    };

    document.addEventListener('visibilitychange', handleVisibilityOrFocus, {
        signal: listenerController.signal,
    });
    window.addEventListener('focus', checkAndSchedule, {
        signal: listenerController.signal,
    });
    window.addEventListener('pageshow', checkAndSchedule, {
        signal: listenerController.signal,
    });

    checkAndSchedule();
}
