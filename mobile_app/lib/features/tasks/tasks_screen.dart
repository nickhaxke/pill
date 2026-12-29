import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class TasksScreen extends StatefulWidget {
  const TasksScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<TasksScreen> createState() => _TasksScreenState();
}

class _TasksScreenState extends State<TasksScreen> {
  static const String _offlineQueueKey = 'shms_offline_rollcall_queue';

  int _tab = 0; // 0 = Roll Call, 1 = Handover, 2 = Meals
  bool _loading = true;
  bool _isOffline = false;
  int _queuedCount = 0;
  StreamSubscription<List<ConnectivityResult>>? _connSub;

  // Roll Call state
  int? _rollCentreId;
  String _rollDate = DateTime.now().toIso8601String().substring(0, 10);
  String _rollShift = DateTime.now().hour < 14 ? 'morning' : 'evening';
  List<Map<String, dynamic>> _residents = [];
  final Map<int, String> _statuses = {};
  bool _submittingRoll = false;

  // Handover & Meals lists
  List<Map<String, dynamic>> _handovers = [];
  List<Map<String, dynamic>> _meals = [];

  @override
  void initState() {
    super.initState();
    _initConnectivity();
    _loadQueuedCount();
    _loadCurrentTab();
  }

  @override
  void dispose() {
    _connSub?.cancel();
    super.dispose();
  }

  Future<void> _initConnectivity() async {
    final res = await Connectivity().checkConnectivity();
    _handleConn(res);
    _connSub = Connectivity().onConnectivityChanged.listen(_handleConn);
  }

  void _handleConn(List<ConnectivityResult> results) {
    final offline = results.every((r) => r == ConnectivityResult.none);
    if (!mounted) return;
    final wasOffline = _isOffline;
    setState(() => _isOffline = offline);
    if (wasOffline && !offline && _queuedCount > 0) {
      _syncOfflineQueue();
    }
  }

  Future<void> _loadQueuedCount() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineQueueKey);
    if (raw == null || raw.isEmpty) {
      if (mounted) setState(() => _queuedCount = 0);
      return;
    }
    try {
      final list = jsonDecode(raw) as List;
      if (mounted) setState(() => _queuedCount = list.length);
    } catch (_) {}
  }

  Future<void> _queueRollCallOffline(Map<String, dynamic> payload) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineQueueKey);
    final list = (raw != null && raw.isNotEmpty)
        ? List<Map<String, dynamic>>.from(
            (jsonDecode(raw) as List).map((e) => Map<String, dynamic>.from(e as Map)),
          )
        : <Map<String, dynamic>>[];
    list.add(payload);
    await prefs.setString(_offlineQueueKey, jsonEncode(list));
    if (mounted) setState(() => _queuedCount = list.length);
  }

  Future<void> _syncOfflineQueue() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_offlineQueueKey);
    if (raw == null || raw.isEmpty) return;

    final list = List<Map<String, dynamic>>.from(
      (jsonDecode(raw) as List).map((e) => Map<String, dynamic>.from(e as Map)),
    );
    if (list.isEmpty) return;

    int synced = 0;
    final remaining = <Map<String, dynamic>>[];
    for (final item in list) {
      try {
        await ShmsApiClient.instance.dio.post('/operations/roll-call', data: item);
        synced++;
      } catch (_) {
        remaining.add(item);
      }
    }

    await prefs.setString(_offlineQueueKey, jsonEncode(remaining));
    if (!mounted) return;
    setState(() => _queuedCount = remaining.length);

    if (synced > 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: ShmsColors.success,
          content: Text('Auto-synced $synced offline roll call record(s).'),
        ),
      );
      _loadCurrentTab();
    }
  }

  Future<void> _loadCurrentTab() async {
    setState(() => _loading = true);
    try {
      if (_tab == 0) {
        final resp = await ShmsApiClient.instance.dio.get(
          '/operations/roll-call',
          queryParameters: {'shift': _rollShift},
        );
        final data = resp.data;
        if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
          final list = (data['residents'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _statuses.clear();
          for (final r in list) {
            _statuses[(r['admission_id'] as num).toInt()] = '${r['status'] ?? 'present'}';
          }
          setState(() {
            _rollCentreId = (data['centre_id'] as num?)?.toInt();
            _rollDate = '${data['roll_date'] ?? _rollDate}';
            _residents = list;
            _loading = false;
          });
          return;
        }
      } else if (_tab == 1) {
        final resp = await ShmsApiClient.instance.dio.get('/operations/handovers');
        final data = resp.data;
        if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
          setState(() {
            _handovers = (data['handovers'] as List? ?? [])
                .map((e) => Map<String, dynamic>.from(e as Map))
                .toList();
            _loading = false;
          });
          return;
        }
      } else {
        final resp = await ShmsApiClient.instance.dio.get('/operations/meals');
        final data = resp.data;
        if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
          setState(() {
            _meals = (data['meals'] as List? ?? [])
                .map((e) => Map<String, dynamic>.from(e as Map))
                .toList();
            _loading = false;
          });
          return;
        }
      }
    } catch (_) {}
    if (mounted) setState(() => _loading = false);
  }

  void _cycleStatus(int admissionId) {
    HapticFeedback.selectionClick();
    const order = ['present', 'sick', 'authorized_leave', 'absent_missing'];
    final current = _statuses[admissionId] ?? 'present';
    final next = order[(order.indexOf(current) + 1) % order.length];
    setState(() => _statuses[admissionId] = next);
  }

  Future<void> _submitRollCall() async {
    if (_rollCentreId == null || _statuses.isEmpty) return;
    HapticFeedback.mediumImpact();
    setState(() => _submittingRoll = true);

    final payload = {
      'centre_id': _rollCentreId,
      'roll_date': _rollDate,
      'shift': _rollShift,
      'statuses': _statuses.map((k, v) => MapEntry('$k', v)),
    };

    if (_isOffline) {
      await _queueRollCallOffline(payload);
      if (mounted) {
        setState(() => _submittingRoll = false);
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: ShmsColors.warning,
            content: Text('Saved offline — will auto-sync when internet returns.'),
          ),
        );
      }
      return;
    }

    try {
      await ShmsApiClient.instance.dio.post('/operations/roll-call', data: payload);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: ShmsColors.success,
            content: Text('Roll Call submitted cleanly.'),
          ),
        );
      }
    } catch (_) {
      await _queueRollCallOffline(payload);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            backgroundColor: ShmsColors.warning,
            content: Text('Connection dropped — Roll Call saved offline for auto-sync.'),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _submittingRoll = false);
    }
  }

  Future<void> _openHandoverModal() async {
    final summaryCtrl = TextEditingController();
    final urgentCtrl = TextEditingController();
    String shift = 'day';

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => Padding(
          padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Submit Shift Handover', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: shift,
                decoration: const InputDecoration(labelText: 'Shift'),
                items: const [
                  DropdownMenuItem(value: 'day', child: Text('Day Shift')),
                  DropdownMenuItem(value: 'night', child: Text('Night Shift')),
                ],
                onChanged: (v) => setM(() => shift = v ?? 'day'),
              ),
              const SizedBox(height: 10),
              TextField(controller: summaryCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Handover Summary *')),
              const SizedBox(height: 10),
              TextField(controller: urgentCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Urgent Flags (Optional)')),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () async {
                  if (summaryCtrl.text.trim().isEmpty) return;
                  try {
                    await ShmsApiClient.instance.dio.post('/operations/handovers', data: {
                      'shift_type': shift,
                      'summary_notes': summaryCtrl.text.trim(),
                      'urgent_flags': urgentCtrl.text.trim(),
                    });
                    if (ctx.mounted) Navigator.of(ctx).pop(true);
                  } catch (_) {}
                },
                child: const Text('Submit Handover'),
              ),
            ],
          ),
        ),
      ),
    );
    if (ok == true) _loadCurrentTab();
  }

  Future<void> _openMealModal() async {
    final menuCtrl = TextEditingController();
    final portionsCtrl = TextEditingController(text: '30');
    String slot = 'lunch';

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => Padding(
          padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text('Log Kitchen Meal', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: slot,
                decoration: const InputDecoration(labelText: 'Meal Slot'),
                items: const [
                  DropdownMenuItem(value: 'breakfast', child: Text('Breakfast')),
                  DropdownMenuItem(value: 'lunch', child: Text('Lunch')),
                  DropdownMenuItem(value: 'dinner', child: Text('Dinner')),
                ],
                onChanged: (v) => setM(() => slot = v ?? 'lunch'),
              ),
              const SizedBox(height: 10),
              TextField(controller: menuCtrl, decoration: const InputDecoration(labelText: 'Menu Description *')),
              const SizedBox(height: 10),
              TextField(controller: portionsCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Portions Served *')),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () async {
                  if (menuCtrl.text.trim().isEmpty) return;
                  try {
                    await ShmsApiClient.instance.dio.post('/operations/meals', data: {
                      'meal_slot': slot,
                      'menu_description': menuCtrl.text.trim(),
                      'portions_served': int.tryParse(portionsCtrl.text.trim()) ?? 1,
                    });
                    if (ctx.mounted) Navigator.of(ctx).pop(true);
                  } catch (_) {}
                },
                child: const Text('Save Meal Log'),
              ),
            ],
          ),
        ),
      ),
    );
    if (ok == true) _loadCurrentTab();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Daily Tasks'),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: Center(
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: _isOffline ? ShmsColors.warningBg : ShmsColors.successBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  _isOffline ? 'OFFLINE' : 'ONLINE',
                  style: ShmsTheme.mono(
                    size: 10.5,
                    color: _isOffline ? ShmsColors.warning : ShmsColors.success,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
      floatingActionButton: _tab == 1
          ? FloatingActionButton.extended(
              onPressed: _openHandoverModal,
              backgroundColor: ShmsColors.navy,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add_rounded),
              label: const Text('Handover'),
            )
          : _tab == 2
              ? FloatingActionButton.extended(
                  onPressed: _openMealModal,
                  backgroundColor: ShmsColors.pimifoBlue,
                  foregroundColor: Colors.white,
                  icon: const Icon(Icons.restaurant_rounded),
                  label: const Text('Log Meal'),
                )
              : null,
      body: Column(
        children: [
          if (_queuedCount > 0)
            Container(
              width: double.infinity,
              color: ShmsColors.warningBg,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      '$_queuedCount Roll Call(s) saved offline',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.warning),
                    ),
                  ),
                  TextButton(
                    onPressed: _syncOfflineQueue,
                    child: const Text('Sync Now', style: TextStyle(fontWeight: FontWeight.w800)),
                  ),
                ],
              ),
            ),
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 12),
            child: SegmentedButton<int>(
              segments: const [
                ButtonSegment(value: 0, label: Text('Roll Call')),
                ButtonSegment(value: 1, label: Text('Handover')),
                ButtonSegment(value: 2, label: Text('Meals')),
              ],
              selected: {_tab},
              onSelectionChanged: (s) {
                setState(() => _tab = s.first);
                _loadCurrentTab();
              },
            ),
          ),
          const Divider(height: 1, color: ShmsColors.border),
          Expanded(
            child: RefreshIndicator(
              color: ShmsColors.pimifoBlue,
              onRefresh: _loadCurrentTab,
              child: _loading
                  ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
                  : _tab == 0
                      ? _buildRollCallBody()
                      : _tab == 1
                          ? _buildHandoversBody()
                          : _buildMealsBody(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildRollCallBody() {
    if (_residents.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 110),
          Center(
            child: Padding(
              padding: EdgeInsets.all(24),
              child: Text(
                'No active residents in this centre yet. Admit residents to run daily Roll Call.',
                textAlign: TextAlign.center,
                style: TextStyle(color: ShmsColors.textMuted),
              ),
            ),
          ),
        ],
      );
    }

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text('$_rollDate  •  ${_rollShift.toUpperCase()}', style: ShmsTheme.mono(size: 11.5, color: ShmsColors.textMuted)),
            TextButton(
              onPressed: () {
                setState(() => _rollShift = _rollShift == 'morning' ? 'evening' : 'morning');
                _loadCurrentTab();
              },
              child: Text('Switch to ${_rollShift == 'morning' ? 'Evening' : 'Morning'}'),
            ),
          ],
        ),
        const SizedBox(height: 6),
        ..._residents.map((r) {
          final id = (r['admission_id'] as num).toInt();
          final st = _statuses[id] ?? 'present';
          final (label, fg, bg) = switch (st) {
            'sick' => ('Sick', ShmsColors.warning, ShmsColors.warningBg),
            'authorized_leave' => ('Leave', ShmsColors.pimifoBlue, ShmsColors.pimifoBlue.withValues(alpha: 0.12)),
            'absent_missing' => ('Missing!', ShmsColors.danger, ShmsColors.dangerBg),
            _ => ('Present', ShmsColors.success, ShmsColors.successBg),
          };
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Card(
              child: ListTile(
                title: Text('${r['full_name']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                subtitle: Text('${r['room_bed']}', style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w500)),
                trailing: InkWell(
                  onTap: () => _cycleStatus(id),
                  borderRadius: BorderRadius.circular(10),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                    decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(10)),
                    child: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: fg)),
                  ),
                ),
              ),
            ),
          );
        }),
        const SizedBox(height: 8),
        ElevatedButton(
          onPressed: _submittingRoll ? null : _submitRollCall,
          style: ElevatedButton.styleFrom(
            backgroundColor: _isOffline ? ShmsColors.warning : ShmsColors.pimifoBlue,
          ),
          child: Text(_isOffline ? 'Save Roll Call Offline' : 'Submit Roll Call'),
        ),
      ],
    );
  }

  Widget _buildHandoversBody() {
    if (_handovers.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 110),
          Center(child: Text('No shift handovers recorded yet.', style: TextStyle(color: ShmsColors.textMuted))),
        ],
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _handovers.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (_, idx) {
        final h = _handovers[idx];
        return Card(
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text('${h['log_date']} • ${h['shift_type']}'.toUpperCase(), style: ShmsTheme.mono(size: 11, color: ShmsColors.pimifoBlue)),
                    Text('${h['submitted_by']}', style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted)),
                  ],
                ),
                const SizedBox(height: 8),
                Text('${h['summary_notes']}', style: const TextStyle(fontSize: 13, height: 1.4)),
                if ('${h['urgent_flags'] ?? ''}'.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(color: ShmsColors.dangerBg, borderRadius: BorderRadius.circular(8)),
                    child: Text('Urgent: ${h['urgent_flags']}', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: ShmsColors.danger)),
                  ),
                ],
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildMealsBody() {
    if (_meals.isEmpty) {
      return ListView(
        children: const [
          SizedBox(height: 110),
          Center(child: Text('No kitchen meals logged yet.', style: TextStyle(color: ShmsColors.textMuted))),
        ],
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: _meals.length,
      separatorBuilder: (_, __) => const SizedBox(height: 10),
      itemBuilder: (_, idx) {
        final m = _meals[idx];
        return Card(
          child: ListTile(
            title: Text('${m['menu_description']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
            subtitle: Text('${m['meal_date']}  •  ${m['meal_slot']}  •  ${m['logged_by']}', style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted)),
            trailing: Text('${m['portions_served']} pax', style: ShmsTheme.mono(size: 12, color: ShmsColors.pimifoBlue)),
          ),
        );
      },
    );
  }
}
