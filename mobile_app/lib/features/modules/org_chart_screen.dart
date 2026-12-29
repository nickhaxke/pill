import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class OrgChartScreen extends StatefulWidget {
  const OrgChartScreen({super.key});

  @override
  State<OrgChartScreen> createState() => _OrgChartScreenState();
}

class _OrgChartScreenState extends State<OrgChartScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _roots = [];
  Map<String, dynamic> _summary = {};
  final Set<int> _collapsed = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/organization/structure');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _roots = (data['roots'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _summary = Map<String, dynamic>.from((data['summary'] as Map?) ?? {});
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Color _levelColor(String level) {
    return switch (level) {
      'executive' => ShmsColors.navy,
      'general_management' => ShmsColors.pimifoBlue,
      'department_management' => const Color(0xFF0284C7),
      'centre_management' => const Color(0xFF4F46E5),
      'supervision' => ShmsColors.warning,
      _ => ShmsColors.textMuted,
    };
  }

  void _inspectStaff(Map<String, dynamic> node) {
    final centres = (node['centres'] as List? ?? [])
        .map((c) => '${(c as Map)['code']}')
        .join(', ');
    final scopeText = node['is_global'] == true
        ? 'HQ ALL'
        : (centres.isNotEmpty ? centres : 'No centre');

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ShmsColors.border,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          '${node['name']}',
                          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                        ),
                        Text(
                          '${node['position_title']}',
                          style: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w700,
                            color: ShmsColors.pimifoBlue,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: ShmsColors.canvas,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: ShmsColors.border),
                    ),
                    child: Text(scopeText, style: ShmsTheme.mono(size: 11)),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: ShmsColors.canvas,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: ShmsColors.border),
                ),
                child: Column(
                  children: [
                    _kv('Department', '${node['department_name']}'),
                    const SizedBox(height: 8),
                    _kv(
                      'Reports To',
                      '${node['manager_name'] ?? ''}'.isNotEmpty
                          ? '${node['manager_name']}'
                          : 'Top Executive (Root)',
                    ),
                    const SizedBox(height: 8),
                    _kv('Direct Reports', '${node['direct_reports_count'] ?? 0}'),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () => Navigator.of(ctx).pop(),
                style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.navy),
                child: const Text('Done'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _kv(String k, String v) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(k, style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
        Text(v, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
      ],
    );
  }

  Widget _buildNode(Map<String, dynamic> node, int depth) {
    final id = (node['id'] as num).toInt();
    final children = (node['children'] as List? ?? [])
        .map((e) => Map<String, dynamic>.from(e as Map))
        .toList();
    final isCollapsed = _collapsed.contains(id);
    final accent = _levelColor('${node['hierarchy_level'] ?? 'staff'}');

    return Padding(
      padding: EdgeInsets.only(left: depth > 0 ? 18 : 0, bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Card(
            child: InkWell(
              onTap: () => _inspectStaff(node),
              borderRadius: BorderRadius.circular(16),
              child: Container(
                decoration: BoxDecoration(
                  border: Border(left: BorderSide(color: accent, width: 4)),
                  borderRadius: BorderRadius.circular(16),
                ),
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${node['name']}',
                            style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${node['position_title']}  •  ${node['department_name']}',
                            style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                          ),
                        ],
                      ),
                    ),
                    if (children.isNotEmpty)
                      InkWell(
                        onTap: () {
                          setState(() {
                            if (isCollapsed) {
                              _collapsed.remove(id);
                            } else {
                              _collapsed.add(id);
                            }
                          });
                        },
                        borderRadius: BorderRadius.circular(10),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                          decoration: BoxDecoration(
                            color: ShmsColors.canvas,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: ShmsColors.border),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text('${children.length}', style: ShmsTheme.mono(size: 11)),
                              Icon(
                                isCollapsed ? Icons.keyboard_arrow_right_rounded : Icons.keyboard_arrow_down_rounded,
                                size: 16,
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ),
          if (children.isNotEmpty && !isCollapsed) ...[
            const SizedBox(height: 8),
            ...children.map((child) => _buildNode(child, depth + 1)),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Live Organization Chart'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: Center(
              child: Text(
                '${_summary['total_staff'] ?? 0} Staff',
                style: ShmsTheme.mono(size: 11.5, color: ShmsColors.pimifoBlue),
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
            : ListView(
                padding: const EdgeInsets.all(16),
                children: _roots.map((r) => _buildNode(r, 0)).toList(),
              ),
      ),
    );
  }
}
