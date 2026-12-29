import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import 'reception_arrival_screen.dart';
import 'reception_intake_detail_screen.dart';

class ReceptionInquiriesScreen extends StatefulWidget {
  const ReceptionInquiriesScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<ReceptionInquiriesScreen> createState() => _ReceptionInquiriesScreenState();
}

class _ReceptionInquiriesScreenState extends State<ReceptionInquiriesScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  final _searchCtrl = TextEditingController();
  Timer? _debounce;

  bool _loading = true;
  String _stageFilter = 'all';
  Map<String, dynamic> _kpis = {};
  List<Map<String, dynamic>> _centres = [];
  Map<String, List<String>> _lookups = {};
  List<Map<String, dynamic>> _intakes = [];
  List<Map<String, dynamic>> _inquiries = [];
  List<Map<String, dynamic>> _readyForBed = [];
  List<Map<String, dynamic>> _availableBeds = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 3, vsync: this);
    _tabCtrl.addListener(() {
      if (mounted) setState(() {});
    });
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchCtrl.dispose();
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get(
        '/reception/workspace',
        queryParameters: {
          if (_stageFilter != 'all') 'stage': _stageFilter,
          if (_searchCtrl.text.trim().isNotEmpty) 'q': _searchCtrl.text.trim(),
        },
      );
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        final rawLookups = (data['lookups'] as Map?) ?? {};
        final parsedLookups = <String, List<String>>{};
        rawLookups.forEach((k, v) {
          parsedLookups['$k'] = (v as List? ?? []).map((e) => '$e').toList();
        });

        setState(() {
          _kpis = Map<String, dynamic>.from((data['kpis'] as Map?) ?? {});
          _centres = (data['centres'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _lookups = parsedLookups;
          _intakes = (data['intakes'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _inquiries = (data['inquiries'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _loading = false;
        });
      }
      // Also load intakes ready for bed allocation (if user has admissions.manage)
      try {
        final readyResp = await ShmsApiClient.instance.dio.get('/admissions/ready');
        final rd = readyResp.data;
        if (rd is Map<String, dynamic> && rd['ok'] == true && mounted) {
          setState(() {
            _readyForBed = (rd['ready_intakes'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
            _availableBeds = (rd['available_beds'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          });
        }
      } catch (_) {}
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openAssignBedModal(Map<String, dynamic> intake) async {
    final centreId = (intake['centre_id'] as num?)?.toInt();
    final centreBeds = _availableBeds.where((b) => (b['centre_id'] as num?)?.toInt() == centreId).toList();
    if (centreBeds.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.danger, content: Text('No available beds in this centre. Add a bed in Settings first.')),
      );
      return;
    }

    int bedId = (centreBeds.first['id'] as num).toInt();
    int months = 3;
    bool saving = false;

    final done = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: Padding(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('Assign Bed & Admit — ${intake['client_name']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text('${intake['intake_ref']} • ${intake['centre_code']}', style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
                const SizedBox(height: 14),
                DropdownButtonFormField<int>(
                  initialValue: bedId,
                  decoration: const InputDecoration(labelText: 'Select Available Room & Bed *'),
                  items: centreBeds
                      .map((b) => DropdownMenuItem<int>(
                            value: (b['id'] as num).toInt(),
                            child: Text('${b['label']}'),
                          ))
                      .toList(),
                  onChanged: (v) => setM(() => bedId = v ?? bedId),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<int>(
                  initialValue: months,
                  decoration: const InputDecoration(labelText: 'Planned Program Duration'),
                  items: const [
                    DropdownMenuItem(value: 1, child: Text('1 Month')),
                    DropdownMenuItem(value: 3, child: Text('3 Months (90 Days)')),
                    DropdownMenuItem(value: 6, child: Text('6 Months')),
                    DropdownMenuItem(value: 12, child: Text('12 Months')),
                  ],
                  onChanged: (v) => setM(() => months = v ?? 3),
                ),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                  onPressed: saving
                      ? null
                      : () async {
                          setM(() => saving = true);
                          try {
                            final resp = await ShmsApiClient.instance.dio.post('/admissions/assign-bed', data: {
                              'admission_intake_id': intake['id'],
                              'bed_id': bedId,
                              'planned_months': months,
                            });
                            final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Client admitted.';
                            if (ctx.mounted) Navigator.of(ctx).pop(msg);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Confirm Bed & Admit Client'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (done != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: ShmsColors.success, content: Text(done)));
      _load();
    }
  }

  void _onSearchChanged(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), _load);
  }

  Future<void> _openReceiveClient({Map<String, dynamic>? fromInquiry}) async {
    HapticFeedback.lightImpact();
    final res = await Navigator.of(context).push<Map<String, dynamic>>(
      MaterialPageRoute(
        builder: (_) => ReceptionArrivalScreen(
          centres: _centres,
          lookups: _lookups,
          fromInquiry: fromInquiry,
        ),
      ),
    );
    if (res?['saved'] == true) {
      await _load();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: ShmsColors.success,
            content: Text('${res?['message'] ?? 'Client arrival recorded.'}'),
          ),
        );
      }
    }
  }

  Future<void> _openCreateInquiryModal() async {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final aliasCtrl = TextEditingController();
    final notesCtrl = TextEditingController();
    int? centreId = _centres.isNotEmpty ? (_centres.first['id'] as num?)?.toInt() : null;
    String channel = 'phone';
    String relationship = (_lookups['relationships']?.isNotEmpty ?? false)
        ? _lookups['relationships']!.first
        : 'Mother';
    String substance = (_lookups['substances']?.isNotEmpty ?? false)
        ? _lookups['substances']!.first
        : 'Alcohol';
    bool saving = false;

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(
              20,
              16,
              20,
              MediaQuery.of(ctx).viewInsets.bottom + 20,
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Log Reception Inquiry', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 14),
                if (_centres.isNotEmpty) ...[
                  DropdownButtonFormField<int>(
                    initialValue: centreId,
                    decoration: const InputDecoration(labelText: 'Centre *'),
                    items: _centres
                        .map((c) => DropdownMenuItem<int>(
                              value: (c['id'] as num).toInt(),
                              child: Text('${c['code']} — ${c['name']}'),
                            ))
                        .toList(),
                    onChanged: (v) => setModalState(() => centreId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Caller Name *')),
                const SizedBox(height: 10),
                TextField(
                  controller: phoneCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(labelText: 'Caller Phone *'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: relationship,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Relationship'),
                        items: (_lookups['relationships'] ?? ['Mother', 'Father', 'Spouse', 'Sibling', 'Other'])
                            .map((r) => DropdownMenuItem(value: r, child: Text(r)))
                            .toList(),
                        onChanged: (v) => setModalState(() => relationship = v ?? relationship),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: channel,
                        decoration: const InputDecoration(labelText: 'Channel'),
                        items: const [
                          DropdownMenuItem(value: 'phone', child: Text('Phone Call')),
                          DropdownMenuItem(value: 'walk_in', child: Text('Walk-In')),
                          DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                          DropdownMenuItem(value: 'referral', child: Text('Referral')),
                        ],
                        onChanged: (v) => setModalState(() => channel = v ?? 'phone'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: aliasCtrl,
                        decoration: const InputDecoration(labelText: 'Client Alias / Name'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: substance,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Substance'),
                        items: (_lookups['substances'] ?? ['Alcohol', 'Heroin', 'Cannabis / Bhang', 'Other'])
                            .map((s) => DropdownMenuItem(value: s, child: Text(s)))
                            .toList(),
                        onChanged: (v) => setModalState(() => substance = v ?? substance),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Notes')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (nameCtrl.text.trim().isEmpty || phoneCtrl.text.trim().isEmpty) return;
                          setModalState(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/reception/inquiries', data: {
                              if (centreId != null) 'centre_id': centreId,
                              'caller_name': nameCtrl.text.trim(),
                              'caller_phone': phoneCtrl.text.trim(),
                              'relationship': relationship,
                              'channel': channel,
                              if (aliasCtrl.text.trim().isNotEmpty) 'client_alias': aliasCtrl.text.trim(),
                              'substance_concern': substance,
                              'notes': notesCtrl.text.trim(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setModalState(() => saving = false);
                          }
                        },
                  child: saving
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Save Inquiry'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true) {
      _load();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.success, content: Text('Reception inquiry logged.')),
        );
      }
    }
  }

  Future<void> _callPhone(String phone) async {
    final cleaned = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    if (cleaned.isEmpty) return;
    final uri = Uri(scheme: 'tel', path: cleaned);
    if (await canLaunchUrl(uri)) await launchUrl(uri);
  }

  Color _stageColor(String stage, bool emergency) {
    if (emergency || stage == 'emergency_hold') return ShmsColors.danger;
    if (stage == 'admitted') return ShmsColors.success;
    if (stage == 'draft' || stage == 'pending_documentation') return ShmsColors.warning;
    return ShmsColors.pimifoBlue;
  }

  @override
  Widget build(BuildContext context) {
    final onInquiriesTab = _tabCtrl.index == 1;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Reception & Intake'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Arrivals (${_intakes.length})'),
            Tab(text: 'Inquiries (${_inquiries.length})'),
            Tab(text: 'Bed Ready (${_readyForBed.length})'),
          ],
        ),
      ),
      floatingActionButton: _tabCtrl.index == 2
          ? null
          : FloatingActionButton.extended(
              onPressed: onInquiriesTab ? _openCreateInquiryModal : () => _openReceiveClient(),
              backgroundColor: ShmsColors.pimifoBlue,
              foregroundColor: Colors.white,
              icon: Icon(onInquiriesTab ? Icons.phone_callback_rounded : Icons.person_add_alt_1_rounded),
              label: Text(
                onInquiriesTab ? 'Log Inquiry' : 'Receive Client',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
      body: TabBarView(
        controller: _tabCtrl,
        children: [
          // TAB 1: Arrivals Queue
          RefreshIndicator(
            color: ShmsColors.pimifoBlue,
            onRefresh: _load,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              children: [
                // 4 Solid KPI tiles
                Row(
                  children: [
                    _KpiMini(label: 'Today', value: '${_kpis['today'] ?? 0}', color: ShmsColors.navy),
                    const SizedBox(width: 8),
                    _KpiMini(label: 'In Progress', value: '${_kpis['in_progress'] ?? 0}', color: ShmsColors.pimifoBlue),
                    const SizedBox(width: 8),
                    _KpiMini(label: 'Handed Over', value: '${_kpis['completed_handovers'] ?? 0}', color: ShmsColors.success),
                    const SizedBox(width: 8),
                    _KpiMini(label: 'Emergency', value: '${_kpis['emergency_alerts'] ?? 0}', color: ShmsColors.danger),
                  ],
                ),
                const SizedBox(height: 12),

                TextField(
                  controller: _searchCtrl,
                  onChanged: _onSearchChanged,
                  decoration: const InputDecoration(
                    hintText: 'Search intake ref, client name, phone...',
                    prefixIcon: Icon(Icons.search_rounded, size: 20),
                  ),
                ),
                const SizedBox(height: 10),

                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      for (final f in const [
                        ('all', 'All'),
                        ('needs_action', 'Drafts'),
                        ('in_progress', 'In Progress'),
                        ('emergency', 'Emergency'),
                        ('completed', 'Completed'),
                      ])
                        Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: ChoiceChip(
                            label: Text(f.$2),
                            selected: _stageFilter == f.$1,
                            selectedColor: ShmsColors.navy,
                            labelStyle: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: _stageFilter == f.$1 ? Colors.white : ShmsColors.textPrimary,
                            ),
                            onSelected: (_) {
                              setState(() => _stageFilter = f.$1);
                              _load();
                            },
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),

                if (_loading)
                  const Padding(
                    padding: EdgeInsets.only(top: 60),
                    child: Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue)),
                  )
                else if (_intakes.isEmpty)
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(
                        children: [
                          const Icon(Icons.how_to_reg_outlined, size: 42, color: ShmsColors.textMuted),
                          const SizedBox(height: 10),
                          const Text(
                            'No client arrivals in this filter yet.',
                            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                          ),
                          const SizedBox(height: 6),
                          const Text(
                            'Tap "Receive Client" below to register a new arrival and hand over to Clinical Team.',
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                          ),
                          const SizedBox(height: 14),
                          ElevatedButton.icon(
                            onPressed: () => _openReceiveClient(),
                            icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                            label: const Text('Receive New Client'),
                          ),
                        ],
                      ),
                    ),
                  )
                else
                  ..._intakes.map((intake) {
                    final emergency = intake['emergency_flag'] == true;
                    final stageColor = _stageColor('${intake['intake_stage']}', emergency);
                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: InkWell(
                        borderRadius: BorderRadius.circular(16),
                        onTap: () async {
                          await Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => ReceptionIntakeDetailScreen(
                                intakeId: (intake['id'] as num).toInt(),
                                centres: _centres,
                                lookups: _lookups,
                              ),
                            ),
                          );
                          _load();
                        },
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    '${intake['intake_ref']}  •  ${intake['centre_code']}',
                                    style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w700),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                    decoration: BoxDecoration(
                                      color: stageColor.withValues(alpha: 0.12),
                                      borderRadius: BorderRadius.circular(6),
                                    ),
                                    child: Text(
                                      emergency ? 'EMERGENCY' : '${intake['stage_label']}',
                                      style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: stageColor),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${intake['client_name']}',
                                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 3),
                              Text(
                                '${intake['client_code']}  •  ${intake['arrival_at']}'
                                '${'${intake['guardian_name'] ?? ''}'.isNotEmpty ? '  •  Kin: ${intake['guardian_name']}' : ''}',
                                style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  }),
              ],
            ),
          ),

          // TAB 2: Inquiries Register
          RefreshIndicator(
            color: ShmsColors.pimifoBlue,
            onRefresh: _load,
            child: _loading
                ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
                : _inquiries.isEmpty
                    ? ListView(
                        children: const [
                          SizedBox(height: 120),
                          Center(child: Text('No reception inquiries yet.', style: TextStyle(color: ShmsColors.textMuted))),
                        ],
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                        itemCount: _inquiries.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (_, idx) {
                          final inq = _inquiries[idx];
                          final canConvert = inq['can_convert'] == true;
                          return Card(
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Text(
                                        '${inq['ref_code']}  •  ${inq['centre_code']}',
                                        style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w700),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: ShmsColors.canvas,
                                          borderRadius: BorderRadius.circular(6),
                                          border: Border.all(color: ShmsColors.border),
                                        ),
                                        child: Text(
                                          '${inq['status']}'.toUpperCase(),
                                          style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    '${inq['caller_name']}'
                                    '${'${inq['relationship'] ?? ''}'.isNotEmpty ? ' (${inq['relationship']})' : ''}',
                                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    '${inq['caller_phone']}  •  ${inq['channel']}  •  ${inq['substance_concern']}',
                                    style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                                  ),
                                  if ('${inq['notes'] ?? ''}'.isNotEmpty) ...[
                                    const SizedBox(height: 6),
                                    Text('${inq['notes']}', style: const TextStyle(fontSize: 12)),
                                  ],
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      OutlinedButton.icon(
                                        onPressed: () => _callPhone('${inq['caller_phone'] ?? ''}'),
                                        icon: const Icon(Icons.phone_outlined, size: 16),
                                        label: const Text('Call'),
                                      ),
                                      const SizedBox(width: 8),
                                      if (canConvert)
                                        Expanded(
                                          child: ElevatedButton.icon(
                                            onPressed: () => _openReceiveClient(fromInquiry: inq),
                                            icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
                                            label: const Text('Convert to Arrival'),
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

          // TAB 3: Ready for Bed Allocation (Stage 6)
          RefreshIndicator(
            color: ShmsColors.pimifoBlue,
            onRefresh: _load,
            child: _readyForBed.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 120),
                      Center(
                        child: Text(
                          'No cleared intakes awaiting bed assignment.',
                          style: TextStyle(color: ShmsColors.textMuted),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _readyForBed.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final item = _readyForBed[idx];
                      return Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('${item['client_name']}', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                    const SizedBox(height: 2),
                                    Text(
                                      '${item['intake_ref']} • ${item['centre_code']}',
                                      style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted),
                                    ),
                                  ],
                                ),
                              ),
                              ElevatedButton.icon(
                                style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                                onPressed: () => _openAssignBedModal(item),
                                icon: const Icon(Icons.bed_outlined, size: 17),
                                label: const Text('Assign Bed'),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}

class _KpiMini extends StatelessWidget {
  const _KpiMini({required this.label, required this.value, required this.color});

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ShmsColors.border),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: ShmsTheme.mono(size: 16, color: color, weight: FontWeight.w800),
            ),
            const SizedBox(height: 2),
            Text(
              label,
              style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: ShmsColors.textMuted),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}
