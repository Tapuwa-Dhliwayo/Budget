# App Lock Modifications

## Added packages

- Copied `octoplus/passkey` from `~/Documents/Octoplus/mfa-gate` into
  `packages/octoplus/passkey` without modifying its files.
- Added the local package to Composer and registered it with NativePHP Mobile.
- Updated the existing passkey JavaScript entry point to use the native Android
  implementation when available and otherwise keep the browser implementation.
- Added optional `PASSKEYS_ANDROID_ORIGIN` support to Fortify configuration.
- Added `packages/minibudget/app-lock`, a small Android-only NativePHP plugin
  that invokes Android biometric or device-credential authentication.

## App lock

- Added app-lock fields to the existing `user_profile` table.
- Added a hashed 4-8 digit PIN fallback. The plain PIN is never stored.
- Added optional Android device unlock and 1, 5, 15, or 30 minute timeouts.
- Added middleware that redirects locked sessions to `/unlock`.
- Added inactivity checks and WebView background/resume auto-lock behavior.
- Added a minimal unlock screen and app-lock controls on the More page.

## Verification

- Added Pest coverage for disabled, locked, valid PIN, invalid PIN, and
  settings persistence behavior.
- The app-lock plugin validates cleanly. The unchanged passkey plugin reports
  source-layout warnings from the current NativePHP validator.
- Compared copied passkey files with the source using SHA-256 checksums.
