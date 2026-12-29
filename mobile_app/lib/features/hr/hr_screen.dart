import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class HrScreen extends StatefulWidget {
  const HrScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<HrScreen> createState() => _HrScreenState();
}

class _HrScreenState extends State<HrScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  bool _clocking = false;
  Map<String, dynamic> _today = {};
  List<Map<String, dynamic>> _attendance = [];
  List<Map<String, dynamic>> _leaves = [];
  List<Map<String, dynamic>> _payrolls = [];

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
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/hr/overview');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _today = Map<String, dynamic>.from((data['today_attendance'] as Map?) ?? {});
          _attendance = (data['attendance'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _leaves = (data['leave_requests'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _payrolls = (data['payroll_runs'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _clock(String action) async {
    setState(() => _clocking = true);
    try {
      final resp = await ShmsApiClient.instance.dio.post('/hr/attendance/clock', data: {'action': action});
      final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Attendance updated.';
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(backgroundColor: ShmsColors.success, content: Text(msg)),
        );
      }
      await _load();
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.danger, content: Text('Could not record attendance.')),
        );
      }
    } finally {
      if (mounted) setState(() => _clocking = false);
    }
  }

  Future<void> _openLeaveModal() async {
    String leaveType = 'annual';
    DateTime startDate = DateTime.now().add(const Duration(days: 1));
    DateTime endDate = DateTime.now().add(const Duration(days: 3));
    final reasonCtrl = TextEditingController();
    bool saving = false;

    String fmt(DateTime d) =>
        '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';

    final submitted = await showModalBottomSheet<bool>(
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
                const Text('Request Staff Leave', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: leaveType,
                  decoration: const InputDecoration(labelText: 'Leave Type *'),
                  items: const [
                    DropdownMenuItem(value: 'annual', child: Text('Annual Leave')),
                    DropdownMenuItem(value: 'sick', child: Text('Sick Leave')),
                    DropdownMenuItem(value: 'emergency', child: Text('Emergency Leave')),
                    DropdownMenuItem(value: 'compassionate', child: Text('Compassionate Leave')),
                    DropdownMenuItem(value: 'maternity', child: Text('Maternity / Paternity')),
                    DropdownMenuItem(value: 'unpaid', child: Text('Unpaid Leave')),
                  ],
                  onChanged: (v) => setM(() => leaveType = v ?? 'annual'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () async {
                          final d = await showDatePicker(
                            context: ctx,
                            initialDate: startDate,
                            firstDate: DateTime.now().subtract(const Duration(days: 7)),
                            lastDate: DateTime.now().add(const Duration(days: 365)),
                          );
                          if (d != null) {
                            setM(() {
                              startDate = d;
                              if (endDate.isBefore(startDate)) endDate = startDate;
                            });
                          }
                        },
                        child: Text('Start: ${fmt(startDate)}', style: const TextStyle(fontSize: 12)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () async {
                          final d = await showDatePicker(
                            context: ctx,
                            initialDate: endDate,
                            firstDate: startDate,
                            lastDate: DateTime.now().add(const Duration(days: 365)),
                          );
                          if (d != null) setM(() => endDate = d);
                        },
                        child: Text('End: ${fmt(endDate)}', style: const TextStyle(fontSize: 12)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: reasonCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Reason *')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (reasonCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/hr/leave', data: {
                              'leave_type': leaveType,
                              'start_date': fmt(startDate),
                              'end_date': fmt(endDate),
                              'reason': reasonCtrl.text.trim(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Submit Leave Request'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (submitted == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Leave request submitted to Approvals Queue.')),
      );
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final checkedIn = _today['checked_in'] == true;
    final checkedOut = _today['checked_out'] == true;

    return Scaffold(
      appBar: AppBar(
        title: const Text('HR & Payroll'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            const Tab(text: 'Attendance'),
            Tab(text: 'Leave (${_leaves.length})'),
            Tab(text: 'Payroll (${_payrolls.length})'),
          ],
        ),
      ),
      floatingActionButton: _tabCtrl.index == 1
          ? FloatingActionButton.extended(
              onPressed: _openLeaveModal,
              backgroundColor: ShmsColors.pimifoBlue,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.event_note_outlined),
              label: const Text('Request Leave', style: TextStyle(fontWeight: FontWeight.w700)),
            )
          : null,
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : TabBarView(
              controller: _tabCtrl,
              children: [
                // TAB 1: Attendance & Clock-In/Out
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Card(
                        color: ShmsColors.navy,
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('TODAY SHIFT ATTENDANCE',
                                  style: TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w800)),
                              const SizedBox(height: 6),
                              Text(
                                checkedOut
                                    ? 'Completed (${_today['check_in_time']} - ${_today['check_out_time']})'
                                    : (checkedIn ? 'Clocked In at ${_today['check_in_time']}' : 'Not clocked in yet today'),
                                style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 14),
                              Row(
                                children: [
                                  Expanded(
                                    child: ElevatedButton.icon(
                                      style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                                      onPressed: (_clocking || checkedIn) ? null : () => _clock('clock_in'),
                                      icon: const Icon(Icons.login_rounded, size: 17),
                                      label: const Text('Clock In'),
                                    ),
                                  ),
                                  const SizedBox(width: 10),
                                  Expanded(
                                    child: ElevatedButton.icon(
                                      style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.warning),
                                      onPressed: (_clocking || !checkedIn || checkedOut) ? null : () => _clock('clock_out'),
                                      icon: const Icon(Icons.logout_rounded, size: 17),
                                      label: const Text('Clock Out'),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      const Text('RECENT ATTENDANCE LOGS',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.textMuted)),
                      const SizedBox(height: 8),
                      ..._attendance.map((a) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              title: Text('${a['staff_name']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                              subtitle: Text(
                                '${a['work_date']}  •  ${a['centre_code']}  •  In: ${a['check_in_time']}  Out: ${a['check_out_time']}',
                                style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                              ),
                              trailing: Text(
                                '${a['status']}'.toUpperCase(),
                                style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: ShmsColors.success),
                              ),
                            ),
                          )),
                    ],
                  ),
                ),

                // TAB 2: Leave Requests
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _leaves.isEmpty
                      ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No leave requests yet.', style: TextStyle(color: ShmsColors.textMuted)))])
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                          itemCount: _leaves.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final l = _leaves[idx];
                            final st = '${l['status']}';
                            final color = st == 'approved'
                                ? ShmsColors.success
                                : (st == 'rejected' ? ShmsColors.danger : ShmsColors.warning);
                            return Card(
                              child: ListTile(
                                title: Text('${l['staff_name']} • ${l['leave_type']} (${l['days_count']}d)',
                                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                subtitle: Text('${l['start_date']} to ${l['end_date']}\n${l['reason']}', style: const TextStyle(fontSize: 11.5)),
                                isThreeLine: true,
                                trailing: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(6)),
                                  child: Text(st.toUpperCase(), style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: color)),
                                ),
                              ),
                            );
                          },
                        ),
                ),

                // TAB 3: Payroll Runs
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _payrolls.isEmpty
                      ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No payroll runs available.', style: TextStyle(color: ShmsColors.textMuted)))])
                      : ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: _payrolls.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final p = _payrolls[idx];
                            return Card(
                              child: ListTile(
                                title: Text('${p['run_code']} • ${p['payroll_month']}',
                                    style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                subtitle: Text(
                                  'Net: TZS ${(p['total_net'] as num?)?.round() ?? 0}  •  ${p['status']}'.toUpperCase(),
                                  style: ShmsTheme.mono(size: 11.5, color: ShmsColors.pimifoBlue),
                                ),
                                trailing: IconButton(
                                  icon: const Icon(Icons.open_in_new_rounded, color: ShmsColors.pimifoBlue),
                                  onPressed: () async {
                                    final uri = Uri.tryParse('${p['web_url'] ?? ''}');
                                    if (uri != null && await canLaunchUrl(uri)) {
                                      await launchUrl(uri, mode: LaunchMode.externalApplication);
                                    }
                                  },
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
