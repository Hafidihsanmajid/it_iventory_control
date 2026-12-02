import './bootstrap';
import 'preline';
import { initSessionIdleTimeout } from './session-timeout';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSessionIdleTimeout, { once: true });
} else {
    initSessionIdleTimeout();
}
