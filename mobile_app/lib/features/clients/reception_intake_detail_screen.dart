import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import 'reception_arrival_screen.dart';

class ReceptionIntakeDetailScreen extends StatefulWidget {
  const ReceptionIntakeDetailScreen({
    super.key,
    required this.intakeId,
    required this.centres,
    required this.lookups,
  });

  final int intakeId;
  final List<Map<String, dynamic>> centres;
  final Map<String, List<String>> lookups;

  @override
  State<ReceptionIntakeDetailScreen> createState() => _ReceptionIntakeDetailScreenState();
}

class _ReceptionIntakeDetailScreenState extends State<ReceptionIntakeDetailScreen> {
  bool _loading = true;
  bool _acting = false;
  Map<String, dynamic>? _intake;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/reception/intakes/${widget.intakeId}');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _intake = Map<String, dynamic>.from(data['intake'] as Map);
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _callPhone(String phone) async {
    final cleaned = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    if (cleaned.isEmpty) return;
    final uri = Uri(scheme: 'tel', path: cleaned);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  Future<void> _runPostAction({
    required String endpoint,
    required Map<String, dynamic> body,
  }) async {
    setState(() => _acting = true);
    try {
      final resp = await ShmsApiClient.instance.dio.post(endpoint, data: body);
      final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Updated successfully.';
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: ShmsColors.success, content: Text(msg)),
        );
      }
      await _load();
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.danger, content: Text('Action failed. Please try again.')),
        );
      }
    } finally {
      if (mounted) setState(() => _acting = false);
    }
  }

  Future<void> _promptTextAction({
    required String title,
    required String fieldLabel,
    required String confirmLabel,
    required Color color,
    required String endpoint,
    required String bodyKey,
    bool requiredField = true,
  }) async {
    final ctrl = TextEditingController();
    final val = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        content: TextField(
          controller: ctrl,
          maxLines: 3,
          autofocus: true,
          decoration: InputDecoration(labelText: fieldLabel),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: color),
            onPressed: () {
              final text = ctrl.text.trim();
              if (requiredField && text.isEmpty) return;
              Navigator.of(ctx).pop(text);
            },
            child: Text(confirmLabel),
          ),
        ],
      ),
    );
    if (val != null) {
      await _runPostAction(endpoint: endpoint, body: {bodyKey: val});
    }
  }

  Future<void> _promptGmDecision() async {
    String decision = 'approved';
    final reasonCtrl = TextEditingController();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDState) => AlertDialog(
          title: const Text('GM Admission Decision', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: decision,
                decoration: const InputDecoration(labelText: 'Decision'),
                items: const [
                  DropdownMenuItem(value: 'approved', child: Text('Approve for Admission')),
                  DropdownMenuItem(value: 'pending_assessment', child: Text('Pending Further Assessment')),
                  DropdownMenuItem(value: 'pending_documentation', child: Text('Pending Documentation')),
                  DropdownMenuItem(value: 'external_medical_referral', child: Text('External Medical Referral')),
                  DropdownMenuItem(value: 'not_approved', child: Text('Not Approved')),
                ],
                onChanged: (v) => setDState(() => decision = v ?? 'approved'),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: reasonCtrl,
                maxLines: 2,
                decoration: const InputDecoration(labelText: 'Decision Notes'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Cancel')),
            ElevatedButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              child: const Text('Save Decision'),
            ),
          ],
        ),
      ),
    );

    if (confirmed == true) {
      await _runPostAction(
        endpoint: '/reception/intakes/${widget.intakeId}/decide',
        body: {
          'decision_status': decision,
          'decision_reason': reasonCtrl.text.trim(),
        },
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final intake = _intake;
    final perms = (intake?['permissions'] as Map?) ?? {};
    final cd = intake?['client_details'] as Map<String, dynamic>?;
    final guardian = intake?['guardian'] as Map<String, dynamic>?;
    final sponsor = intake?['sponsor'] as Map<String, dynamic>?;
    final timeline = (intake?['timeline'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();

    return Scaffold(
      appBar: AppBar(
        title: Text(intake != null ? '${intake['intake_ref']}' : 'Intake Detail'),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : intake == null
              ? const Center(child: Text('Intake record not found.'))
              : RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      if (intake['emergency_flag'] == true)
                        Container(
                          margin: const EdgeInsets.only(bottom: 12),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: ShmsColors.danger,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.emergency_rounded, color: Colors.white),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  'EMERGENCY ALERT: ${intake['emergency_notes']}',
                                  style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w700),
                                ),
                              ),
                            ],
                          ),
                        ),

                      // Header Summary Card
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
                                    '${intake['intake_ref']}',
                                    style: ShmsTheme.mono(size: 12, color: ShmsColors.pimifoBlue, weight: FontWeight.w700),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                    decoration: BoxDecoration(
                                      color: ShmsColors.navy,
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: Text(
                                      '${intake['stage_label']}',
                                      style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),
                              Text(
                                '${intake['client_name']}',
                                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${intake['client_code']}  •  ${intake['centre_code']} (${intake['centre_name']})',
                                style: const TextStyle(fontSize: 12.5, color: ShmsColors.textMuted),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'Arrived: ${intake['arrival_at']}  •  By ${intake['created_by']}',
                                style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),

                      // Action Buttons
                      if (!_acting &&
                          (perms['can_edit'] == true ||
                              perms['can_emergency'] == true ||
                              perms['can_recommend'] == true ||
                              perms['can_decide'] == true ||
                              perms['can_withdraw'] == true))
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                if (perms['can_edit'] == true)
                                  ElevatedButton.icon(
                                    onPressed: () async {
                                      final res = await Navigator.of(context).push<Map<String, dynamic>>(
                                        MaterialPageRoute(
                                          builder: (_) => ReceptionArrivalScreen(
                                            centres: widget.centres,
                                            lookups: widget.lookups,
                                            editIntake: intake,
                                          ),
                                        ),
                                      );
                                      if (res?['saved'] == true) _load();
                                    },
                                    icon: const Icon(Icons.edit_outlined, size: 17),
                                    label: const Text('Edit / Hand Over'),
                                  ),
                                if (perms['can_recommend'] == true)
                                  ElevatedButton.icon(
                                    onPressed: () => _promptTextAction(
                                      title: 'Centre Recommendation',
                                      fieldLabel: 'Operational recommendation notes',
                                      confirmLabel: 'Submit',
                                      color: ShmsColors.pimifoBlue,
                                      endpoint: '/reception/intakes/${widget.intakeId}/recommend',
                                      bodyKey: 'recommendation_notes',
                                      requiredField: false,
                                    ),
                                    icon: const Icon(Icons.thumb_up_outlined, size: 17),
                                    label: const Text('Recommend'),
                                  ),
                                if (perms['can_decide'] == true)
                                  ElevatedButton.icon(
                                    style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                                    onPressed: _promptGmDecision,
                                    icon: const Icon(Icons.gavel_rounded, size: 17),
                                    label: const Text('GM Decision'),
                                  ),
                                if (perms['can_emergency'] == true)
                                  OutlinedButton.icon(
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: ShmsColors.danger,
                                      side: const BorderSide(color: ShmsColors.danger),
                                    ),
                                    onPressed: () => _promptTextAction(
                                      title: 'Trigger Emergency Alert',
                                      fieldLabel: 'Immediate medical crisis reason *',
                                      confirmLabel: 'Send Alert',
                                      color: ShmsColors.danger,
                                      endpoint: '/reception/intakes/${widget.intakeId}/emergency',
                                      bodyKey: 'emergency_notes',
                                    ),
                                    icon: const Icon(Icons.emergency_rounded, size: 17),
                                    label: const Text('Emergency'),
                                  ),
                                if (perms['can_withdraw'] == true)
                                  OutlinedButton.icon(
                                    onPressed: () => _promptTextAction(
                                      title: 'Withdraw Intake',
                                      fieldLabel: 'Reason for withdrawal *',
                                      confirmLabel: 'Withdraw',
                                      color: ShmsColors.danger,
                                      endpoint: '/reception/intakes/${widget.intakeId}/withdraw',
                                      bodyKey: 'withdrawn_reason',
                                    ),
                                    icon: const Icon(Icons.cancel_outlined, size: 17),
                                    label: const Text('Withdraw'),
                                  ),
                              ],
                            ),
                          ),
                        ),
                      const SizedBox(height: 12),

                      // Client & Arrival Info
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('ARRIVAL & CLIENT DETAILS',
                                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.textMuted)),
                              const SizedBox(height: 10),
                              _InfoRow('Gender', '${cd?['gender'] ?? '—'}'),
                              _InfoRow('Phone', '${cd?['phone'] ?? '—'}', onCall: () => _callPhone('${cd?['phone'] ?? ''}')),
                              _InfoRow('Region', '${cd?['region'] ?? '—'}'),
                              _InfoRow('Arrival Mode', '${intake['arrival_mode']}'.replaceAll('_', ' ')),
                              _InfoRow('Primary Substance', '${cd?['primary_substance'] ?? '—'}'),
                              _InfoRow('Reason for Rehab', '${intake['reason_for_rehab'] ?? '—'}'),
                              if ('${intake['administrative_notes'] ?? ''}'.isNotEmpty)
                                _InfoRow('Admin Notes', '${intake['administrative_notes']}'),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),

                      // Guardian Card
                      if (guardian != null)
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('GUARDIAN / NEXT OF KIN',
                                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.textMuted)),
                                const SizedBox(height: 10),
                                _InfoRow('Name', '${guardian['full_name']}'),
                                _InfoRow('Relationship', '${guardian['relationship'] ?? '—'}'),
                                _InfoRow('Phone', '${guardian['phone'] ?? '—'}',
                                    onCall: () => _callPhone('${guardian['phone'] ?? ''}')),
                              ],
                            ),
                          ),
                        ),

                      if (sponsor != null && '${sponsor['full_name'] ?? ''}'.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text('SPONSOR',
                                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.textMuted)),
                                const SizedBox(height: 10),
                                _InfoRow('Name', '${sponsor['full_name']}'),
                                _InfoRow('Phone', '${sponsor['phone'] ?? '—'}',
                                    onCall: () => _callPhone('${sponsor['phone'] ?? ''}')),
                              ],
                            ),
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),

                      // Audit Timeline
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('ADMINISTRATIVE TIMELINE',
                                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.textMuted)),
                              const SizedBox(height: 10),
                              if (timeline.isEmpty)
                                const Text('No timeline entries yet.', style: TextStyle(fontSize: 12, color: ShmsColors.textMuted))
                              else
                                ...timeline.map((t) => Padding(
                                      padding: const EdgeInsets.only(bottom: 8),
                                      child: Row(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          const Padding(
                                            padding: EdgeInsets.only(top: 4),
                                            child: Icon(Icons.circle, size: 7, color: ShmsColors.pimifoBlue),
                                          ),
                                          const SizedBox(width: 8),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text('${t['action']}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                                                Text('${t['actor']}  •  ${t['created_at']}',
                                                    style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted)),
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    )),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow(this.label, this.value, {this.onCall});

  final String label;
  final String value;
  final VoidCallback? onCall;

  @override
  Widget build(BuildContext context) {
    final hasPhone = onCall != null && value.trim().isNotEmpty && value.trim() != '—';
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 115,
            child: Text(label, style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted, fontWeight: FontWeight.w600)),
          ),
          Expanded(
            child: Text(value.isEmpty ? '—' : value, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
          ),
          if (hasPhone)
            InkWell(
              onTap: onCall,
              child: const Padding(
                padding: EdgeInsets.only(left: 8),
                child: Icon(Icons.phone_in_talk_rounded, size: 18, color: ShmsColors.success),
              ),
            ),
        ],
      ),
    );
  }
}
