import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ClinicalScreen extends StatefulWidget {
  const ClinicalScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<ClinicalScreen> createState() => _ClinicalScreenState();
}

class _ClinicalScreenState extends State<ClinicalScreen>
    with SingleTickerProviderStateMixin {
  static const _offlineVitalsKey = 'shms_offline_vitals_queue';

  late final TabController _tabCtrl;
  StreamSubscription<List<ConnectivityResult>>? _connSub;

  bool _loading = true;
  bool _restricted = false;
  bool _canDoctor = false;
  bool _syncing = false;
  int _pendingOfflineCount = 0;

  Map<String, dynamic> _kpis = {};
  List<Map<String, dynamic>> _incomingArrivals = [];
  List<Map<String, dynamic>> _residents = [];
  List<Map<String, dynamic>> _vitals = [];
  List<Map<String, dynamic>> _mar = [];
  List<Map<String, dynamic>> _consults = [];
  List<Map<String, dynamic>> _aftercare = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 5, vsync: this);
    _tabCtrl.addListener(() {
      if (mounted) setState(() {});
    });
    _loadOfflineCount();
    _load();
    _connSub = Connectivity().onConnectivityChanged.listen((results) {
      final online = results.any((r) => r != ConnectivityResult.none);
      if (online) _syncOfflineVitals();
    });
  }

  @override
  void dispose() {
    _connSub?.cancel();
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadOfflineCount() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineVitalsKey);
    if (raw == null || raw.isEmpty) {
      if (mounted) setState(() => _pendingOfflineCount = 0);
      return;
    }
    try {
      final list = jsonDecode(raw) as List;
      if (mounted) setState(() => _pendingOfflineCount = list.length);
    } catch (_) {}
  }

  Future<void> _queueOfflineVital(Map<String, dynamic> payload) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineVitalsKey);
    final list = <Map<String, dynamic>>[];
    if (raw != null && raw.isNotEmpty) {
      try {
        for (final item in (jsonDecode(raw) as List)) {
          list.add(Map<String, dynamic>.from(item as Map));
        }
      } catch (_) {}
    }
    list.add(payload);
    await prefs.setString(_offlineVitalsKey, jsonEncode(list));
    if (mounted) setState(() => _pendingOfflineCount = list.length);
  }

  Future<void> _syncOfflineVitals() async {
    if (_syncing) return;
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineVitalsKey);
    if (raw == null || raw.isEmpty) return;

    List<Map<String, dynamic>> queue = [];
    try {
      queue = (jsonDecode(raw) as List)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
    } catch (_) {
      return;
    }
    if (queue.isEmpty) return;

    setState(() => _syncing = true);
    final remaining = <Map<String, dynamic>>[];
    int synced = 0;

    for (final item in queue) {
      try {
        await ShmsApiClient.instance.dio.post('/clinical/vitals', data: item);
        synced++;
      } catch (_) {
        remaining.add(item);
      }
    }

    await prefs.setString(_offlineVitalsKey, jsonEncode(remaining));
    if (mounted) {
      setState(() {
        _syncing = false;
        _pendingOfflineCount = remaining.length;
      });
      if (synced > 0) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            backgroundColor: ShmsColors.success,
            content: Text('Synced $synced offline vital sign record(s).'),
          ),
        );
        _load();
      }
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _restricted = false;
    });
    try {
      final resp = await ShmsApiClient.instance.dio.get('/clinical/overview');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _canDoctor = data['can_doctor'] == true;
          _kpis = Map<String, dynamic>.from((data['kpis'] as Map?) ?? {});
          _incomingArrivals = (data['incoming_arrivals'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _residents = (data['residents'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _vitals = (data['vitals'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _mar = (data['mar_prescriptions'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _consults = (data['consultations'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _aftercare = (data['aftercare'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } on DioException catch (e) {
      if (mounted) {
        setState(() {
          _loading = false;
          _restricted = e.response?.statusCode == 403;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openRecordVitalsModal() async {
    if (_residents.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('No active admitted residents available.')),
      );
      return;
    }

    int admissionId = (_residents.first['admission_id'] as num).toInt();
    final sysCtrl = TextEditingController();
    final diaCtrl = TextEditingController();
    final pulseCtrl = TextEditingController();
    final tempCtrl = TextEditingController();
    final weightCtrl = TextEditingController();
    final scoreCtrl = TextEditingController();
    final noteCtrl = TextEditingController();
    bool saving = false;

    final result = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Record Nursing Vitals', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: admissionId,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Resident *'),
                  items: _residents
                      .map((r) => DropdownMenuItem<int>(
                            value: (r['admission_id'] as num).toInt(),
                            child: Text('${r['full_name']} (${r['room_bed']})', overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) => setM(() => admissionId = v ?? admissionId),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: sysCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'BP Systolic', hintText: '120'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: diaCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'BP Diastolic', hintText: '80'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: pulseCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Pulse (bpm)', hintText: '74'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: tempCtrl,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: const InputDecoration(labelText: 'Temp (°C)', hintText: '36.8'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: weightCtrl,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: const InputDecoration(labelText: 'Weight (kg)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: scoreCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'CIWA / Withdrawal'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: noteCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Nursing Note')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          setM(() => saving = true);
                          final payload = <String, dynamic>{
                            'admission_id': admissionId,
                            if (sysCtrl.text.trim().isNotEmpty) 'bp_systolic': int.tryParse(sysCtrl.text.trim()),
                            if (diaCtrl.text.trim().isNotEmpty) 'bp_diastolic': int.tryParse(diaCtrl.text.trim()),
                            if (pulseCtrl.text.trim().isNotEmpty) 'pulse': int.tryParse(pulseCtrl.text.trim()),
                            if (tempCtrl.text.trim().isNotEmpty) 'temp_c': double.tryParse(tempCtrl.text.trim()),
                            if (weightCtrl.text.trim().isNotEmpty) 'weight_kg': double.tryParse(weightCtrl.text.trim()),
                            if (scoreCtrl.text.trim().isNotEmpty) 'withdrawal_score': int.tryParse(scoreCtrl.text.trim()),
                            if (noteCtrl.text.trim().isNotEmpty) 'nursing_note': noteCtrl.text.trim(),
                            'recorded_at': DateTime.now().toIso8601String(),
                          };
                          try {
                            final resp = await ShmsApiClient.instance.dio.post('/clinical/vitals', data: payload);
                            final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Vitals saved.';
                            if (ctx.mounted) Navigator.of(ctx).pop(msg);
                          } on DioException catch (e) {
                            if (e.response == null) {
                              await _queueOfflineVital(payload);
                              if (ctx.mounted) Navigator.of(ctx).pop('OFFLINE_QUEUED');
                            } else {
                              setM(() => saving = false);
                            }
                          }
                        },
                  child: saving
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Save Vitals'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (result != null && mounted) {
      HapticFeedback.mediumImpact();
      if (result == 'OFFLINE_QUEUED') {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: ShmsColors.warning,
            content: Text('Offline: Vitals queued locally and will auto-sync when online.'),
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: ShmsColors.success, content: Text(result)),
        );
        _load();
      }
    }
  }

  Future<void> _recordMar(int rxId, String drugName, String slot) async {
    String status = 'given';
    final noteCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setD) => AlertDialog(
          title: Text('$drugName (${slot.toUpperCase()})', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: status,
                decoration: const InputDecoration(labelText: 'Administration Status'),
                items: const [
                  DropdownMenuItem(value: 'given', child: Text('Given')),
                  DropdownMenuItem(value: 'refused', child: Text('Refused by Client')),
                  DropdownMenuItem(value: 'missed', child: Text('Missed')),
                  DropdownMenuItem(value: 'held', child: Text('Held (Clinical Reason)')),
                ],
                onChanged: (v) => setD(() => status = v ?? 'given'),
              ),
              const SizedBox(height: 10),
              TextField(controller: noteCtrl, decoration: const InputDecoration(labelText: 'Note (Optional)')),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Cancel')),
            ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Record MAR')),
          ],
        ),
      ),
    );
    if (ok != true) return;
    try {
      await ShmsApiClient.instance.dio.post('/clinical/mar', data: {
        'prescription_id': rxId,
        'slot': slot,
        'status': status,
        if (noteCtrl.text.trim().isNotEmpty) 'note': noteCtrl.text.trim(),
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: ShmsColors.success, content: Text('$drugName ($slot) marked $status.')),
        );
        _load();
      }
    } catch (_) {}
  }

  Future<void> _openConsultationModal() async {
    if (_residents.isEmpty) return;
    int admissionId = (_residents.first['admission_id'] as num).toInt();
    final complaintCtrl = TextEditingController();
    final diagnosisCtrl = TextEditingController();
    final planCtrl = TextEditingController();
    bool saving = false;

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Doctor Clinical Consultation', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: admissionId,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Resident *'),
                  items: _residents
                      .map((r) => DropdownMenuItem<int>(
                            value: (r['admission_id'] as num).toInt(),
                            child: Text('${r['full_name']}', overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) => setM(() => admissionId = v ?? admissionId),
                ),
                const SizedBox(height: 10),
                TextField(controller: complaintCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Chief Complaint *')),
                const SizedBox(height: 10),
                TextField(controller: diagnosisCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Clinical Diagnosis *')),
                const SizedBox(height: 10),
                TextField(controller: planCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Treatment Plan *')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (complaintCtrl.text.trim().isEmpty || diagnosisCtrl.text.trim().isEmpty || planCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/clinical/consultations', data: {
                              'admission_id': admissionId,
                              'chief_complaint': complaintCtrl.text.trim(),
                              'diagnosis': diagnosisCtrl.text.trim(),
                              'treatment_plan': planCtrl.text.trim(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Save Consultation'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
    if (saved == true) _load();
  }

  Future<void> _openSectionRModal(Map<String, dynamic> intake) async {
    String clearanceStatus = 'cleared';
    String riskLevel = 'mild';
    final sysCtrl = TextEditingController();
    final diaCtrl = TextEditingController();
    final pulseCtrl = TextEditingController();
    final tempCtrl = TextEditingController();
    final summaryCtrl = TextEditingController();
    final findingsCtrl = TextEditingController();
    bool saving = false;

    final done = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('Section R Medical Clearance', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text(
                  '${intake['client_name']} (${intake['intake_ref']}) • ${intake['primary_substance']}',
                  style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  initialValue: clearanceStatus,
                  decoration: const InputDecoration(labelText: 'Medical Clearance Decision *'),
                  items: const [
                    DropdownMenuItem(value: 'cleared', child: Text('Cleared for Residential Program')),
                    DropdownMenuItem(value: 'detox_supervision', child: Text('Cleared with Detox Supervision')),
                    DropdownMenuItem(value: 'special_observation', child: Text('Special Observation Required')),
                    DropdownMenuItem(value: 'not_fit_external_referral', child: Text('Not Fit — External Hospital Referral')),
                  ],
                  onChanged: (v) => setM(() => clearanceStatus = v ?? 'cleared'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: riskLevel,
                  decoration: const InputDecoration(labelText: 'Withdrawal Risk Level'),
                  items: const [
                    DropdownMenuItem(value: 'none', child: Text('None')),
                    DropdownMenuItem(value: 'mild', child: Text('Mild')),
                    DropdownMenuItem(value: 'moderate', child: Text('Moderate')),
                    DropdownMenuItem(value: 'severe', child: Text('Severe')),
                  ],
                  onChanged: (v) => setM(() => riskLevel = v ?? 'mild'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: sysCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'BP Sys', hintText: '120'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        controller: diaCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'BP Dia', hintText: '80'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        controller: pulseCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Pulse', hintText: '74'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        controller: tempCtrl,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: const InputDecoration(labelText: 'Temp', hintText: '36.7'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: findingsCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Clinical Findings / Impression')),
                const SizedBox(height: 10),
                TextField(controller: summaryCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Doctor Clearance Summary *')),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                  onPressed: saving
                      ? null
                      : () async {
                          if (summaryCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            final resp = await ShmsApiClient.instance.dio.post(
                              '/clinical/intakes/${intake['id']}/section-r',
                              data: {
                                'submit_mode': 'finalize',
                                'clearance_status': clearanceStatus,
                                'withdrawal_risk_level': riskLevel,
                                'clearance_summary': summaryCtrl.text.trim(),
                                if (findingsCtrl.text.trim().isNotEmpty) 'clinical_findings': findingsCtrl.text.trim(),
                                if (sysCtrl.text.trim().isNotEmpty) 'bp_systolic': int.tryParse(sysCtrl.text.trim()),
                                if (diaCtrl.text.trim().isNotEmpty) 'bp_diastolic': int.tryParse(diaCtrl.text.trim()),
                                if (pulseCtrl.text.trim().isNotEmpty) 'pulse': int.tryParse(pulseCtrl.text.trim()),
                                if (tempCtrl.text.trim().isNotEmpty) 'temp_c': double.tryParse(tempCtrl.text.trim()),
                              },
                            );
                            final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Clearance saved.';
                            if (ctx.mounted) Navigator.of(ctx).pop(msg);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: saving
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Finalize Medical Clearance'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (done != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(backgroundColor: ShmsColors.success, content: Text(done)),
      );
      _load();
    }
  }

  Future<void> _openAftercareModal() async {
    if (_residents.isEmpty) return;
    int clientId = (_residents.first['client_id'] as num).toInt();
    String sobriety = 'sober';
    String risk = 'low';
    String channel = 'phone';
    final notesCtrl = TextEditingController();
    bool saving = false;

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Log Aftercare Check-In', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: clientId,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Client *'),
                  items: _residents
                      .map((r) => DropdownMenuItem<int>(
                            value: (r['client_id'] as num).toInt(),
                            child: Text('${r['full_name']}', overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) => setM(() => clientId = v ?? clientId),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: sobriety,
                        decoration: const InputDecoration(labelText: 'Sobriety'),
                        items: const [
                          DropdownMenuItem(value: 'sober', child: Text('Sober')),
                          DropdownMenuItem(value: 'at_risk', child: Text('At Risk')),
                          DropdownMenuItem(value: 'relapsed', child: Text('Relapsed')),
                          DropdownMenuItem(value: 'unreachable', child: Text('Unreachable')),
                        ],
                        onChanged: (v) => setM(() => sobriety = v ?? 'sober'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: risk,
                        decoration: const InputDecoration(labelText: 'Risk Level'),
                        items: const [
                          DropdownMenuItem(value: 'low', child: Text('Low')),
                          DropdownMenuItem(value: 'moderate', child: Text('Moderate')),
                          DropdownMenuItem(value: 'high', child: Text('High')),
                        ],
                        onChanged: (v) => setM(() => risk = v ?? 'low'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: channel,
                  decoration: const InputDecoration(labelText: 'Channel'),
                  items: const [
                    DropdownMenuItem(value: 'phone', child: Text('Phone Call')),
                    DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                    DropdownMenuItem(value: 'family_call', child: Text('Family Call')),
                    DropdownMenuItem(value: 'visit', child: Text('Visit')),
                  ],
                  onChanged: (v) => setM(() => channel = v ?? 'phone'),
                ),
                const SizedBox(height: 10),
                TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Check-In Notes')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/clinical/aftercare', data: {
                              'client_id': clientId,
                              'sobriety_status': sobriety,
                              'risk_level': risk,
                              'contact_channel': channel,
                              'notes': notesCtrl.text.trim(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Save Check-In'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
    if (saved == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    if (_restricted) {
      return Scaffold(
        appBar: AppBar(title: const Text('Clinical & MAR')),
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.verified_user_outlined, size: 48, color: ShmsColors.navy),
                    const SizedBox(height: 12),
                    const Text('Option A Clinical Privacy Shield', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                    const SizedBox(height: 6),
                    Text(
                      'Medical charts, vitals, and MAR are restricted to licensed Clinical roles (Doctor, Nurse, Psychologist, Counsellor). Your role (${widget.user['role_label'] ?? 'Executive'}) has administrative access only.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 12.5, color: ShmsColors.textMuted, height: 1.45),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    }

    Widget? fab;
    if (_tabCtrl.index == 1) {
      fab = FloatingActionButton.extended(
        onPressed: _openRecordVitalsModal,
        backgroundColor: ShmsColors.pimifoBlue,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.monitor_heart_outlined),
        label: const Text('Record Vitals', style: TextStyle(fontWeight: FontWeight.w700)),
      );
    } else if (_tabCtrl.index == 3) {
      fab = FloatingActionButton.extended(
        onPressed: _openConsultationModal,
        backgroundColor: ShmsColors.navy,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.medical_information_outlined),
        label: const Text('Consultation', style: TextStyle(fontWeight: FontWeight.w700)),
      );
    } else if (_tabCtrl.index == 4) {
      fab = FloatingActionButton.extended(
        onPressed: _openAftercareModal,
        backgroundColor: ShmsColors.success,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.volunteer_activism_outlined),
        label: const Text('Log Check-In', style: TextStyle(fontWeight: FontWeight.w700)),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Clinical & MAR'),
        bottom: TabBar(
          controller: _tabCtrl,
          isScrollable: true,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Arrivals (${_incomingArrivals.length})'),
            Tab(text: 'Vitals (${_vitals.length})'),
            Tab(text: 'MAR (${_mar.length})'),
            Tab(text: 'Doctor (${_consults.length})'),
            Tab(text: 'Aftercare (${_aftercare.length})'),
          ],
        ),
      ),
      floatingActionButton: fab,
      body: Column(
        children: [
          if (_pendingOfflineCount > 0)
            Container(
              width: double.infinity,
              color: ShmsColors.warningBg,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                children: [
                  const Icon(Icons.cloud_off_rounded, size: 18, color: ShmsColors.warning),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      '$_pendingOfflineCount offline vital(s) pending sync',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.warning),
                    ),
                  ),
                  TextButton(
                    onPressed: _syncing ? null : _syncOfflineVitals,
                    child: Text(_syncing ? 'Syncing...' : 'Sync Now'),
                  ),
                ],
              ),
            ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
                : TabBarView(
                    controller: _tabCtrl,
                    children: [
                      // TAB 0: Incoming Arrivals Awaiting Clinical Clearance (Section R)
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: _incomingArrivals.isEmpty
                            ? ListView(
                                children: const [
                                  SizedBox(height: 100),
                                  Center(
                                    child: Text(
                                      'No new arrivals awaiting clinical clearance.',
                                      style: TextStyle(color: ShmsColors.textMuted),
                                    ),
                                  ),
                                ],
                              )
                            : ListView.separated(
                                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                                itemCount: _incomingArrivals.length,
                                separatorBuilder: (_, __) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final item = _incomingArrivals[idx];
                                  final emg = item['emergency_flag'] == true;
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
                                                '${item['intake_ref']}  •  ${item['centre_code']}',
                                                style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w700),
                                              ),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                                decoration: BoxDecoration(
                                                  color: emg ? ShmsColors.dangerBg : ShmsColors.warningBg,
                                                  borderRadius: BorderRadius.circular(6),
                                                ),
                                                child: Text(
                                                  emg ? 'EMERGENCY' : '${item['stage_label']}'.toUpperCase(),
                                                  style: TextStyle(
                                                    fontSize: 10,
                                                    fontWeight: FontWeight.w800,
                                                    color: emg ? ShmsColors.danger : ShmsColors.warning,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 6),
                                          Text('${item['client_name']}', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                                          const SizedBox(height: 3),
                                          Text(
                                            '${item['client_code']}  •  Substance: ${item['primary_substance']}  •  ${item['arrival_at']}',
                                            style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                                          ),
                                          if ('${item['reason_for_rehab'] ?? ''}'.isNotEmpty) ...[
                                            const SizedBox(height: 6),
                                            Text('${item['reason_for_rehab']}', style: const TextStyle(fontSize: 12.5)),
                                          ],
                                          if (_canDoctor) ...[
                                            const SizedBox(height: 12),
                                            SizedBox(
                                              width: double.infinity,
                                              child: ElevatedButton.icon(
                                                onPressed: () => _openSectionRModal(item),
                                                icon: const Icon(Icons.medical_services_outlined, size: 17),
                                                label: const Text('Attend & Issue Section R Clearance'),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),

                      // TAB 1: Nursing Vitals
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: ListView(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                          children: [
                            Row(
                              children: [
                                _MiniStat('Residents', '${_kpis['active_residents'] ?? 0}', ShmsColors.navy),
                                const SizedBox(width: 8),
                                _MiniStat('Today Vitals', '${_kpis['today_vitals'] ?? 0}', ShmsColors.pimifoBlue),
                                const SizedBox(width: 8),
                                _MiniStat('Abnormal', '${_kpis['abnormal_vitals'] ?? 0}', ShmsColors.danger),
                              ],
                            ),
                            const SizedBox(height: 12),
                            if (_vitals.isEmpty)
                              const Padding(
                                padding: EdgeInsets.only(top: 60),
                                child: Center(child: Text('No nursing vitals recorded yet.', style: TextStyle(color: ShmsColors.textMuted))),
                              )
                            else
                              ..._vitals.map((v) {
                                final abn = v['is_abnormal'] == true;
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  child: Padding(
                                    padding: const EdgeInsets.all(14),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text('${v['client_name']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                            if (abn)
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                                decoration: BoxDecoration(color: ShmsColors.dangerBg, borderRadius: BorderRadius.circular(6)),
                                                child: const Text('ABNORMAL', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: ShmsColors.danger)),
                                              ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          'BP: ${v['bp']}  •  Pulse: ${v['pulse'] ?? '—'}  •  Temp: ${v['temp_c'] ?? '—'}°C',
                                          style: ShmsTheme.mono(size: 12, color: abn ? ShmsColors.danger : ShmsColors.pimifoBlue, weight: FontWeight.w700),
                                        ),
                                        if ('${v['nursing_note'] ?? ''}'.isNotEmpty) ...[
                                          const SizedBox(height: 4),
                                          Text('${v['nursing_note']}', style: const TextStyle(fontSize: 12)),
                                        ],
                                        const SizedBox(height: 4),
                                        Text('${v['nurse_name']}  •  ${v['recorded_at']}', style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted)),
                                      ],
                                    ),
                                  ),
                                );
                              }),
                          ],
                        ),
                      ),

                      // TAB 2: MAR
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: _mar.isEmpty
                            ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No active prescriptions for MAR.', style: TextStyle(color: ShmsColors.textMuted)))])
                            : ListView.separated(
                                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                                itemCount: _mar.length,
                                separatorBuilder: (_, __) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final rx = _mar[idx];
                                  final slots = (rx['slots'] as Map?) ?? {};
                                  final statuses = (rx['today_statuses'] as Map?) ?? {};
                                  return Card(
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text('${rx['drug_name']} ${rx['strength']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                          const SizedBox(height: 2),
                                          Text('${rx['client_name']}  •  ${rx['dosage']} (${rx['route']})', style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
                                          const SizedBox(height: 10),
                                          Wrap(
                                            spacing: 8,
                                            runSpacing: 6,
                                            children: [
                                              for (final slot in ['morning', 'noon', 'evening', 'night'])
                                                if (slots[slot] == true)
                                                  ActionChip(
                                                    label: Text(
                                                      statuses[slot] != null ? '${slot.toUpperCase()}: ${statuses[slot]}' : slot.toUpperCase(),
                                                      style: TextStyle(
                                                        fontSize: 11,
                                                        fontWeight: FontWeight.w800,
                                                        color: statuses[slot] == 'given' ? ShmsColors.success : ShmsColors.pimifoBlue,
                                                      ),
                                                    ),
                                                    backgroundColor: statuses[slot] == 'given' ? ShmsColors.successBg : ShmsColors.canvas,
                                                    onPressed: () => _recordMar((rx['id'] as num).toInt(), '${rx['drug_name']}', slot),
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

                      // TAB 3: Consultations
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: _consults.isEmpty
                            ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No medical consultations recorded.', style: TextStyle(color: ShmsColors.textMuted)))])
                            : ListView.separated(
                                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                                itemCount: _consults.length,
                                separatorBuilder: (_, __) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final c = _consults[idx];
                                  return Card(
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text('${c['client_name']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                          const SizedBox(height: 4),
                                          Text('Dx: ${c['diagnosis']}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: ShmsColors.pimifoBlue)),
                                          const SizedBox(height: 4),
                                          Text('${c['treatment_plan']}', style: const TextStyle(fontSize: 12)),
                                          const SizedBox(height: 6),
                                          Text('Dr. ${c['doctor_name']}  •  ${c['consulted_at']}', style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted)),
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),

                      // TAB 4: Aftercare
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: _aftercare.isEmpty
                            ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No aftercare check-ins recorded.', style: TextStyle(color: ShmsColors.textMuted)))])
                            : ListView.separated(
                                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                                itemCount: _aftercare.length,
                                separatorBuilder: (_, __) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final af = _aftercare[idx];
                                  final sober = af['sobriety_status'] == 'sober';
                                  return Card(
                                    child: ListTile(
                                      title: Text('${af['client_name']} • ${af['milestone']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                      subtitle: Text('${af['channel']} • ${af['followup_date']}\n${af['notes']}', style: const TextStyle(fontSize: 11.5)),
                                      isThreeLine: true,
                                      trailing: Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: sober ? ShmsColors.successBg : ShmsColors.warningBg,
                                          borderRadius: BorderRadius.circular(6),
                                        ),
                                        child: Text(
                                          '${af['sobriety_status']}'.toUpperCase(),
                                          style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: sober ? ShmsColors.success : ShmsColors.warning),
                                        ),
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),
                    ],
                  ),
          ),
        ],
      ),
    );
  }
}

class _MiniStat extends StatelessWidget {
  const _MiniStat(this.label, this.value, this.color);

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
