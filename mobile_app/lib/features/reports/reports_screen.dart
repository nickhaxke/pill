import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ReportsScreen extends StatefulWidget {
  const ReportsScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<ReportsScreen> createState() => _ReportsScreenState();
}

class _ReportsScreenState extends State<ReportsScreen> {
  bool _loading = true;
  String _category = 'All';
  Map<String, dynamic> _kpis = {};
  List<Map<String, dynamic>> _reports = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/reports/hub');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _kpis = Map<String, dynamic>.from((data['kpis'] as Map?) ?? {});
          _reports = (data['reports'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openReport(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null && await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _category == 'All'
        ? _reports
        : _reports.where((r) => '${r['category']}' == _category).toList();

    return Scaffold(
      appBar: AppBar(title: const Text('Reports Hub (20)')),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : RefreshIndicator(
              color: ShmsColors.pimifoBlue,
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Row(
                    children: [
                      _RptKpi('Residents', '${_kpis['active_residents'] ?? 0}', ShmsColors.navy),
                      const SizedBox(width: 8),
                      _RptKpi('Admissions', '${_kpis['total_admissions'] ?? 0}', ShmsColors.pimifoBlue),
                      const SizedBox(width: 8),
                      _RptKpi('Low Stock', '${_kpis['low_stock_count'] ?? 0}', ShmsColors.danger),
                    ],
                  ),
                  const SizedBox(height: 12),
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        for (final cat in const ['All', 'Operations', 'Clinical', 'Finance', 'Inventory', 'Executive'])
                          Padding(
                            padding: const EdgeInsets.only(right: 8),
                            child: ChoiceChip(
                              label: Text(cat),
                              selected: _category == cat,
                              selectedColor: ShmsColors.navy,
                              labelStyle: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _category == cat ? Colors.white : ShmsColors.textPrimary,
                              ),
                              onSelected: (_) => setState(() => _category = cat),
                            ),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  ...filtered.map((r) => Card(
                        margin: const EdgeInsets.only(bottom: 10),
                        child: ListTile(
                          leading: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
                            decoration: BoxDecoration(
                              color: ShmsColors.canvas,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: ShmsColors.border),
                            ),
                            child: Text(
                              '${r['code']}',
                              style: ShmsTheme.mono(size: 11, color: ShmsColors.pimifoBlue, weight: FontWeight.w800),
                            ),
                          ),
                          title: Text('${r['title']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                          subtitle: Text('${r['category']}', style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted)),
                          trailing: const Icon(Icons.open_in_new_rounded, size: 18, color: ShmsColors.pimifoBlue),
                          onTap: () => _openReport('${r['url'] ?? ''}'),
                        ),
                      )),
                ],
              ),
            ),
    );
  }
}

class _RptKpi extends StatelessWidget {
  const _RptKpi(this.label, this.value, this.color);

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ShmsColors.border),
        ),
        child: Column(
          children: [
            Text(value, style: ShmsTheme.mono(size: 16, color: color, weight: FontWeight.w800)),
            const SizedBox(height: 2),
            Text(label, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: ShmsColors.textMuted)),
          ],
        ),
      ),
    );
  }
}
