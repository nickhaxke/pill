import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class RecoverySessionsScreen extends StatefulWidget {
  const RecoverySessionsScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<RecoverySessionsScreen> createState() => _RecoverySessionsScreenState();
}

class _RecoverySessionsScreenState extends State<RecoverySessionsScreen> {
  bool _loading = true;
  List<Map<String, dynamic>> _centres = [];
  List<Map<String, dynamic>> _sessions = [];
  List<Map<String, dynamic>> _residents = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/operations/sessions');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _centres = (data['centres'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _sessions = (data['sessions'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _residents = (data['residents'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openCreateSessionModal() async {
    int? centreId = _centres.isNotEmpty ? (_centres.first['id'] as num?)?.toInt() : null;
    String sessionType = 'founder_talk';
    final topicCtrl = TextEditingController();
    final facilitatorCtrl = TextEditingController(text: '${widget.user['name'] ?? ''}');
    final notesCtrl = TextEditingController();
    final attendedIds = <int>{};
    bool saving = false;

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setM) {
          final centreResidents = _residents
              .where((r) => centreId == null || (r['centre_id'] as num?)?.toInt() == centreId)
              .toList();
          return SafeArea(
            child: SingleChildScrollView(
              padding: EdgeInsets.fromLTRB(20, 16, 20, MediaQuery.of(ctx).viewInsets.bottom + 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('Publish Recovery Session / Lesson', style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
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
                    initialValue: sessionType,
                    decoration: const InputDecoration(labelText: 'Session Type *'),
                    items: const [
                      DropdownMenuItem(value: 'founder_talk', child: Text('Bi. Pill / Founder Talk')),
                      DropdownMenuItem(value: '12_step', child: Text('12-Step Recovery')),
                      DropdownMenuItem(value: 'life_skills', child: Text('Life Skills & Discipline')),
                      DropdownMenuItem(value: 'group_therapy', child: Text('Group Therapy')),
                      DropdownMenuItem(value: 'spiritual', child: Text('Spiritual & Motivation')),
                      DropdownMenuItem(value: 'family_education', child: Text('Family Education')),
                    ],
                    onChanged: (v) => setM(() => sessionType = v ?? 'founder_talk'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: topicCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Lesson / Session Topic *',
                      hintText: 'e.g. Honesty, Forgiveness & Rebuilding Trust',
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: facilitatorCtrl,
                    decoration: const InputDecoration(labelText: 'Facilitator / Speaker Name'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: notesCtrl,
                    maxLines: 5,
                    decoration: const InputDecoration(
                      labelText: 'Lesson Content / Key Teachings *',
                      hintText: 'Write key takeaways, reflections, or teaching notes...',
                    ),
                  ),
                  if (centreResidents.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    Text(
                      'Residents Attended (${attendedIds.length}/${centreResidents.length})',
                      style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: ShmsColors.textMuted),
                    ),
                    const SizedBox(height: 4),
                    ...centreResidents.take(20).map((r) {
                      final aid = (r['admission_id'] as num).toInt();
                      return CheckboxListTile(
                        dense: true,
                        contentPadding: EdgeInsets.zero,
                        title: Text('${r['full_name']}', style: const TextStyle(fontSize: 13.5)),
                        value: attendedIds.contains(aid),
                        onChanged: (v) => setM(() {
                          if (v == true) {
                            attendedIds.add(aid);
                          } else {
                            attendedIds.remove(aid);
                          }
                        }),
                      );
                    }),
                  ],
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (topicCtrl.text.trim().isEmpty || notesCtrl.text.trim().isEmpty) return;
                            setM(() => saving = true);
                            try {
                              await ShmsApiClient.instance.dio.post('/operations/sessions', data: {
                                if (centreId != null) 'centre_id': centreId,
                                'session_type': sessionType,
                                'topic': topicCtrl.text.trim(),
                                'facilitator_name': facilitatorCtrl.text.trim(),
                                'summary_notes': notesCtrl.text.trim(),
                                'attended_admission_ids': attendedIds.toList(),
                              });
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (_) {
                              setM(() => saving = false);
                            }
                          },
                    child: saving
                        ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                        : const Text('Publish Lesson / Session'),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Recovery lesson published cleanly!')),
      );
      _load();
    }
  }

  void _openLessonReader(Map<String, dynamic> s) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (ctx) => SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(22),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                '${s['type_label']}  •  ${s['centre_code']}',
                style: ShmsTheme.mono(size: 11.5, color: ShmsColors.pimifoBlue, weight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              Text('${s['topic']}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 6),
              Text(
                'By ${s['facilitator_name']}  •  ${s['session_date']}  •  ${s['attended_count']} attended',
                style: const TextStyle(fontSize: 12.5, color: ShmsColors.textMuted),
              ),
              const Divider(height: 24),
              Text(
                '${s['summary_notes']}',
                style: const TextStyle(fontSize: 14.5, height: 1.55, color: ShmsColors.textPrimary),
              ),
              const SizedBox(height: 20),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Recovery Sessions & Lessons')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateSessionModal,
        backgroundColor: ShmsColors.pimifoBlue,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.menu_book_rounded),
        label: const Text('New Lesson', style: TextStyle(fontWeight: FontWeight.w800)),
      ),
      body: RefreshIndicator(
        color: ShmsColors.pimifoBlue,
        onRefresh: _load,
        child: _loading
            ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
            : _sessions.isEmpty
                ? ListView(
                    children: [
                      const SizedBox(height: 100),
                      const Icon(Icons.menu_book_outlined, size: 48, color: ShmsColors.textMuted),
                      const SizedBox(height: 10),
                      const Center(
                        child: Text(
                          'No recovery sessions published yet.',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                        ),
                      ),
                      const SizedBox(height: 6),
                      const Center(
                        child: Text(
                          'Tap "New Lesson" to post a talk, 12-Step class, or life skills lesson.',
                          style: TextStyle(fontSize: 12.5, color: ShmsColors.textMuted),
                        ),
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                    itemCount: _sessions.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final s = _sessions[idx];
                      final isFounder = '${s['session_type']}' == 'founder_talk';
                      return Card(
                        child: InkWell(
                          borderRadius: BorderRadius.circular(16),
                          onTap: () => _openLessonReader(s),
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                      decoration: BoxDecoration(
                                        color: isFounder
                                            ? ShmsColors.pimifoBlue.withValues(alpha: 0.12)
                                            : ShmsColors.canvas,
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        '${s['type_label']}'.toUpperCase(),
                                        style: TextStyle(
                                          fontSize: 10.5,
                                          fontWeight: FontWeight.w800,
                                          color: isFounder ? ShmsColors.pimifoBlue : ShmsColors.textMuted,
                                        ),
                                      ),
                                    ),
                                    Text(
                                      '${s['session_date']} • ${s['centre_code']}',
                                      style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                Text('${s['topic']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                                const SizedBox(height: 4),
                                Text(
                                  '${s['summary_notes']}',
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 13, color: ShmsColors.textMuted, height: 1.4),
                                ),
                                const SizedBox(height: 8),
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      'Speaker: ${s['facilitator_name']}',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.navy),
                                    ),
                                    Text(
                                      '${s['attended_count']} attended',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.success),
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
    );
  }
}
