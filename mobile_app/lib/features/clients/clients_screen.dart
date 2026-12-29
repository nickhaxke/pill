import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../clinical/clinical_screen.dart';
import 'client_detail_screen.dart';
import 'reception_inquiries_screen.dart';

class ClientsScreen extends StatefulWidget {
  const ClientsScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<ClientsScreen> createState() => _ClientsScreenState();
}

class _ClientsScreenState extends State<ClientsScreen> {
  final _searchCtrl = TextEditingController();
  Timer? _debounce;
  bool _loading = true;
  String _status = 'all';
  List<Map<String, dynamic>> _clients = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get(
        '/clients',
        queryParameters: {
          if (_searchCtrl.text.trim().isNotEmpty) 'q': _searchCtrl.text.trim(),
          if (_status != 'all') 'status': _status,
        },
      );
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _clients = (data['clients'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _onSearchChanged(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), _load);
  }

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).take(2).toList();
    if (parts.isEmpty) return 'C';
    return parts.map((e) => e[0].toUpperCase()).join();
  }

  @override
  Widget build(BuildContext context) {
    final perms = (widget.user['permissions'] as List? ?? []).map((e) => '$e').toList();
    final canReception = perms.contains('reception.manage') || perms.contains('admissions.manage');
    final canClinical = widget.user['can_view_clinical'] == true;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Clients'),
        actions: [
          if (canReception)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: TextButton.icon(
                onPressed: () {
                  HapticFeedback.lightImpact();
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => ReceptionInquiriesScreen(user: widget.user),
                    ),
                  );
                },
                icon: const Icon(Icons.how_to_reg_outlined, size: 18),
                label: const Text('Reception', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            )
          else if (canClinical)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: TextButton.icon(
                onPressed: () {
                  HapticFeedback.lightImpact();
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => ClinicalScreen(user: widget.user),
                    ),
                  );
                },
                icon: const Icon(Icons.medical_services_outlined, size: 18),
                label: const Text('Clinical', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
            child: Column(
              children: [
                TextField(
                  controller: _searchCtrl,
                  onChanged: _onSearchChanged,
                  decoration: const InputDecoration(
                    hintText: 'Search by name, code or phone...',
                    prefixIcon: Icon(Icons.search_rounded, size: 20),
                  ),
                ),
                const SizedBox(height: 10),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      for (final opt in const [
                        ('all', 'All'),
                        ('admitted', 'Admitted'),
                        ('opd', 'OPD'),
                        ('discharged', 'Discharged'),
                      ])
                        Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: ChoiceChip(
                            label: Text(opt.$2),
                            selected: _status == opt.$1,
                            selectedColor: ShmsColors.navy,
                            labelStyle: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: _status == opt.$1 ? Colors.white : ShmsColors.textPrimary,
                            ),
                            backgroundColor: ShmsColors.canvas,
                            side: const BorderSide(color: ShmsColors.border),
                            showCheckmark: false,
                            onSelected: (_) {
                              setState(() => _status = opt.$1);
                              _load();
                            },
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: ShmsColors.border),
          Expanded(
            child: RefreshIndicator(
              color: ShmsColors.pimifoBlue,
              onRefresh: _load,
              child: _loading
                  ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
                  : _clients.isEmpty
                      ? ListView(
                          children: const [
                            SizedBox(height: 110),
                            Center(
                              child: Column(
                                children: [
                                  Icon(Icons.people_outline_rounded, size: 42, color: ShmsColors.textMuted),
                                  SizedBox(height: 10),
                                  Text(
                                    'No clients found',
                                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                  ),
                                  SizedBox(height: 4),
                                  Text(
                                    'Admitted residents and OPD clients will appear here.',
                                    style: TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _clients.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final c = _clients[idx];
                            final cleared = c['is_cleared'] == true;
                            final bal = (c['balance'] as num?)?.toDouble() ?? 0;
                            return Card(
                              child: InkWell(
                                borderRadius: BorderRadius.circular(16),
                                onTap: () {
                                  HapticFeedback.selectionClick();
                                  Navigator.of(context).push(
                                    MaterialPageRoute<void>(
                                      builder: (_) => ClientDetailScreen(
                                        clientId: (c['id'] as num).toInt(),
                                        initialName: '${c['full_name']}',
                                      ),
                                    ),
                                  );
                                },
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Row(
                                    children: [
                                      Container(
                                        width: 42,
                                        height: 42,
                                        decoration: BoxDecoration(
                                          color: ShmsColors.navy,
                                          borderRadius: BorderRadius.circular(12),
                                        ),
                                        alignment: Alignment.center,
                                        child: Text(
                                          _initials('${c['full_name']}'),
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontWeight: FontWeight.w800,
                                            fontSize: 13,
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 12),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              '${c['full_name']}',
                                              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              '${c['client_code']}  •  ${c['room_bed']}',
                                              style: ShmsTheme.mono(
                                                size: 11,
                                                color: ShmsColors.textMuted,
                                                weight: FontWeight.w500,
                                              ),
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                          ],
                                        ),
                                      ),
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                            decoration: BoxDecoration(
                                              color: ShmsColors.pimifoBlue.withValues(alpha: 0.1),
                                              borderRadius: BorderRadius.circular(6),
                                            ),
                                            child: Text(
                                              '${c['status']}'.toUpperCase(),
                                              style: const TextStyle(
                                                fontSize: 10,
                                                fontWeight: FontWeight.w800,
                                                color: ShmsColors.pimifoBlue,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            cleared ? 'Cleared' : 'TZS ${bal.toStringAsFixed(0)}',
                                            style: ShmsTheme.mono(
                                              size: 10.5,
                                              color: cleared ? ShmsColors.success : ShmsColors.danger,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
            ),
          ),
        ],
      ),
    );
  }
}
