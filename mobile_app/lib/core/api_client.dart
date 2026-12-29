import 'package:dio/dio.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ShmsApiClient {
  ShmsApiClient._();
  static final ShmsApiClient instance = ShmsApiClient._();

  static const String defaultBaseUrl = 'https://shms.pmfoundation.or.tz';
  static const String _tokenKey = 'shms_api_token';
  static const String _urlKey = 'shms_api_base_url';

  String _baseUrl = defaultBaseUrl;
  String? _token;
  Dio? _dio;

  String get baseUrl => _baseUrl;
  bool get hasToken => _token != null && _token!.isNotEmpty;

  Future<void> init() async {
    final prefs = await SharedPreferences.getInstance();
    final savedUrl = prefs.getString(_urlKey)?.trim();
    if (savedUrl != null && savedUrl.isNotEmpty) {
      _baseUrl = normalizeUrl(savedUrl);
    }
    _token = prefs.getString(_tokenKey);
    _rebuildDio();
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

  Future<void> setBaseUrl(String raw) async {
    _baseUrl = normalizeUrl(raw);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_urlKey, _baseUrl);
    _rebuildDio();
  }

  Future<void> setToken(String? token) async {
    _token = token;
    final prefs = await SharedPreferences.getInstance();
    if (token == null || token.isEmpty) {
      await prefs.remove(_tokenKey);
    } else {
      await prefs.setString(_tokenKey, token);
    }
    _rebuildDio();
  }

  void _rebuildDio() {
    _dio = Dio(
      BaseOptions(
        baseUrl: '$_baseUrl/api/v1',
        connectTimeout: const Duration(seconds: 15),
        receiveTimeout: const Duration(seconds: 20),
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          if (_token != null && _token!.isNotEmpty)
            'Authorization': 'Bearer $_token',
        },
      ),
    );
  }

  Dio get dio {
    if (_dio == null) {
      _rebuildDio();
    }
    return _dio!;
  }
}
