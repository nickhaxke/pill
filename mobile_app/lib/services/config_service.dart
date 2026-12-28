import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ConfigService {
  static const String defaultServerUrl = 'https://shms.pmfoundation.or.tz';
  static const String _serverUrlKey = 'shms_server_url';
  static const String _lastAlertIdKey = 'shms_last_alert_id';

  static Future<String> getServerUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_serverUrlKey)?.trim();
    if (raw == null || raw.isEmpty) return defaultServerUrl;
    return normalizeUrl(raw);
  }

  static Future<void> saveServerUrl(String url) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_serverUrlKey, normalizeUrl(url));
  }

  static Future<int> getLastAlertId() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getInt(_lastAlertIdKey) ?? 0;
  }

  static Future<void> saveLastAlertId(int id) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setInt(_lastAlertIdKey, id);
  }

  static String normalizeUrl(String raw) {
    var clean = raw.trim();
    if (!clean.startsWith('http://') && !clean.startsWith('https://')) {
      clean = 'https://$clean';
    }
    while (clean.endsWith('/')) {
      clean = clean.substring(0, clean.length - 1);
    }
    return clean;
  }

  static Future<bool> testConnection(String rawUrl) async {
    try {
      final base = normalizeUrl(rawUrl);
      final uri = Uri.parse('$base/manifest.webmanifest');
      final response = await http.get(uri).timeout(const Duration(seconds: 8));
      return response.statusCode >= 200 && response.statusCode < 400;
    } catch (_) {
      return false;
    }
  }
}
