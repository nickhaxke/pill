import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class SettingsScreen extends StatefulWidget {
  const SettingsScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<SettingsScreen> createState() => _SettingsScreenState();
}

class _SettingsScreenState extends State<SettingsScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  bool _restricted = false;
  bool _canManageSettings = false;
  bool _canManageUsers = false;

  List<Map<String, dynamic>> _centres = [];
  List<Map<String, dynamic>> _users = [];
  List<Map<String, dynamic>> _roles = [];
  Map<String, dynamic> _company = {};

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
    setState(() {
      _loading = true;
      _restricted = false;
    });
    try {
      final resp = await ShmsApiClient.instance.dio.get('/settings/overview');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _canManageSettings = data['can_manage_settings'] == true;
          _canManageUsers = data['can_manage_users'] == true;
          _centres = (data['centres'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _users = (data['users'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _roles = (data['available_roles'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _company = Map<String, dynamic>.from((data['company'] as Map?) ?? {});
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

  Future<void> _openCreateCentreModal() async {
    final codeCtrl = TextEditingController();
    final nameCtrl = TextEditingController();
    final regionCtrl = TextEditingController(text: 'Dar es Salaam');
    final addrCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final capCtrl = TextEditingController(text: '20');
    String tier = 'standard';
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
                const Text('Create New Centre', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(child: TextField(controller: codeCtrl, decoration: const InputDecoration(labelText: 'Code *', hintText: 'SHM-DAR'))),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: tier,
                        decoration: const InputDecoration(labelText: 'Tier *'),
                        items: const [
                          DropdownMenuItem(value: 'standard', child: Text('Standard')),
                          DropdownMenuItem(value: 'vip', child: Text('VIP')),
                        ],
                        onChanged: (v) => setM(() => tier = v ?? 'standard'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Centre Full Name *')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: regionCtrl, decoration: const InputDecoration(labelText: 'Region *'))),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: capCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Capacity'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(controller: addrCtrl, decoration: const InputDecoration(labelText: 'Physical Address')),
                const SizedBox(height: 10),
                TextField(controller: phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Phone')),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (codeCtrl.text.trim().isEmpty || nameCtrl.text.trim().isEmpty || regionCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/settings/centres', data: {
                              'code': codeCtrl.text.trim(),
                              'name': nameCtrl.text.trim(),
                              'tier': tier,
                              'region': regionCtrl.text.trim(),
                              'address': addrCtrl.text.trim(),
                              if (phoneCtrl.text.trim().isNotEmpty) 'phone': phoneCtrl.text.trim(),
                              'bed_capacity': int.tryParse(capCtrl.text.trim()) ?? 20,
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Save Centre'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Centre created successfully.')),
      );
      _load();
    }
  }

  Future<void> _openAddBedsModal(Map<String, dynamic> centre) async {
    final roomCtrl = TextEditingController(text: 'Room A');
    final labelCtrl = TextEditingController(text: 'Bed');
    final qtyCtrl = TextEditingController(text: '4');
    bool saving = false;

    final created = await showModalBottomSheet<String>(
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
                Text('Add Beds — ${centre['name']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: roomCtrl, decoration: const InputDecoration(labelText: 'Room / Dormitory Name *')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: labelCtrl, decoration: const InputDecoration(labelText: 'Bed Label Prefix *'))),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: qtyCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Quantity (1-20)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                  onPressed: saving
                      ? null
                      : () async {
                          if (roomCtrl.text.trim().isEmpty || labelCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            final resp = await ShmsApiClient.instance.dio.post(
                              '/settings/centres/${centre['id']}/beds',
                              data: {
                                'room_name': roomCtrl.text.trim(),
                                'bed_label': labelCtrl.text.trim(),
                                'quantity': (int.tryParse(qtyCtrl.text.trim()) ?? 1).clamp(1, 20),
                              },
                            );
                            final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Beds added.';
                            if (ctx.mounted) Navigator.of(ctx).pop(msg);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Add Room & Beds'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: ShmsColors.success, content: Text(created)));
      _load();
    }
  }

  Future<void> _openAssignCentresModal(Map<String, dynamic> staff) async {
    final selected = <int>{...(staff['centre_ids'] as List? ?? []).map((e) => (e as num).toInt())};
    bool saving = false;

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text('Assign Centres — ${staff['name']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text('${staff['role_label']}', style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
                const SizedBox(height: 10),
                ..._centres.map((c) {
                  final cid = (c['id'] as num).toInt();
                  return CheckboxListTile(
                    dense: true,
                    contentPadding: EdgeInsets.zero,
                    title: Text('${c['code']} — ${c['name']}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                    value: selected.contains(cid),
                    onChanged: (checked) => setM(() {
                      if (checked == true) {
                        selected.add(cid);
                      } else {
                        selected.remove(cid);
                      }
                    }),
                  );
                }),
                const SizedBox(height: 14),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post(
                              '/settings/users/${staff['id']}/centres',
                              data: {'centre_ids': selected.toList()},
                            );
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Save Assignments'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (saved == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Staff centre assignments updated.')),
      );
      _load();
    }
  }

  Future<void> _openCreateUserModal() async {
    final nameCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final phoneCtrl = TextEditingController();
    final passCtrl = TextEditingController(text: 'Pimifo@2026');
    String roleKey = _roles.isNotEmpty ? '${_roles.first['key']}' : 'assistant_supervisor';
    final selectedCentres = <int>{};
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
                const Text('Create Staff Account', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Full Name *')),
                const SizedBox(height: 10),
                TextField(controller: emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email Address *')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(child: TextField(controller: phoneCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Phone'))),
                    const SizedBox(width: 10),
                    Expanded(child: TextField(controller: passCtrl, decoration: const InputDecoration(labelText: 'Password *'))),
                  ],
                ),
                const SizedBox(height: 10),
                if (_roles.isNotEmpty)
                  DropdownButtonFormField<String>(
                    initialValue: roleKey,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Role *'),
                    items: _roles
                        .map((r) => DropdownMenuItem<String>(value: '${r['key']}', child: Text('${r['label']}')))
                        .toList(),
                    onChanged: (v) => setM(() => roleKey = v ?? roleKey),
                  ),
                if (_centres.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  const Text('Assign Centres', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.textMuted)),
                  ..._centres.map((c) {
                    final cid = (c['id'] as num).toInt();
                    return CheckboxListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      title: Text('${c['code']} — ${c['name']}', style: const TextStyle(fontSize: 13)),
                      value: selectedCentres.contains(cid),
                      onChanged: (v) => setM(() {
                        if (v == true) {
                          selectedCentres.add(cid);
                        } else {
                          selectedCentres.remove(cid);
                        }
                      }),
                    );
                  }),
                ],
                const SizedBox(height: 14),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (nameCtrl.text.trim().isEmpty || emailCtrl.text.trim().isEmpty || passCtrl.text.trim().length < 6) return;
                          setM(() => saving = true);
                          try {
                            await ShmsApiClient.instance.dio.post('/settings/users', data: {
                              'name': nameCtrl.text.trim(),
                              'email': emailCtrl.text.trim(),
                              if (phoneCtrl.text.trim().isNotEmpty) 'phone': phoneCtrl.text.trim(),
                              'role_key': roleKey,
                              'password': passCtrl.text.trim(),
                              'centre_ids': selectedCentres.toList(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Create Staff User'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Staff user account created.')),
      );
      _load();
    }
  }

  Future<void> _toggleUserActive(Map<String, dynamic> staff) async {
    try {
      final resp = await ShmsApiClient.instance.dio.post('/settings/users/${staff['id']}/toggle-active');
      final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Status updated.';
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: ShmsColors.success, content: Text(msg)));
        _load();
      }
    } catch (_) {}
  }

  Future<void> _uploadLogo() async {
    final picker = ImagePicker();
    final picked = await picker.pickImage(source: ImageSource.gallery, imageQuality: 85);
    if (picked == null) return;
    try {
      final form = FormData.fromMap({
        'logo': await MultipartFile.fromFile(picked.path, filename: picked.name),
      });
      await ShmsApiClient.instance.dio.post('/settings/company/logo', data: form);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.success, content: Text('Institution logo updated.')),
        );
        _load();
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.danger, content: Text('Failed to upload logo.')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_restricted) {
      return Scaffold(
        appBar: AppBar(title: const Text('Settings & Centres')),
        body: const Center(
          child: Padding(
            padding: EdgeInsets.all(24),
            child: Text('Settings Center is restricted to Management & Admin roles.', textAlign: TextAlign.center),
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Settings & Centres'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Centres (${_centres.length})'),
            Tab(text: 'Staff (${_users.length})'),
            const Tab(text: 'Branding'),
          ],
        ),
      ),
      floatingActionButton: (_tabCtrl.index == 0 && _canManageSettings)
          ? FloatingActionButton.extended(
              onPressed: _openCreateCentreModal,
              backgroundColor: ShmsColors.pimifoBlue,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add_business_outlined),
              label: const Text('New Centre', style: TextStyle(fontWeight: FontWeight.w700)),
            )
          : (_tabCtrl.index == 1 && _canManageUsers)
              ? FloatingActionButton.extended(
                  onPressed: _openCreateUserModal,
                  backgroundColor: ShmsColors.pimifoBlue,
                  foregroundColor: Colors.white,
                  icon: const Icon(Icons.person_add_alt_1_rounded),
                  label: const Text('New Staff', style: TextStyle(fontWeight: FontWeight.w700)),
                )
              : null,
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : TabBarView(
              controller: _tabCtrl,
              children: [
                // TAB 1: Centres & Beds
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _centres.isEmpty
                      ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No centres created yet. Tap "New Centre" below.'))])
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                          itemCount: _centres.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final c = _centres[idx];
                            return Card(
                              child: Padding(
                                padding: const EdgeInsets.all(14),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text('${c['code']} • ${c['tier']}'.toUpperCase(),
                                            style: ShmsTheme.mono(size: 11, color: ShmsColors.pimifoBlue, weight: FontWeight.w800)),
                                        Text(
                                          '${c['available_beds_count']} / ${c['beds_count']} Beds Free',
                                          style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: ShmsColors.success),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text('${c['name']}', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                                    Text('${c['region']} • ${c['address']}', style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
                                    const SizedBox(height: 10),
                                    Align(
                                      alignment: Alignment.centerRight,
                                      child: ElevatedButton.icon(
                                        onPressed: () => _openAddBedsModal(c),
                                        style: ElevatedButton.styleFrom(
                                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                                          minimumSize: Size.zero,
                                        ),
                                        icon: const Icon(Icons.bed_outlined, size: 17),
                                        label: const Text('Add Room & Beds', style: TextStyle(fontSize: 12)),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            );
                          },
                        ),
                ),

                // TAB 2: Staff Management & Centre Assignment
                RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                    itemCount: _users.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (_, idx) {
                      final u = _users[idx];
                      final codes = (u['centre_codes'] as List? ?? []).join(', ');
                      final active = u['is_active'] != false;
                      return Card(
                        child: ListTile(
                          title: Row(
                            children: [
                              Expanded(
                                child: Text('${u['name']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                              ),
                              if (!active)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                  decoration: BoxDecoration(color: ShmsColors.dangerBg, borderRadius: BorderRadius.circular(4)),
                                  child: const Text('INACTIVE', style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: ShmsColors.danger)),
                                ),
                            ],
                          ),
                          subtitle: Text(
                            '${u['role_label']} • ${codes.isEmpty ? 'No centre assigned' : codes}',
                            style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                          ),
                          trailing: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              TextButton(
                                onPressed: () => _openAssignCentresModal(u),
                                child: const Text('Assign', style: TextStyle(fontWeight: FontWeight.w800)),
                              ),
                              if (_canManageUsers)
                                IconButton(
                                  tooltip: active ? 'Deactivate' : 'Activate',
                                  icon: Icon(
                                    active ? Icons.person_off_outlined : Icons.person_add_outlined,
                                    size: 19,
                                    color: active ? ShmsColors.danger : ShmsColors.success,
                                  ),
                                  onPressed: () => _toggleUserActive(u),
                                ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),

                // TAB 3: Institution Branding
                ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          children: [
                            Container(
                              width: 84,
                              height: 84,
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                shape: BoxShape.circle,
                                border: Border.all(color: ShmsColors.border, width: 2),
                              ),
                              child: ClipOval(
                                child: Image.asset('assets/images/pimifo-logo.png', fit: BoxFit.contain),
                              ),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              '${_company['name'] ?? 'PIMIFO Sober House Management System'}',
                              textAlign: TextAlign.center,
                              style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                            ),
                            const SizedBox(height: 16),
                            if (_canManageSettings)
                              ElevatedButton.icon(
                                onPressed: _uploadLogo,
                                icon: const Icon(Icons.upload_rounded, size: 18),
                                label: const Text('Upload New Institution Logo'),
                              ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
    );
  }
}
