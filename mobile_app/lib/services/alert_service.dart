import 'package:flutter_local_notifications/flutter_local_notifications.dart';

typedef NotificationTapHandler = void Function(String actionUrl);

class MobileAlertService {
  MobileAlertService._();
  static final MobileAlertService instance = MobileAlertService._();

  final FlutterLocalNotificationsPlugin _plugin =
      FlutterLocalNotificationsPlugin();
  bool _initialized = false;
  NotificationTapHandler? _onTap;

  Future<void> init({NotificationTapHandler? onTap}) async {
    _onTap = onTap;
    if (_initialized) return;

    const androidSettings =
        AndroidInitializationSettings('@mipmap/ic_launcher');
    const settings = InitializationSettings(android: androidSettings);

    await _plugin.initialize(
      settings,
      onDidReceiveNotificationResponse: (response) {
        final payload = response.payload;
        if (payload != null && payload.isNotEmpty) {
          _onTap?.call(payload);
        }
      },
    );

    final androidImpl = _plugin.resolvePlatformSpecificImplementation<
        AndroidFlutterLocalNotificationsPlugin>();
    await androidImpl?.requestNotificationsPermission();

    _initialized = true;
  }

  Future<void> showShmsAlert({
    required int id,
    required String title,
    required String body,
    required String severity,
    required String actionUrl,
  }) async {
    if (!_initialized) {
      await init(onTap: _onTap);
    }

    final isCritical = severity == 'critical' || severity == 'danger';
    final androidDetails = AndroidNotificationDetails(
      isCritical ? 'shms_critical_alerts' : 'shms_general_alerts',
      isCritical ? 'SHMS Dharura & Approvals' : 'SHMS Handover & Updates',
      channelDescription:
          'Notifications for SHMS approvals, critical emergencies, and shift handovers.',
      importance: isCritical ? Importance.max : Importance.high,
      priority: isCritical ? Priority.high : Priority.defaultPriority,
      enableVibration: true,
      playSound: true,
    );

    await _plugin.show(
      id,
      title,
      body,
      NotificationDetails(android: androidDetails),
      payload: actionUrl,
    );
  }
}
