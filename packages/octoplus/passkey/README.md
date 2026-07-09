# Passkey Plugin for NativePHP Mobile

Android passkey support for NativePHP Mobile using AndroidX Credential Manager.

This first release supports Android only. It accepts the same WebAuthn option
JSON used by Laravel Fortify and returns the credential JSON expected by
Fortify. Passkeys require Android 9 (API 28) or newer.

## Installation

```bash
composer require octoplus/passkey
php artisan native:plugin:register octoplus/passkey
```

The relying-party domain must host a valid Digital Asset Links file at
`/.well-known/assetlinks.json`. Add the Android signing certificate origin to
Fortify's allowed origins:

```dotenv
PASSKEYS_ANDROID_ORIGIN=android:apk-key-hash:YOUR_BASE64URL_SHA256_CERTIFICATE_HASH
```

The application `APP_URL` must use the same HTTPS domain represented by the
WebAuthn relying-party ID.

## JavaScript

The low-level client accepts the `options` object returned by the WebAuthn
server:

```javascript
import { passkey } from './vendor/octoplus/passkey/resources/js/passkey.js';

const registrationCredential = await passkey.create(registrationOptions);
const authenticationCredential = await passkey.get(authenticationOptions);
```

For Laravel Fortify, use `LaravelNativePasskeys`, which implements the same
`isSupported`, `register`, and `verify` methods as `@laravel/passkeys`.

## PHP

```php
use Octoplus\Passkey\Facades\Passkey;

$available = Passkey::isAvailable();
$registration = Passkey::create($registrationOptions);
$authentication = Passkey::authenticate($authenticationOptions);
```

## License

MIT
