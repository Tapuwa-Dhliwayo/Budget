import { Passkeys } from '@laravel/passkeys';
import {
    isAndroidNativeRuntime,
    isAvailable,
    LaravelNativePasskeys,
} from '../../packages/octoplus/passkey/resources/js/passkey.js';

window.Passkeys = Passkeys;

async function initializePasskeys() {
    if (isAndroidNativeRuntime() && await isAvailable()) {
        window.Passkeys = LaravelNativePasskeys;
    }

    window.dispatchEvent(new CustomEvent('passkeys:ready'));
}

initializePasskeys().catch(() => {
    window.Passkeys = Passkeys;
    window.dispatchEvent(new CustomEvent('passkeys:ready'));
});
