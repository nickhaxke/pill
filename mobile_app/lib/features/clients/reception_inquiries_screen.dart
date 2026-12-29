import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ReceptionInquiriesScreen extends StatefulWidget {
  const ReceptionInquiriesScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<ReceptionInquiriesScreen> createState() => _ReceptionInquiriesScreenState();
}

class _ReceptionInquiriesScreenState extends State<ReceptionInquiriesScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/reception/inquiries');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _items = (data['inquiries'] as List? ?? [])
              .map((e) => Map<String, dynamic>.from(e as Map))
              .toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openCreateModal() async {
    final nameCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final notesCtrl = TextEditingController();
    String channel = 'phone';

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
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
              const Text('New Reception Inquiry', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 14),
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Caller Name *')),
              const SizedBox(height: 10),
              TextField(controller: phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Caller Phone *')),
              const SizedBox(height: 10),
              DropdownButtonFormField<String>(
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
              const SizedBox(height: 10),
              TextField(controller: notesCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Notes')),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: () async {
                  if (nameCtrl.text.trim().isEmpty || phoneCtrl.text.trim().isEmpty) return;
                  try {
                    await ShmsApiClient.instance.dio.post('/reception/inquiries', data: {
                      'caller_name': nameCtrl.text.trim(),
                      'caller_phone': phoneCtrl.text.trim(),
                      'channel': channel,
                      'notes': notesCtrl.text.trim(),
                    });
                    if (ctx.mounted) Navigator.of(ctx).pop(true);
                  } catch (_) {}
                },
                child: const Text('Save Inquiry'),
              ),
            ],
          ),
        ),
      ),
    );

    if (created == true) {
      _load();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.success, content: Text('Reception inquiry recorded.')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Reception & Inquiries')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateModal,
        backgroundColor: ShmsColors.pimifoBlue,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_rounded),
        label: const Text('New Inquiry', style: TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: RefreshIndicator(
        color: ShmsColors.pimifoBlue,
        onRefresh: _load,
        child: _loading
            ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
            : _items.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 120),
                      Center(child: Text('No reception inquiries yet.', style: TextStyle(color: ShmsColors.textMuted))),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _items.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final inq = _items[idx];
                      return Card(
                        child: ListTile(
                          title: Text('${inq['caller_name']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                          subtitle: Text(
                            '${inq['ref_code']}  •  ${inq['caller_phone']}  •  ${inq['channel']}\n${inq['notes']}',
                            style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                          ),
                          isThreeLine: true,
                          trailing: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: ShmsColors.canvas,
                              borderRadius: BorderRadius.circular(6),
                              border: Border.all(color: ShmsColors.border),
                            ),
                            child: Text('${inq['status']}'.toUpperCase(), style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800)),
                          ),
                        ),
                      );
                    },
                  ),
      ),
    );
  }
}
