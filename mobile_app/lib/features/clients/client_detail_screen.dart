import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ClientDetailScreen extends StatefulWidget {
  const ClientDetailScreen({
    super.key,
    required this.clientId,
    required this.initialName,
  });

  final int clientId;
  final String initialName;

  @override
  State<ClientDetailScreen> createState() => _ClientDetailScreenState();
}

class _ClientDetailScreenState extends State<ClientDetailScreen> {
  bool _loading = true;
  Map<String, dynamic>? _client;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/clients/${widget.clientId}');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _client = Map<String, dynamic>.from(data['client'] as Map);
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _callPhone(String phone) async {
    final clean = phone.trim();
    if (clean.isEmpty) return;
    final uri = Uri.parse('tel:$clean');
    await launchUrl(uri);
  }

  Future<void> _openAssignBedDirect(Map latestIntake) async {
    try {
      final resp = await ShmsApiClient.instance.dio.get('/admissions/ready');
      final data = resp.data;
      if (data is! Map<String, dynamic> || data['ok'] != true || !mounted) return;
      final beds = (data['available_beds'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
      if (beds.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: ShmsColors.warning,
            content: Text('No available beds found. Go to Modules -> Settings & Centres -> Add Room & Beds first.'),
          ),
        );
        return;
      }

      int bedId = (beds.first['id'] as num).toInt();
      int months = 3;
      bool saving = false;

      final msg = await showModalBottomSheet<String>(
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
                  Text('Assign Bed — ${_client?['full_name'] ?? ''}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<int>(
                    initialValue: bedId,
                    decoration: const InputDecoration(labelText: 'Select Available Bed *'),
                    items: beds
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
                              final r = await ShmsApiClient.instance.dio.post('/admissions/assign-bed', data: {
                                'admission_intake_id': latestIntake['id'],
                                'bed_id': bedId,
                                'planned_months': months,
                              });
                              final m = (r.data is Map ? r.data['message'] : null)?.toString() ?? 'Client admitted.';
                              if (ctx.mounted) Navigator.of(ctx).pop(m);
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

      if (msg != null && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: ShmsColors.success, content: Text(msg)));
        _load();
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.danger, content: Text('Only authorized Admissions staff can assign beds.')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = _client;
    final adm = c?['admission'] as Map?;
    final latestIntake = c?['latest_intake'] as Map?;
    final billing = c?['billing'] as Map?;
    final guardians = (c?['guardians'] as List?) ?? [];
    final clinical = c?['clinical_summary'] as Map?;

    return Scaffold(
      appBar: AppBar(title: Text(c != null ? '${c['full_name']}' : widget.initialName)),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : c == null
              ? const Center(child: Text('Client record unavailable.'))
              : RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      // Profile & Admission Card
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    '${c['client_code']}',
                                    style: ShmsTheme.mono(size: 12.5, color: ShmsColors.pimifoBlue),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: ShmsColors.canvas,
                                      borderRadius: BorderRadius.circular(8),
                                      border: Border.all(color: ShmsColors.border),
                                    ),
                                    child: Text(
                                      '${c['status']}'.toUpperCase(),
                                      style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 12),
                              _row(
                                'Centre',
                                adm != null
                                    ? '${adm['centre_name']} (${adm['centre_code']})'
                                    : ('${c['centre_name'] ?? 'Unassigned'}' != 'Unassigned'
                                        ? '${c['centre_name']} (${c['centre_code']})'
                                        : 'Unassigned'),
                              ),
                              if (latestIntake != null && adm == null)
                                _row('Intake Stage', '${latestIntake['stage_label']} (${latestIntake['intake_ref']})'),
                              _row('Accommodation', adm != null ? '${adm['room_bed']}' : 'No active bed'),
                              _row('Admitted On', adm != null ? '${adm['admitted_at'] ?? '—'}' : '—'),
                              _row('Expected Discharge', adm != null ? '${adm['expected_discharge_at'] ?? '—'}' : '—'),
                              _row('Phone', '${c['phone'] ?? '—'}'),
                              if (adm == null && latestIntake != null && '${latestIntake['intake_stage']}' == 'ready_for_bed') ...[
                                const SizedBox(height: 12),
                                SizedBox(
                                  width: double.infinity,
                                  child: ElevatedButton.icon(
                                    style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                                    onPressed: () => _openAssignBedDirect(latestIntake),
                                    icon: const Icon(Icons.bed_outlined, size: 18),
                                    label: const Text('Assign Bed & Admit Now'),
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),

                      // Billing Summary
                      if (billing != null) ...[
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    const Text('Billing Balance', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                    Text(
                                      billing['is_cleared'] == true
                                          ? 'CLEARED'
                                          : 'TZS ${((billing['total_balance'] as num?) ?? 0).toStringAsFixed(0)}',
                                      style: ShmsTheme.mono(
                                        size: 13.5,
                                        color: billing['is_cleared'] == true ? ShmsColors.success : ShmsColors.danger,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                ...((billing['recent_invoices'] as List?) ?? []).take(4).map((inv) {
                                  final m = inv as Map;
                                  return Padding(
                                    padding: const EdgeInsets.only(top: 6),
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text('${m['invoice_no']}', style: ShmsTheme.mono(size: 11.5, color: ShmsColors.textMuted)),
                                        Text(
                                          '${m['status']}'.toUpperCase(),
                                          style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
                                        ),
                                      ],
                                    ),
                                  );
                                }),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],

                      // Guardians with 1-Tap Call
                      if (guardians.isNotEmpty) ...[
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('Guardians / Next of Kin', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 10),
                                ...guardians.map((g) {
                                  final gm = g as Map;
                                  final phone = '${gm['phone'] ?? ''}';
                                  return ListTile(
                                    contentPadding: EdgeInsets.zero,
                                    title: Text('${gm['full_name']}', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                                    subtitle: Text('${gm['relationship']}  •  $phone', style: const TextStyle(fontSize: 11.5)),
                                    trailing: phone.isNotEmpty
                                        ? IconButton(
                                            onPressed: () => _callPhone(phone),
                                            icon: const Icon(Icons.call_rounded, color: ShmsColors.pimifoBlue),
                                          )
                                        : null,
                                  );
                                }),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],

                      // Clinical Summary (Option A: ONLY rendered when API authorizes clinical role)
                      if (clinical != null)
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('Clinical Summary (PHI)', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: ShmsColors.pimifoBlue)),
                                const SizedBox(height: 10),
                                _row('Primary Substance', '${clinical['primary_substance']}'),
                                _row('Allergies', '${clinical['allergies']}'),
                                _row('Chronic Conditions', '${clinical['chronic_conditions']}'),
                              ],
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
    );
  }

  Widget _row(String k, String v) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(k, style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              v,
              textAlign: TextAlign.end,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}
