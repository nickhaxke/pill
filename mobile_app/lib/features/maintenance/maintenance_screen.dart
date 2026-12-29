import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class MaintenanceScreen extends StatefulWidget {
  const MaintenanceScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<MaintenanceScreen> createState() => _MaintenanceScreenState();
}

class _MaintenanceScreenState extends State<MaintenanceScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  List<Map<String, dynamic>> _centres = [];
  List<Map<String, dynamic>> _tickets = [];
  List<Map<String, dynamic>> _requisitions = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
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
      final resp = await ShmsApiClient.instance.dio.get('/maintenance/overview');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _centres = (data['centres'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _tickets = (data['tickets'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _requisitions = (data['requisitions'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openCreateTicketModal() async {
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    int? centreId = _centres.isNotEmpty ? (_centres.first['id'] as num?)?.toInt() : null;
    String urgency = 'medium';
    XFile? photo;
    bool saving = false;

    final created = await showModalBottomSheet<bool>(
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
                const Text('Log Maintenance Ticket', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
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
                    onChanged: (v) => setM(() => centreId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Issue Title *')),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: urgency,
                  decoration: const InputDecoration(labelText: 'Urgency *'),
                  items: const [
                    DropdownMenuItem(value: 'low', child: Text('Low')),
                    DropdownMenuItem(value: 'medium', child: Text('Medium')),
                    DropdownMenuItem(value: 'high', child: Text('High')),
                    DropdownMenuItem(value: 'critical', child: Text('Critical')),
                  ],
                  onChanged: (v) => setM(() => urgency = v ?? 'medium'),
                ),
                const SizedBox(height: 10),
                TextField(controller: descCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Description *')),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () async {
                    final picker = ImagePicker();
                    final picked = await picker.pickImage(source: ImageSource.camera, imageQuality: 75);
                    if (picked != null) setM(() => photo = picked);
                  },
                  icon: Icon(photo == null ? Icons.camera_alt_outlined : Icons.check_circle_outline, size: 18),
                  label: Text(photo == null ? 'Attach Camera Photo (Optional)' : 'Photo Attached: ${photo!.name}'),
                ),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (titleCtrl.text.trim().isEmpty || descCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            final form = FormData.fromMap({
                              if (centreId != null) 'centre_id': centreId,
                              'title': titleCtrl.text.trim(),
                              'description': descCtrl.text.trim(),
                              'urgency': urgency,
                              if (photo != null)
                                'before_photo': await MultipartFile.fromFile(photo!.path, filename: photo!.name),
                            });
                            await ShmsApiClient.instance.dio.post('/maintenance/tickets', data: form);
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: saving
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Submit Ticket'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Maintenance ticket created.')),
      );
      _load();
    }
  }

  Future<void> _openCreateRequisitionModal() async {
    final titleCtrl = TextEditingController();
    final justCtrl = TextEditingController();
    final amountCtrl = TextEditingController();
    int? centreId = _centres.isNotEmpty ? (_centres.first['id'] as num?)?.toInt() : null;
    String category = 'maintenance';
    bool saving = false;

    final created = await showModalBottomSheet<bool>(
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
                const Text('Submit Expense Requisition', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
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
                    onChanged: (v) => setM(() => centreId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                DropdownButtonFormField<String>(
                  initialValue: category,
                  decoration: const InputDecoration(labelText: 'Category *'),
                  items: const [
                    DropdownMenuItem(value: 'maintenance', child: Text('Maintenance & Repairs')),
                    DropdownMenuItem(value: 'kitchen', child: Text('Kitchen & Food')),
                    DropdownMenuItem(value: 'medical', child: Text('Medical & Pharmacy')),
                    DropdownMenuItem(value: 'utilities', child: Text('Utilities (Water / Power)')),
                    DropdownMenuItem(value: 'general', child: Text('General Operations')),
                  ],
                  onChanged: (v) => setM(() => category = v ?? 'maintenance'),
                ),
                const SizedBox(height: 10),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Requisition Title *')),
                const SizedBox(height: 10),
                TextField(
                  controller: amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Estimated Total (TZS) *'),
                ),
                const SizedBox(height: 10),
                TextField(controller: justCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Justification *')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          final amt = double.tryParse(amountCtrl.text.trim()) ?? 0;
                          if (titleCtrl.text.trim().isEmpty || justCtrl.text.trim().isEmpty || amt < 100) return;
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/requisitions', data: {
                              if (centreId != null) 'centre_id': centreId,
                              'category': category,
                              'title': titleCtrl.text.trim(),
                              'justification': justCtrl.text.trim(),
                              'estimated_total': amt,
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Submit for Approval'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Requisition submitted to Approvals Queue.')),
      );
      _load();
    }
  }

  Future<void> _resolveTicket(int id) async {
    try {
      await ShmsApiClient.instance.dio.post('/maintenance/tickets/$id/resolve');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.success, content: Text('Ticket marked resolved.')),
        );
        _load();
      }
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    final onReqTab = _tabCtrl.index == 1;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Maintenance & Requisitions'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Tickets (${_tickets.length})'),
            Tab(text: 'Requisitions (${_requisitions.length})'),
          ],
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: onReqTab ? _openCreateRequisitionModal : _openCreateTicketModal,
        backgroundColor: ShmsColors.pimifoBlue,
        foregroundColor: Colors.white,
        icon: Icon(onReqTab ? Icons.receipt_long_outlined : Icons.build_outlined),
        label: Text(onReqTab ? 'New Requisition' : 'New Ticket', style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : TabBarView(
              controller: _tabCtrl,
              children: [
                // Tickets
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _tickets.isEmpty
                      ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No maintenance tickets.', style: TextStyle(color: ShmsColors.textMuted)))])
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                          itemCount: _tickets.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final t = _tickets[idx];
                            final open = t['status'] != 'resolved';
                            return Card(
                              child: Padding(
                                padding: const EdgeInsets.all(14),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text('${t['ticket_no']}  •  ${t['centre_code']}',
                                            style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w700)),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                          decoration: BoxDecoration(
                                            color: open ? ShmsColors.warningBg : ShmsColors.successBg,
                                            borderRadius: BorderRadius.circular(6),
                                          ),
                                          child: Text(
                                            '${t['urgency']} • ${t['status']}'.toUpperCase(),
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                              color: open ? ShmsColors.warning : ShmsColors.success,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text('${t['title']}', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                    const SizedBox(height: 4),
                                    Text('${t['description']}', style: const TextStyle(fontSize: 12)),
                                    const SizedBox(height: 8),
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text('${t['reporter']} • ${t['created_at']}',
                                            style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted)),
                                        if (open)
                                          TextButton(
                                            onPressed: () => _resolveTicket((t['id'] as num).toInt()),
                                            child: const Text('Mark Resolved', style: TextStyle(fontWeight: FontWeight.w800)),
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

                // Requisitions
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _requisitions.isEmpty
                      ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No expense requisitions.', style: TextStyle(color: ShmsColors.textMuted)))])
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                          itemCount: _requisitions.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final r = _requisitions[idx];
                            return Card(
                              child: ListTile(
                                title: Text('${r['title']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                subtitle: Text(
                                  '${r['req_no']}  •  ${r['centre_code']}  •  TZS ${(r['estimated_total'] as num?)?.round() ?? 0}\nBy ${r['requester']} • ${r['created_at']}',
                                  style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                                ),
                                isThreeLine: true,
                                trailing: Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: ShmsColors.canvas,
                                    borderRadius: BorderRadius.circular(6),
                                    border: Border.all(color: ShmsColors.border),
                                  ),
                                  child: Text('${r['status']}'.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800)),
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
