# ApnaExim Native Mobile App (Capacitor Android)

Wraps the responsive ApnaExim web UI (`#FF6A00` / `#011D44` / `#FFFFFF`, mobile bottom tab bar, `44px`+ touch targets, safe-area padding) into a native Android app ready for **Google Play Store** publishing.

- **App ID:** `in.spaceon.apnaexim`
- **App Name:** `ApnaExim`
- **Config:** `capacitor.config.ts`
- **Native Project:** `android/`
- **Offline Fallback Shell:** `public/mobile-shell/index.html`
- **Native Plugins:** `@capacitor/status-bar`, `@capacitor/splash-screen`, `@capacitor/share`, `@capacitor/filesystem`, `@capacitor/camera`
- **Web-Safe Native Bridge:** `resources/js/lib/native.ts` (`isNativeApp`, `shareDocumentLink`, `saveAndSharePdf`, `captureEvidencePhoto`)

## Quick Commands

```powershell
# Sync Capacitor config & plugins after changes
npm run cap:sync

# Open the native Android project in Android Studio
npm run cap:android
```

## Testing Against Local Docker (`http://localhost:8080`)

On an Android emulator, `localhost` refers to the emulator itself; your PC is `10.0.2.2`:

```powershell
$env:CAP_SERVER_URL = "http://10.0.2.2:8080"
npm run cap:sync
```

## Building a Release `.aab` for Google Play Store

1. Point `capacitor.config.ts` (default) at your live HTTPS domain: `https://apnaexim.spaceon.in`.
2. Run `npm run cap:sync` then `npm run cap:android`.
3. In Android Studio: **Build → Generate Signed App Bundle / APK → Android App Bundle (`.aab`)**.
4. Create/select your upload keystore (keep it backed up safely outside Git!).
5. Upload the generated `.aab` to **Google Play Console**.
