# Phone data protection (requirements for the Flutter spec)

- Local database encrypted (for example SQLCipher), key in the phone's secure storage.
- App lock with PIN or biometrics after 5 minutes idle.
- Remote wipe: when a device is revoked, the next API call returns 401 with `device_revoked`, and the app deletes local data.
