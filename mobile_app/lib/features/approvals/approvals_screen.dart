import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ApprovalsScreen extends StatefulWidget {
  const ApprovalsScreen({
    super.key,
    required this.user,
    required this.onCountChanged,
  });

  final Map<String, dynamic> user;
  final ValueChanged<int> onCountChanged;

  @override
  State<ApprovalsScreen> createState() => _ApprovalsScreenState();
}

class _ApprovalsScreenState extends State<ApprovalsScreen> {
  bool _loading = true;
  bool _forbidden = false;
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _forbidden = false;
    });
    try {
      final resp = await ShmsApiClient.instance.dio.get('/approvals');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true) {
        final list = (data['items'] as List? ?? [])
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();
        if (!mounted) return;
        setState(() {
          _items = list;
          _loading = false;
        });
        widget.onCountChanged(list.length);
      }
    } on DioException catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _forbidden = e.response?.statusCode == 403;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _decide(Map<String, dynamic> item, String decision) async {
    HapticFeedback.mediumImpact();
    final type = '${item['type']}';
    final id = item['id'];
    try {
      await ShmsApiClient.instance.dio.post(
        '/approvals/$type/$id/decide',
        data: {'decision': decision},
      );
      if (!mounted) return;
      setState(() {
        _items.removeWhere((x) => x['type'] == type && x['id'] == id);
      });
      widget.onCountChanged(_items.length);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: decision == 'approve' ? ShmsColors.success : ShmsColors.danger,
          content: Text(
            decision == 'approve'
                ? 'Approved ${item['code']} cleanly.'
                : 'Rejected ${item['code']}.',
          ),
        ),
      );
    } on DioException catch (e) {
      final msg = (e.response?.data is Map)
          ? '${(e.response!.data as Map)['message'] ?? 'Action failed.'}'
          : 'Action failed.';
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: ShmsColors.danger, content: Text(msg)),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Approvals Inbox'),
        actions: [
          if (_items.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(right: 16),
              child: Center(
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: ShmsColors.warningBg,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${_items.length} pending',
                    style: ShmsTheme.mono(size: 11, color: ShmsColors.warning),
                  ),
                ),
              ),
            ),
        ],
      ),
      body: RefreshIndicator(
        color: ShmsColors.pimifoBlue,
        onRefresh: _load,
        child: _loading
            ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
            : _forbidden
                ? const Center(
                    child: Padding(
                      padding: EdgeInsets.all(24),
                      child: Text(
                        'Approvals Inbox is restricted to authorized managers and directors.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: ShmsColors.textMuted),
                      ),
                    ),
                  )
                : _items.isEmpty
                    ? ListView(
                        children: [
                          const SizedBox(height: 110),
                          Center(
                            child: Column(
                              children: [
                                Container(
                                  width: 56,
                                  height: 56,
                                  decoration: BoxDecoration(
                                    color: ShmsColors.successBg,
                                    borderRadius: BorderRadius.circular(16),
                                  ),
                                  child: const Icon(Icons.check_rounded, color: ShmsColors.success, size: 30),
                                ),
                                const SizedBox(height: 14),
                                const Text('All caught up', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 4),
                                const Text(
                                  'No pending approvals right now.',
                                  style: TextStyle(fontSize: 12.5, color: ShmsColors.textMuted),
                                ),
                              ],
                            ),
                          ),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _items.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 12),
                        itemBuilder: (_, idx) {
                          final item = _items[idx];
                          return Card(
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: ShmsColors.canvas,
                                          borderRadius: BorderRadius.circular(6),
                                          border: Border.all(color: ShmsColors.border),
                                        ),
                                        child: Text(
                                          '${item['code']}',
                                          style: ShmsTheme.mono(size: 11, color: ShmsColors.textPrimary),
                                        ),
                                      ),
                                      Text(
                                        '${item['created_at'] ?? ''}',
                                        style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Text(
                                    '${item['title']}',
                                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    '${item['category']}  •  ${item['requester']} (${item['centre']})',
                                    style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                                  ),
                                  const SizedBox(height: 12),
                                  const Divider(height: 1, color: ShmsColors.border),
                                  const SizedBox(height: 12),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          '${item['amount_label']}',
                                          style: ShmsTheme.mono(size: 14, color: ShmsColors.textPrimary),
                                        ),
                                      ),
                                      OutlinedButton(
                                        onPressed: () => _decide(item, 'reject'),
                                        style: OutlinedButton.styleFrom(
                                          foregroundColor: ShmsColors.danger,
                                          side: const BorderSide(color: Color(0xFFFECACA)),
                                          backgroundColor: ShmsColors.dangerBg,
                                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                        child: const Text('Reject', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                                      ),
                                      const SizedBox(width: 8),
                                      ElevatedButton(
                                        onPressed: () => _decide(item, 'approve'),
                                        style: ElevatedButton.styleFrom(
                                          backgroundColor: ShmsColors.pimifoBlue,
                                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                        ),
                                        child: const Text('Approve', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
      ),
    );
  }
}
