import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/notifications');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _items = (data['notifications'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _markRead(Map<String, dynamic> n) async {
    if (n['is_read'] == true) return;
    try {
      await ShmsApiClient.instance.dio.post('/notifications/${n['id']}/read');
      if (mounted) {
        setState(() => n['is_read'] = true);
      }
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Notifications & Alerts')),
      body: RefreshIndicator(
        color: ShmsColors.pimifoBlue,
        onRefresh: _load,
        child: _loading
            ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
            : _items.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 120),
                      Center(
                        child: Text(
                          'No notifications yet.',
                          style: TextStyle(color: ShmsColors.textMuted),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _items.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final n = _items[idx];
                      final isCritical = n['severity'] == 'critical';
                      final isRead = n['is_read'] == true;
                      return Card(
                        child: ListTile(
                          onTap: () => _markRead(n),
                          leading: Container(
                            width: 10,
                            height: 10,
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              color: isRead
                                  ? ShmsColors.border
                                  : (isCritical ? ShmsColors.danger : ShmsColors.pimifoBlue),
                            ),
                          ),
                          title: Text(
                            '${n['title']}',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: isRead ? FontWeight.w600 : FontWeight.w800,
                            ),
                          ),
                          subtitle: Padding(
                            padding: const EdgeInsets.only(top: 4),
                            child: Text(
                              '${n['message']}\n${n['created_at'] ?? ''}',
                              style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                            ),
                          ),
                          isThreeLine: true,
                        ),
                      );
                    },
                  ),
      ),
    );
  }
}
