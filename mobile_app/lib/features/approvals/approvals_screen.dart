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

class _ApprovalsScreenState extends State<ApprovalsScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  bool _canApprove = false;
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _myRequests = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/approvals');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true) {
        final list = (data['items'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
        final mine = (data['my_requests'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
        if (!mounted) return;
        setState(() {
          _canApprove = data['can_approve'] == true;
          _items = list;
          _myRequests = mine;
          _loading = false;
          if (!_canApprove) _tabCtrl.index = 1;
        });
        widget.onCountChanged(list.length);
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _decide(Map<String, dynamic> item, String decision) async {
    String? reason;
    if (decision == 'reject') {
      final ctrl = TextEditingController();
      reason = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text('Reject ${item['code']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: TextField(
            controller: ctrl,
            maxLines: 3,
            autofocus: true,
            decoration: const InputDecoration(
              labelText: 'Reason for rejection *',
              hintText: 'Explain briefly so the requester knows why...',
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Cancel')),
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.danger),
              onPressed: () {
                final v = ctrl.text.trim();
                if (v.isEmpty) return;
                Navigator.of(ctx).pop(v);
              },
              child: const Text('Confirm Reject'),
            ),
          ],
        ),
      );
      if (reason == null) return;
    }

    HapticFeedback.mediumImpact();
    final type = '${item['type']}';
    final id = item['id'];
    try {
      await ShmsApiClient.instance.dio.post(
        '/approvals/$type/$id/decide',
        data: {
          'decision': decision,
          if (reason != null) 'reason': reason,
        },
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
            decision == 'approve' ? 'Approved ${item['code']} cleanly.' : 'Rejected ${item['code']}.',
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

  Widget _buildMyRequestsList() {
    if (_myRequests.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 110),
          Icon(Icons.fact_check_outlined, size: 46, color: ShmsColors.textMuted),
          SizedBox(height: 10),
          Center(child: Text('No submitted requests yet.', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700))),
          SizedBox(height: 4),
          Center(
            child: Text(
              'Food, store, and leave requests you submit will appear here.',
              style: TextStyle(fontSize: 12.5, color: ShmsColors.textMuted),
            ),
          ),
        ],
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _myRequests.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (_, idx) {
        final r = _myRequests[idx];
        final st = '${r['status']}';
        final color = (st == 'approved' || st == 'disbursed')
            ? ShmsColors.success
            : (st == 'rejected' ? ShmsColors.danger : ShmsColors.warning);
        return Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text('${r['code']} • ${r['category']}', style: ShmsTheme.mono(size: 11.5, color: ShmsColors.textMuted)),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(6)),
                      child: Text(st.toUpperCase(), style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: color)),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                Text('${r['title']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text('${r['amount_label']}', style: ShmsTheme.mono(size: 14, color: ShmsColors.pimifoBlue, weight: FontWeight.w800)),
                const SizedBox(height: 8),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                  decoration: BoxDecoration(
                    color: ShmsColors.canvas,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    '${r['tracker_note']}  •  ${r['created_at']}',
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: color),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    if (!_canApprove && !_loading) {
      return Scaffold(
        appBar: AppBar(title: const Text('My Requests')),
        body: RefreshIndicator(
          color: ShmsColors.pimifoBlue,
          onRefresh: _load,
          child: _buildMyRequestsList(),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Approvals & Requests'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'To Approve (${_items.length})'),
            Tab(text: 'My Requests (${_myRequests.length})'),
          ],
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : TabBarView(
              controller: _tabCtrl,
              children: [
                // Pending Approvals Queue
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _items.isEmpty
                      ? ListView(
                          children: const [
                            SizedBox(height: 120),
                            Icon(Icons.check_circle_outline_rounded, size: 52, color: ShmsColors.success),
                            SizedBox(height: 10),
                            Center(child: Text('All caught up!', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800))),
                            SizedBox(height: 4),
                            Center(child: Text('No pending approvals right now.', style: TextStyle(color: ShmsColors.textMuted))),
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
                                        Text(
                                          '${item['code']} • ${item['centre']}',
                                          style: ShmsTheme.mono(size: 11.5, color: ShmsColors.textMuted, weight: FontWeight.w700),
                                        ),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(color: ShmsColors.warningBg, borderRadius: BorderRadius.circular(6)),
                                          child: Text(
                                            '${item['category']}'.toUpperCase(),
                                            style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: ShmsColors.warning),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 8),
                                    Text('${item['title']}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                                    const SizedBox(height: 4),
                                    Text(
                                      '${item['amount_label']}',
                                      style: ShmsTheme.mono(size: 17, color: ShmsColors.pimifoBlue, weight: FontWeight.w800),
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      'Requested by: ${item['requester']} (${item['requester_role'] ?? 'Staff'}) • ${item['created_at']}',
                                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: ShmsColors.navy),
                                    ),
                                    if ('${item['subtitle'] ?? ''}'.isNotEmpty) ...[
                                      const SizedBox(height: 6),
                                      Text('${item['subtitle']}', style: const TextStyle(fontSize: 13, color: ShmsColors.textMuted)),
                                    ],
                                    const SizedBox(height: 14),
                                    Row(
                                      children: [
                                        Expanded(
                                          child: OutlinedButton.icon(
                                            onPressed: () => _decide(item, 'reject'),
                                            style: OutlinedButton.styleFrom(
                                              padding: const EdgeInsets.symmetric(vertical: 13),
                                              foregroundColor: ShmsColors.danger,
                                              side: const BorderSide(color: ShmsColors.danger),
                                            ),
                                            icon: const Icon(Icons.close_rounded, size: 18),
                                            label: const Text('REJECT', style: TextStyle(fontWeight: FontWeight.w800)),
                                          ),
                                        ),
                                        const SizedBox(width: 10),
                                        Expanded(
                                          child: ElevatedButton.icon(
                                            onPressed: () => _decide(item, 'approve'),
                                            style: ElevatedButton.styleFrom(
                                              padding: const EdgeInsets.symmetric(vertical: 13),
                                              backgroundColor: ShmsColors.success,
                                            ),
                                            icon: const Icon(Icons.check_rounded, size: 18),
                                            label: const Text('APPROVE', style: TextStyle(fontWeight: FontWeight.w800)),
                                          ),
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

                // My Requests
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _buildMyRequestsList(),
                ),
              ],
            ),
    );
  }
}
