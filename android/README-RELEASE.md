# DPW Android release

Before the Android app exists (phase A1 in [`docs/CURSOR_PROMPT_ANDROID.md`](../docs/CURSOR_PROMPT_ANDROID.md) creates the project), this file records the release conventions the project rule enforces. Phase A1 wires up the build.gradle files and signing config against this spec.

- **Application id and package:** `za.co.charsleydigital.dpw`.
- **Minimum SDK:** 29 (Android 10). Confirm against Blue Consult's phones in phase A1 and log the decision.
- **Target SDK:** latest stable at build time.
- **Auto backup:** `android:allowBackup="false"` and a data extraction rule that excludes everything. Audit content never leaves the phone except through the DPW sync API.

## Build types and the API base URL

Three build types, selected on the command line. Each sets `BASE_URL` into `BuildConfig` so there is one place in Kotlin that reads it (`za.co.charsleydigital.dpw.core.network.ApiConfig`).

| Type | `BASE_URL` | Cleartext | When to use |
|---|---|---|---|
| `debug` | `http://10.0.2.2:<laragon-port>` | allowed via `network_security_config.xml` (debug only) | Android Studio emulator against Laragon or `./scripts/deploy.sh` stack on a LAN laptop |
| `staging` | `https://<DPW_STAGING_DOMAIN>` | off | Side-loads for Blue Consult reviewers before a release |
| `release` | `https://dpw.charsleydigital.co.za` | off | Signed internal distribution (APK) and Play internal track (AAB). Placeholder until Blue Consult pick their own domain |

`BASE_URL` is injected from `gradle.properties` (or the matching environment variable in CI) into `BuildConfig`:

```kotlin
// android/app/build.gradle.kts (phase A1 will scaffold this)
val baseUrl = (project.findProperty("dpw.baseUrl") as String?)
    ?: System.getenv("DPW_BASE_URL")
    ?: error("Set dpw.baseUrl in gradle.properties or DPW_BASE_URL in the env")

android {
    defaultConfig {
        buildConfigField("String", "BASE_URL", "\"$baseUrl\"")
    }
    buildFeatures.buildConfig = true
}
```

Never hard-code the production domain in Kotlin source.

## Signing

The release keystore and its passwords stay **outside the repo** and outside the build machine's working tree. Keep them under `%USERPROFILE%\.dpw\`:

```
%USERPROFILE%\.dpw\dpw-release.keystore
%USERPROFILE%\.dpw\keystore.properties
```

`keystore.properties`:
```
storeFile=C:/Users/<you>/.dpw/dpw-release.keystore
storePassword=<...>
keyAlias=dpw
keyPassword=<...>
```

### Creating the keystore (once)

```powershell
mkdir "$env:USERPROFILE\.dpw"
keytool -genkeypair -v `
    -keystore "$env:USERPROFILE\.dpw\dpw-release.keystore" `
    -keyalg RSA -keysize 4096 -validity 10000 `
    -alias dpw `
    -dname "CN=DPW,O=Charsley Digital,L=Pretoria,C=ZA"
```

Record the keystore's SHA-256 fingerprint in [DECISIONS-LOG.md](../docs/DECISIONS-LOG.md) (never the passwords). Losing the keystore means every installed app must be uninstalled before the next release, so keep an off-machine encrypted copy.

### `.gitignore` additions (phase A1 writes these)

```
android/**/keystore.properties
**/*.keystore
**/*.jks
```

## Build commands

```powershell
# Debug build, emulator against Laragon
cd android
./gradlew.bat assembleDebug -Pdpw.baseUrl="http://10.0.2.2:80"

# Staging APK, side-load
./gradlew.bat assembleStaging -Pdpw.baseUrl="https://<DPW_STAGING_DOMAIN>"

# Release APK, signed, internal distribution
./gradlew.bat assembleRelease -Pdpw.baseUrl="https://dpw.charsleydigital.co.za"

# Release AAB, Play internal track
./gradlew.bat bundleRelease -Pdpw.baseUrl="https://dpw.charsleydigital.co.za"
```

Artefacts land under `android/app/build/outputs/{apk,bundle}/`.

## Ship order when a release needs new endpoints

1. **Server first.** `cd /opt/dpw/web && ./scripts/deploy.sh` on the server.
2. Confirm `/up` returns 200, migrations ran, Horizon is up, and the Filament panel loads.
3. **Then** build and distribute the APK/AAB.

The old app keeps working against the old endpoints until users update. If the sync API makes a breaking change, ship a feature flag on the server (Pennant) and gate the new endpoint behind an app version check — never break clients that are offline on site.

## What never leaves the phone

- Original photos and marks (only through the resumable upload API).
- Audit content of any kind to third-party crash reporters, analytics, or cloud photo backup services.
- Logs that contain audit text, photos, GPS coordinates, viewer email addresses, or any PII.

`allowBackup=false`, no network security exemptions outside `debug`, and the data extraction rule exclude everything. See [`docs/CURSOR_PROMPT_ANDROID.md`](../docs/CURSOR_PROMPT_ANDROID.md) section B9 for the full list.
