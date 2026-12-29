import 'dart:async';

import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api_client.dart';

class LocalAlertsService {
  LocalAlertsService._();

  static final LocalAlertsService instance = LocalAlertsService._();

  static const _lastSeenNotifKey = 'shms_last_seen_notif_id';
  final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();
  bool _initialized = false;
  Timer? _pollTimer;

  Future<void> init() async {
    if (_initialized) return;
    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const settings = InitializationSettings(android: androidInit);
    try {
      await _plugin.initialize(settings);
      await _plugin
          .resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()
          ?.requestNotificationsPermission();
      _initialized = true;
    } catch (_) {}
  }

  void startPolling() {
    _pollTimer?.cancel();
    _checkNow();
    _pollTimer = Timer.periodic(const Duration(seconds: 45), (_) => _checkNow());
  }

  void stopPolling() {
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  Future<void> _checkNow() async {
    if (!ShmsApiClient.instance.hasToken) return;
    try {
      final resp = await ShmsApiClient.instance.dio.get('/notifications');
      final data = resp.data;
      if (data is! Map<String, dynamic> || data['ok'] != true) return;
      final list = (data['notifications'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
      if (list.isEmpty) return;

      final prefs = await SharedPreferences.getInstance();
      final lastSeen = prefs.getInt(_lastSeenNotifKey) ?? 0;
      final newestId = (list.first['id'] as num?)?.toInt() ?? 0;

      if (lastSeen == 0) {
        await prefs.setInt(_lastSeenNotifKey, newestId);
        return;
      }

      if (newestId > lastSeen) {
        final freshUnread = list.where((n) {
          final nid = (n['id'] as num?)?.toInt() ?? 0;
          return nid > lastSeen && n['is_read'] != true;
        }).take(3);

        for (final n in freshUnread) {
          await _showLocalBanner(
            id: (n['id'] as num?)?.toInt() ?? 1,
            title: '${n['title'] ?? 'PIMIFO SHMS Alert'}',
            body: '${n['message'] ?? ''}',
          );
        }
        await prefs.setInt(_lastSeenNotifKey, newestId);
      }
    } catch (_) {}
  }

  Future<void> _showLocalBanner({
    required int id,
    required String title,
    required String body,
  }) async {
    if (!_initialized) await init();
    const details = NotificationDetails(
      android: AndroidNotificationDetails(
        'shms_alerts_channel',
        'PIMIFO SHMS Alerts',
        channelDescription: 'Approvals, Clinical Alerts, Arrivals & Recovery Lessons',
        importance: Importance.high,
        priority: Priority.high,
        playSound: true,
      ),
    );
    try {
      await _plugin.show(id, title, body, details);
    } catch (_) {}
  }
}
