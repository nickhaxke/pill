# SHMS Mobile — Android App (Flutter + PWA + Offline Sync + Push Alerts)

Programu ya simu ya **SHMS Mobile** inaunganisha mfumo mzima wa **SHMS (100% ya moduli zote)** kwenye Android ikiwa na:
- **System Yote 100%** (Reception, Admissions, Clinical/PIMIFO, Roll Call, Handover, Kitchen, Inventory, Maintenance, Cashier, Approvals, HR, Reports, Live Org Chart, Settings).
- **Offline Queue & Auto-Sync**: Roll Call (`/operations/roll-call`) na Nursing Vitals (`/clinical/vitals`) zinahifadhiwa kwenye simu mtandao ukikatika (`IndexedDB`) na kujituma otomatiki kwenda `/mobile/offline-sync` mtandao ukirudi.
- **Native Android Push Notifications**: Arifa za **Approvals, Dharura & Handover** zinapiga kwenye simu papo hapo kupitia `/mobile/notifications/poll` (na backend tayari ina `mobile_device_tokens` + `PushNotificationService` ya Firebase FCM ukihitaji background push hata app ikiwa imefungwa).
- **Kamera, Upakiaji wa Faili & PDF**: Inaruhusu kupakia picha za wateja/maintenance/logo/lab PDFs na kufungua/kupakua Ankara & Risiti za PDF moja kwa moja kwenye simu.

---

## Mahitaji ya Kutoa Faili la APK / Play Store Bundle
1. **Flutter SDK** (tayari ipo kwenye `C:\flutter`, v3.38.5).
2. **Android SDK** (weka [Android Studio](https://developer.android.com/studio) au Android Command-line Tools kisha endesha `flutter doctor --android-licenses`).

## Amri za Kujenga APK (Release)
```powershell
cd "c:\wamp64\www\sober system\mobile_app"
flutter pub get
flutter build apk --release
```
Faili la kusakinisha kwenye simu za Android litatokea hapa:
`mobile_app\build\app\outputs\flutter-apk\app-release.apk`

## Amri ya Google Play Store (AAB)
```powershell
flutter build appbundle --release
```
Faili la Play Store: `mobile_app\build\app\outputs\bundle\release\app-release.aab`

## Kutumia Bila Hata APK (PWA — Android & iPhone Sasa Hivi)
1. Fungua anwani ya SHMS kwenye **Chrome (Android)** au **Safari (iPhone)**.
2. Bonyeza **Menu → Install App / Add to Home Screen**.
3. SHMS itakaa kama app kamili yenye icon yake, offline fallback, na Roll Call / Vitals offline auto-sync!

## (Hiari) Kuwasha Background Push ya Firebase (FCM)
1. Weka `FCM_SERVER_KEY=...` kwenye faili la `.env` la Laravel.
2. Sajili token ya kifaa kupitia `POST /mobile/device-tokens` (`token`, `platform: "android"`, `device_name`).
3. Kila `SystemNotification` kutoka `AlertService` (Approvals, Dharura, Handover, Abnormal Vitals) itatuma push otomatiki kupitia `App\Services\PushNotificationService`.
