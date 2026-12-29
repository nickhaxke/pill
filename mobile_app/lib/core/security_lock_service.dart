import 'dart:convert';

import 'package:local_auth/local_auth.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SecurityLockService {
  SecurityLockService._();

  static final SecurityLockService instance = SecurityLockService._();

  static const _pinKey = 'shms_quick_pin';
  static const _bioKey = 'shms_biometric_enabled';
  static const _savedAccountsKey = 'shms_saved_accounts';

  final LocalAuthentication _localAuth = LocalAuthentication();

  Future<bool> hasPin() async {
    final prefs = await SharedPreferences.getInstance();
    final pin = prefs.getString(_pinKey);
    return pin != null && pin.length == 4;
  }

  Future<bool> isBiometricEnabled() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getBool(_bioKey) ?? false;
  }

  Future<bool> isLockEnabled() async {
    return (await hasPin()) || (await isBiometricEnabled());
  }

  Future<void> setPin(String? pin) async {
    final prefs = await SharedPreferences.getInstance();
    if (pin == null || pin.length != 4) {
      await prefs.remove(_pinKey);
    } else {
      await prefs.setString(_pinKey, pin);
    }
  }

  Future<bool> verifyPin(String input) async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_pinKey) == input;
  }

  Future<bool> canUseBiometrics() async {
    try {
      final supported = await _localAuth.isDeviceSupported();
      final canCheck = await _localAuth.canCheckBiometrics;
      return supported && canCheck;
    } catch (_) {
      return false;
    }
  }

  Future<void> setBiometricEnabled(bool enabled) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_bioKey, enabled);
  }

  Future<bool> authenticateBiometric() async {
    try {
      return await _localAuth.authenticate(
        localizedReason: 'Verify your identity to unlock PIMIFO SHMS',
        options: const AuthenticationOptions(
          stickyAuth: true,
          biometricOnly: false,
        ),
      );
    } catch (_) {
      return false;
    }
  }

  Future<List<Map<String, String>>> getSavedAccounts() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_savedAccountsKey);
    if (raw == null || raw.isEmpty) return [];
    try {
      final list = jsonDecode(raw) as List;
      return list
          .map((e) => Map<String, String>.from((e as Map).map((k, v) => MapEntry('$k', '$v'))))
          .toList();
    } catch (_) {
      return [];
    }
  }

  Future<void> rememberAccount({
    required String identifier,
    required String name,
    required String roleLabel,
  }) async {
    final existing = await getSavedAccounts();
    existing.removeWhere((a) => a['identifier']?.toLowerCase() == identifier.toLowerCase());
    existing.insert(0, {
      'identifier': identifier,
      'name': name,
      'role': roleLabel,
    });
    final trimmed = existing.take(4).toList();
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_savedAccountsKey, jsonEncode(trimmed));
  }
}
