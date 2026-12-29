import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class ReceptionArrivalScreen extends StatefulWidget {
  const ReceptionArrivalScreen({
    super.key,
    required this.centres,
    required this.lookups,
    this.fromInquiry,
    this.editIntake,
  });

  final List<Map<String, dynamic>> centres;
  final Map<String, List<String>> lookups;
  final Map<String, dynamic>? fromInquiry;
  final Map<String, dynamic>? editIntake;

  @override
  State<ReceptionArrivalScreen> createState() => _ReceptionArrivalScreenState();
}

class _ReceptionArrivalScreenState extends State<ReceptionArrivalScreen> {
  final _formKey = GlobalKey<FormState>();

  // Returning client duplicate search
  final _returningSearchCtrl = TextEditingController();
  Timer? _searchDebounce;
  List<Map<String, dynamic>> _returningMatches = [];
  Map<String, dynamic>? _selectedReturning;

  // Core selections
  int? _centreId;
  String _gender = 'Male';
  String _arrivalMode = 'with_guardian';
  String? _region;
  String? _maritalStatus;
  String? _educationLevel;
  String? _referralSource;
  String? _primarySubstance;
  String? _guardianRelationship;
  bool _showSponsor = false;
  DateTime? _dob;

  // Text controllers
  final _firstNameCtrl = TextEditingController();
  final _middleNameCtrl = TextEditingController();
  final _lastNameCtrl = TextEditingController();
  final _aliasCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _nationalIdCtrl = TextEditingController();
  final _districtWardCtrl = TextEditingController();
  final _homeAddressCtrl = TextEditingController();
  final _occupationCtrl = TextEditingController();
  final _referringInstCtrl = TextEditingController();
  final _reasonCtrl = TextEditingController();
  final _priorRehabCtrl = TextEditingController();
  final _guardianNameCtrl = TextEditingController();
  final _guardianPhoneCtrl = TextEditingController();
  final _guardianAltPhoneCtrl = TextEditingController();
  final _guardianRegionCtrl = TextEditingController();
  final _guardianDistrictCtrl = TextEditingController();
  final _guardianStreetCtrl = TextEditingController();
  final _sponsorNameCtrl = TextEditingController();
  final _sponsorRelCtrl = TextEditingController();
  final _sponsorPhoneCtrl = TextEditingController();
  final _sponsorEmailCtrl = TextEditingController();
  final _adminNotesCtrl = TextEditingController();

  bool _submitting = false;
  String? _errorMsg;

  bool get _isEdit => widget.editIntake != null;

  @override
  void initState() {
    super.initState();
    if (widget.centres.isNotEmpty) {
      _centreId = (widget.centres.first['id'] as num?)?.toInt();
    }
    _prefill();
  }

  void _prefill() {
    final inq = widget.fromInquiry;
    if (inq != null) {
      final cid = (inq['centre_id'] as num?)?.toInt();
      if (cid != null && widget.centres.any((c) => (c['id'] as num?)?.toInt() == cid)) {
        _centreId = cid;
      }
      _aliasCtrl.text = '${inq['client_alias'] ?? ''}';
      _guardianNameCtrl.text = '${inq['caller_name'] ?? ''}';
      _guardianPhoneCtrl.text = '${inq['caller_phone'] ?? ''}';
      final rel = '${inq['relationship'] ?? ''}';
      if (rel.isNotEmpty) _guardianRelationship = rel;
      final sub = '${inq['substance_concern'] ?? ''}';
      if (sub.isNotEmpty) _primarySubstance = sub;
      final ref = '${inq['referral_source'] ?? ''}';
      if (ref.isNotEmpty) _referralSource = ref;
      _adminNotesCtrl.text = '${inq['notes'] ?? ''}';
    }

    final edit = widget.editIntake;
    if (edit != null) {
      final cid = (edit['centre_id'] as num?)?.toInt();
      if (cid != null) _centreId = cid;
      _arrivalMode = '${edit['arrival_mode'] ?? 'with_guardian'}';
      _referringInstCtrl.text = '${edit['referring_institution'] ?? ''}';
      _reasonCtrl.text = '${edit['reason_for_rehab'] ?? ''}';
      _adminNotesCtrl.text = '${edit['administrative_notes'] ?? ''}';

      final cd = edit['client_details'] as Map<String, dynamic>?;
      if (cd != null) {
        _firstNameCtrl.text = '${cd['first_name'] ?? ''}';
        _middleNameCtrl.text = '${cd['middle_name'] ?? ''}';
        _lastNameCtrl.text = '${cd['last_name'] ?? ''}';
        _aliasCtrl.text = '${cd['alias_name'] ?? ''}';
        if ('${cd['gender'] ?? ''}'.isNotEmpty) _gender = '${cd['gender']}';
        final dobStr = '${cd['dob'] ?? ''}';
        if (dobStr.isNotEmpty) _dob = DateTime.tryParse(dobStr);
        _phoneCtrl.text = '${cd['phone'] ?? ''}';
        _nationalIdCtrl.text = '${cd['national_id'] ?? ''}';
        if ('${cd['region'] ?? ''}'.isNotEmpty) _region = '${cd['region']}';
        _districtWardCtrl.text = '${cd['district_ward'] ?? ''}';
        _homeAddressCtrl.text = '${cd['home_address'] ?? ''}';
        if ('${cd['marital_status'] ?? ''}'.isNotEmpty) _maritalStatus = '${cd['marital_status']}';
        if ('${cd['education_level'] ?? ''}'.isNotEmpty) _educationLevel = '${cd['education_level']}';
        _occupationCtrl.text = '${cd['occupation'] ?? ''}';
        if ('${cd['referral_source'] ?? ''}'.isNotEmpty) _referralSource = '${cd['referral_source']}';
        if ('${cd['primary_substance'] ?? ''}'.isNotEmpty) _primarySubstance = '${cd['primary_substance']}';
        _priorRehabCtrl.text = '${cd['prior_rehab_history'] ?? ''}';
      }

      final g = edit['guardian'] as Map<String, dynamic>?;
      if (g != null) {
        _guardianNameCtrl.text = '${g['full_name'] ?? ''}';
        if ('${g['relationship'] ?? ''}'.isNotEmpty) _guardianRelationship = '${g['relationship']}';
        _guardianPhoneCtrl.text = '${g['phone'] ?? ''}';
        _guardianAltPhoneCtrl.text = '${g['alt_phone'] ?? ''}';
        _guardianRegionCtrl.text = '${g['region'] ?? ''}';
        _guardianDistrictCtrl.text = '${g['district'] ?? ''}';
        _guardianStreetCtrl.text = '${g['street'] ?? ''}';
      }

      final s = edit['sponsor'] as Map<String, dynamic>?;
      if (s != null && '${s['full_name'] ?? ''}'.isNotEmpty) {
        _showSponsor = true;
        _sponsorNameCtrl.text = '${s['full_name'] ?? ''}';
        _sponsorRelCtrl.text = '${s['relationship'] ?? ''}';
        _sponsorPhoneCtrl.text = '${s['phone'] ?? ''}';
        _sponsorEmailCtrl.text = '${s['email'] ?? ''}';
      }
    }
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _returningSearchCtrl.dispose();
    _firstNameCtrl.dispose();
    _middleNameCtrl.dispose();
    _lastNameCtrl.dispose();
    _aliasCtrl.dispose();
    _phoneCtrl.dispose();
    _nationalIdCtrl.dispose();
    _districtWardCtrl.dispose();
    _homeAddressCtrl.dispose();
    _occupationCtrl.dispose();
    _referringInstCtrl.dispose();
    _reasonCtrl.dispose();
    _priorRehabCtrl.dispose();
    _guardianNameCtrl.dispose();
    _guardianPhoneCtrl.dispose();
    _guardianAltPhoneCtrl.dispose();
    _guardianRegionCtrl.dispose();
    _guardianDistrictCtrl.dispose();
    _guardianStreetCtrl.dispose();
    _sponsorNameCtrl.dispose();
    _sponsorRelCtrl.dispose();
    _sponsorPhoneCtrl.dispose();
    _sponsorEmailCtrl.dispose();
    _adminNotesCtrl.dispose();
    super.dispose();
  }

  void _onReturningSearch(String q) {
    _searchDebounce?.cancel();
    if (q.trim().length < 2) {
      setState(() => _returningMatches = []);
      return;
    }
    _searchDebounce = Timer(const Duration(milliseconds: 350), () async {
      try {
        final resp = await ShmsApiClient.instance.dio.get(
          '/reception/clients/search',
          queryParameters: {'q': q.trim()},
        );
        final data = resp.data;
        if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
          setState(() {
            _returningMatches = (data['clients'] as List? ?? [])
                .map((e) => Map<String, dynamic>.from(e as Map))
                .toList();
          });
        }
      } catch (_) {}
    });
  }

  Future<void> _pickDob() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _dob ?? DateTime(1995, 1, 1),
      firstDate: DateTime(1930),
      lastDate: DateTime.now(),
    );
    if (picked != null) {
      setState(() => _dob = picked);
    }
  }

  Future<void> _submit(String action) async {
    if (_centreId == null) {
      setState(() => _errorMsg = 'Please select a centre first.');
      return;
    }

    String? emergencyNotes;
    if (action == 'emergency') {
      emergencyNotes = await _askEmergencyReason();
      if (emergencyNotes == null) return;
    }

    final isReturning = _isEdit || _selectedReturning != null;
    if (!isReturning && _firstNameCtrl.text.trim().isEmpty) {
      setState(() => _errorMsg = 'Client First Name is required.');
      return;
    }
    if (!isReturning && action != 'emergency' && _lastNameCtrl.text.trim().isEmpty) {
      setState(() => _errorMsg = 'Client Last Name is required.');
      return;
    }
    if (action == 'handover') {
      if ((_primarySubstance ?? '').isEmpty) {
        setState(() => _errorMsg = 'Primary Substance is required before Clinical Handover.');
        return;
      }
      if (_reasonCtrl.text.trim().isEmpty) {
        setState(() => _errorMsg = 'Reason for Rehab is required before Clinical Handover.');
        return;
      }
      if (_arrivalMode == 'with_guardian' && !isReturning) {
        if (_guardianNameCtrl.text.trim().isEmpty || _guardianPhoneCtrl.text.trim().isEmpty) {
          setState(() => _errorMsg = 'Guardian Name and Phone are required for With Guardian arrival.');
          return;
        }
      }
    }

    setState(() {
      _submitting = true;
      _errorMsg = null;
    });

    final payload = <String, dynamic>{
      'submit_action': action,
      'centre_id': _centreId,
      if (_selectedReturning != null) 'existing_client_id': _selectedReturning!['id'],
      if (widget.fromInquiry != null) 'inquiry_id': widget.fromInquiry!['id'],
      if (_firstNameCtrl.text.trim().isNotEmpty) 'first_name': _firstNameCtrl.text.trim(),
      if (_middleNameCtrl.text.trim().isNotEmpty) 'middle_name': _middleNameCtrl.text.trim(),
      if (_lastNameCtrl.text.trim().isNotEmpty) 'last_name': _lastNameCtrl.text.trim(),
      if (_aliasCtrl.text.trim().isNotEmpty) 'alias_name': _aliasCtrl.text.trim(),
      'gender': _gender,
      if (_dob != null)
        'dob': '${_dob!.year.toString().padLeft(4, '0')}-${_dob!.month.toString().padLeft(2, '0')}-${_dob!.day.toString().padLeft(2, '0')}',
      if (_phoneCtrl.text.trim().isNotEmpty) 'phone': _phoneCtrl.text.trim(),
      if (_nationalIdCtrl.text.trim().isNotEmpty) 'national_id': _nationalIdCtrl.text.trim(),
      if (_region != null) 'region': _region,
      if (_districtWardCtrl.text.trim().isNotEmpty) 'district_ward': _districtWardCtrl.text.trim(),
      if (_homeAddressCtrl.text.trim().isNotEmpty) 'home_address': _homeAddressCtrl.text.trim(),
      if (_maritalStatus != null) 'marital_status': _maritalStatus,
      if (_educationLevel != null) 'education_level': _educationLevel,
      if (_occupationCtrl.text.trim().isNotEmpty) 'occupation': _occupationCtrl.text.trim(),
      'arrival_mode': _arrivalMode,
      if (_referringInstCtrl.text.trim().isNotEmpty) 'referring_institution': _referringInstCtrl.text.trim(),
      if (_referralSource != null) 'referral_source': _referralSource,
      if (_primarySubstance != null) 'primary_substance': _primarySubstance,
      if (_reasonCtrl.text.trim().isNotEmpty) 'reason_for_rehab': _reasonCtrl.text.trim(),
      if (_priorRehabCtrl.text.trim().isNotEmpty) 'prior_rehab_history': _priorRehabCtrl.text.trim(),
      if (_guardianNameCtrl.text.trim().isNotEmpty) 'guardian_name': _guardianNameCtrl.text.trim(),
      if (_guardianRelationship != null) 'guardian_relationship': _guardianRelationship,
      if (_guardianPhoneCtrl.text.trim().isNotEmpty) 'guardian_phone': _guardianPhoneCtrl.text.trim(),
      if (_guardianAltPhoneCtrl.text.trim().isNotEmpty) 'guardian_alt_phone': _guardianAltPhoneCtrl.text.trim(),
      if (_guardianRegionCtrl.text.trim().isNotEmpty) 'guardian_region': _guardianRegionCtrl.text.trim(),
      if (_guardianDistrictCtrl.text.trim().isNotEmpty) 'guardian_district': _guardianDistrictCtrl.text.trim(),
      if (_guardianStreetCtrl.text.trim().isNotEmpty) 'guardian_street': _guardianStreetCtrl.text.trim(),
      if (_showSponsor && _sponsorNameCtrl.text.trim().isNotEmpty) ...{
        'sponsor_full_name': _sponsorNameCtrl.text.trim(),
        if (_sponsorRelCtrl.text.trim().isNotEmpty) 'sponsor_relationship': _sponsorRelCtrl.text.trim(),
        if (_sponsorPhoneCtrl.text.trim().isNotEmpty) 'sponsor_phone': _sponsorPhoneCtrl.text.trim(),
        if (_sponsorEmailCtrl.text.trim().isNotEmpty) 'sponsor_email': _sponsorEmailCtrl.text.trim(),
      },
      if (_adminNotesCtrl.text.trim().isNotEmpty) 'administrative_notes': _adminNotesCtrl.text.trim(),
      if (emergencyNotes != null) 'emergency_notes': emergencyNotes,
    };

    try {
      final resp = _isEdit
          ? await ShmsApiClient.instance.dio.put(
              '/reception/intakes/${widget.editIntake!['id']}',
              data: payload,
            )
          : await ShmsApiClient.instance.dio.post(
              '/reception/intakes',
              data: payload,
            );
      final data = resp.data;
      if (!mounted) return;
      HapticFeedback.mediumImpact();
      final msg = (data is Map<String, dynamic> ? data['message'] : null)?.toString() ??
          'Client arrival saved.';
      Navigator.of(context).pop({'saved': true, 'message': msg, 'id': data is Map ? data['id'] : null});
    } on DioException catch (e) {
      String msg = 'Could not save client arrival.';
      final respData = e.response?.data;
      if (respData is Map<String, dynamic>) {
        if (respData['errors'] is Map) {
          final firstErr = (respData['errors'] as Map).values.first;
          if (firstErr is List && firstErr.isNotEmpty) {
            msg = '${firstErr.first}';
          }
        } else if (respData['message'] != null) {
          msg = '${respData['message']}';
        }
      }
      if (mounted) {
        setState(() {
          _submitting = false;
          _errorMsg = msg;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _submitting = false;
          _errorMsg = 'Network error. Please try again.';
        });
      }
    }
  }

  Future<String?> _askEmergencyReason() async {
    final ctrl = TextEditingController();
    return showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.emergency_rounded, color: ShmsColors.danger),
            SizedBox(width: 8),
            Text('Emergency Clinical Alert', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
          ],
        ),
        content: TextField(
          controller: ctrl,
          maxLines: 3,
          autofocus: true,
          decoration: const InputDecoration(
            labelText: 'Describe immediate medical crisis *',
            hintText: 'e.g. Severe withdrawal, unconscious, acute agitation...',
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Cancel')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.danger),
            onPressed: () {
              final text = ctrl.text.trim();
              if (text.isEmpty) return;
              Navigator.of(ctx).pop(text);
            },
            child: const Text('Trigger Alert'),
          ),
        ],
      ),
    );
  }

  List<String> _optionsWithCurrent(List<String> base, String? current) {
    final list = List<String>.from(base);
    if (current != null && current.isNotEmpty && !list.contains(current)) {
      list.insert(0, current);
    }
    return list;
  }

  @override
  Widget build(BuildContext context) {
    final regions = _optionsWithCurrent(widget.lookups['regions'] ?? [], _region);
    final substances = _optionsWithCurrent(widget.lookups['substances'] ?? [], _primarySubstance);
    final relationships = _optionsWithCurrent(widget.lookups['relationships'] ?? [], _guardianRelationship);
    final referrals = _optionsWithCurrent(widget.lookups['referral_sources'] ?? [], _referralSource);
    final maritals = _optionsWithCurrent(widget.lookups['marital_statuses'] ?? [], _maritalStatus);
    final educations = _optionsWithCurrent(widget.lookups['education_levels'] ?? [], _educationLevel);

    return Scaffold(
      appBar: AppBar(
        title: Text(_isEdit ? 'Edit Draft Intake' : 'Receive New Client'),
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
          children: [
            if (_errorMsg != null)
              Container(
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: ShmsColors.dangerBg,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: ShmsColors.danger.withValues(alpha: 0.4)),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.error_outline_rounded, color: ShmsColors.danger, size: 18),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _errorMsg!,
                        style: const TextStyle(color: ShmsColors.danger, fontSize: 12.5, fontWeight: FontWeight.w600),
                      ),
                    ),
                  ],
                ),
              ),

            if (widget.fromInquiry != null)
              Container(
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: ShmsColors.pimifoBlue.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: ShmsColors.pimifoBlue.withValues(alpha: 0.3)),
                ),
                child: Text(
                  'Converting Inquiry ${widget.fromInquiry!['ref_code']} (${widget.fromInquiry!['caller_name']})',
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: ShmsColors.pimifoBlue),
                ),
              ),

            // SECTION 1: Centre & Returning Client Check
            _SectionCard(
              step: '1',
              title: 'Centre & Duplicate Check',
              children: [
                if (widget.centres.isEmpty)
                  const Text(
                    'No active centres available. Ask Admin to create a centre first.',
                    style: TextStyle(color: ShmsColors.danger, fontSize: 12.5, fontWeight: FontWeight.w600),
                  )
                else
                  DropdownButtonFormField<int>(
                    initialValue: _centreId,
                    decoration: const InputDecoration(labelText: 'Receiving Centre *'),
                    items: widget.centres
                        .map((c) => DropdownMenuItem<int>(
                              value: (c['id'] as num).toInt(),
                              child: Text('${c['code']} — ${c['name']}'),
                            ))
                        .toList(),
                    onChanged: _isEdit ? null : (v) => setState(() => _centreId = v),
                  ),
                if (!_isEdit) ...[
                  const SizedBox(height: 12),
                  if (_selectedReturning != null)
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: ShmsColors.successBg,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.person_search_rounded, color: ShmsColors.success, size: 18),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Returning Client: ${_selectedReturning!['full_name']} (${_selectedReturning!['client_code']})',
                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: ShmsColors.success),
                            ),
                          ),
                          IconButton(
                            onPressed: () => setState(() => _selectedReturning = null),
                            icon: const Icon(Icons.close_rounded, size: 18),
                            padding: EdgeInsets.zero,
                            constraints: const BoxConstraints(),
                          ),
                        ],
                      ),
                    )
                  else ...[
                    TextField(
                      controller: _returningSearchCtrl,
                      onChanged: _onReturningSearch,
                      decoration: const InputDecoration(
                        labelText: 'Returning Client? Search name, phone or NIDA',
                        prefixIcon: Icon(Icons.search_rounded, size: 18),
                      ),
                    ),
                    if (_returningMatches.isNotEmpty)
                      Container(
                        margin: const EdgeInsets.only(top: 6),
                        decoration: BoxDecoration(
                          border: Border.all(color: ShmsColors.border),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Column(
                          children: _returningMatches.map((m) {
                            return ListTile(
                              dense: true,
                              title: Text('${m['full_name']} (${m['client_code']})',
                                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                              subtitle: Text('${m['phone']} • ${m['region']}', style: const TextStyle(fontSize: 11)),
                              trailing: const Text('Select',
                                  style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: ShmsColors.pimifoBlue)),
                              onTap: () {
                                setState(() {
                                  _selectedReturning = m;
                                  _returningMatches = [];
                                  _returningSearchCtrl.clear();
                                  _firstNameCtrl.text = '${m['first_name'] ?? ''}';
                                  _middleNameCtrl.text = '${m['middle_name'] ?? ''}';
                                  _lastNameCtrl.text = '${m['last_name'] ?? ''}';
                                  _phoneCtrl.text = '${m['phone'] ?? ''}';
                                  if ('${m['gender'] ?? ''}'.isNotEmpty) _gender = '${m['gender']}';
                                  if ('${m['guardian_name'] ?? ''}'.isNotEmpty) {
                                    _guardianNameCtrl.text = '${m['guardian_name']}';
                                  }
                                  if ('${m['guardian_phone'] ?? ''}'.isNotEmpty) {
                                    _guardianPhoneCtrl.text = '${m['guardian_phone']}';
                                  }
                                });
                              },
                            );
                          }).toList(),
                        ),
                      ),
                  ],
                ],
              ],
            ),
            const SizedBox(height: 14),

            // SECTION 2: Client Identity & Contact
            _SectionCard(
              step: '2',
              title: 'Client Identity & Contact',
              children: [
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _firstNameCtrl,
                        textCapitalization: TextCapitalization.words,
                        decoration: const InputDecoration(labelText: 'First Name *'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _lastNameCtrl,
                        textCapitalization: TextCapitalization.words,
                        decoration: const InputDecoration(labelText: 'Last Name *'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _middleNameCtrl,
                        textCapitalization: TextCapitalization.words,
                        decoration: const InputDecoration(labelText: 'Middle Name'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _aliasCtrl,
                        decoration: const InputDecoration(labelText: 'Alias / Nickname'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _gender,
                        decoration: const InputDecoration(labelText: 'Gender *'),
                        items: const [
                          DropdownMenuItem(value: 'Male', child: Text('Male')),
                          DropdownMenuItem(value: 'Female', child: Text('Female')),
                        ],
                        onChanged: (v) => setState(() => _gender = v ?? 'Male'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: InkWell(
                        onTap: _pickDob,
                        child: InputDecorator(
                          decoration: const InputDecoration(
                            labelText: 'Date of Birth',
                            suffixIcon: Icon(Icons.calendar_today_outlined, size: 16),
                          ),
                          child: Text(
                            _dob == null
                                ? 'Select date'
                                : '${_dob!.day.toString().padLeft(2, '0')}/${_dob!.month.toString().padLeft(2, '0')}/${_dob!.year}',
                            style: TextStyle(
                              fontSize: 13.5,
                              color: _dob == null ? ShmsColors.textMuted : ShmsColors.textPrimary,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _phoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: const InputDecoration(labelText: 'Client Phone'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _nationalIdCtrl,
                        decoration: const InputDecoration(labelText: 'National ID / NIDA'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _region,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Region'),
                        items: regions.map((r) => DropdownMenuItem(value: r, child: Text(r))).toList(),
                        onChanged: (v) => setState(() => _region = v),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _districtWardCtrl,
                        decoration: const InputDecoration(labelText: 'District / Ward'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _homeAddressCtrl,
                  decoration: const InputDecoration(labelText: 'Home / Street Address'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _maritalStatus,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Marital Status'),
                        items: maritals.map((m) => DropdownMenuItem(value: m, child: Text(m))).toList(),
                        onChanged: (v) => setState(() => _maritalStatus = v),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _educationLevel,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Education'),
                        items: educations.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                        onChanged: (v) => setState(() => _educationLevel = v),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _occupationCtrl,
                  decoration: const InputDecoration(labelText: 'Occupation'),
                ),
              ],
            ),
            const SizedBox(height: 14),

            // SECTION 3: Arrival & Recovery Reason
            _SectionCard(
              step: '3',
              title: 'Arrival & Recovery Details',
              children: [
                DropdownButtonFormField<String>(
                  initialValue: _arrivalMode,
                  decoration: const InputDecoration(labelText: 'Arrival Mode *'),
                  items: const [
                    DropdownMenuItem(value: 'with_guardian', child: Text('Arrived with Guardian / Family')),
                    DropdownMenuItem(value: 'institutional_referral', child: Text('Institutional / Hospital Referral')),
                    DropdownMenuItem(value: 'adult_self_referral', child: Text('Adult Self-Referral')),
                  ],
                  onChanged: (v) => setState(() => _arrivalMode = v ?? 'with_guardian'),
                ),
                if (_arrivalMode == 'institutional_referral') ...[
                  const SizedBox(height: 10),
                  TextField(
                    controller: _referringInstCtrl,
                    decoration: const InputDecoration(labelText: 'Referring Institution / Hospital'),
                  ),
                ],
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _primarySubstance,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Primary Substance *'),
                        items: substances.map((s) => DropdownMenuItem(value: s, child: Text(s))).toList(),
                        onChanged: (v) => setState(() => _primarySubstance = v),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _referralSource,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Referral Source'),
                        items: referrals.map((r) => DropdownMenuItem(value: r, child: Text(r))).toList(),
                        onChanged: (v) => setState(() => _referralSource = v),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _reasonCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(
                    labelText: 'Reason for Rehabilitation *',
                    hintText: 'Summarize why the client is seeking residential care...',
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _priorRehabCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Prior Rehab History (Optional)',
                  ),
                ),
              ],
            ),
            const SizedBox(height: 14),

            // SECTION 4: Guardian / Next of Kin & Notes
            _SectionCard(
              step: '4',
              title: 'Guardian / Next of Kin & Notes',
              children: [
                TextField(
                  controller: _guardianNameCtrl,
                  textCapitalization: TextCapitalization.words,
                  decoration: InputDecoration(
                    labelText: _arrivalMode == 'with_guardian'
                        ? 'Guardian Full Name *'
                        : 'Guardian / Next of Kin Name',
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _guardianRelationship,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Relationship'),
                        items: relationships.map((r) => DropdownMenuItem(value: r, child: Text(r))).toList(),
                        onChanged: (v) => setState(() => _guardianRelationship = v),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _guardianPhoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: InputDecoration(
                          labelText: _arrivalMode == 'with_guardian' ? 'Guardian Phone *' : 'Guardian Phone',
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _guardianAltPhoneCtrl,
                        keyboardType: TextInputType.phone,
                        decoration: const InputDecoration(labelText: 'Alt Phone'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _guardianRegionCtrl,
                        decoration: const InputDecoration(labelText: 'Guardian Region'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _guardianDistrictCtrl,
                        decoration: const InputDecoration(labelText: 'District'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _guardianStreetCtrl,
                        decoration: const InputDecoration(labelText: 'Street / Ward'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                SwitchListTile.adaptive(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Add Separate Sponsor', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                  subtitle: const Text('Toggle if another person/organization sponsors fees', style: TextStyle(fontSize: 11)),
                  value: _showSponsor,
                  onChanged: (v) => setState(() => _showSponsor = v),
                ),
                if (_showSponsor) ...[
                  const SizedBox(height: 6),
                  TextField(
                    controller: _sponsorNameCtrl,
                    decoration: const InputDecoration(labelText: 'Sponsor Full Name'),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _sponsorRelCtrl,
                          decoration: const InputDecoration(labelText: 'Relationship'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: _sponsorPhoneCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: const InputDecoration(labelText: 'Sponsor Phone'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _sponsorEmailCtrl,
                    keyboardType: TextInputType.emailAddress,
                    decoration: const InputDecoration(labelText: 'Sponsor Email'),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(
                  controller: _adminNotesCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(labelText: 'Administrative Notes (Non-Clinical)'),
                ),
              ],
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Container(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
          decoration: const BoxDecoration(
            color: Colors.white,
            border: Border(top: BorderSide(color: ShmsColors.border)),
          ),
          child: Row(
            children: [
              IconButton.filled(
                onPressed: _submitting ? null : () => _submit('emergency'),
                style: IconButton.styleFrom(
                  backgroundColor: ShmsColors.danger,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  minimumSize: const Size(48, 48),
                ),
                tooltip: 'Trigger Emergency Clinical Alert',
                icon: const Icon(Icons.emergency_rounded),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton(
                  onPressed: _submitting ? null : () => _submit('draft'),
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    side: const BorderSide(color: ShmsColors.border),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: const Text('Save Draft', style: TextStyle(fontWeight: FontWeight.w700, color: ShmsColors.textPrimary)),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                flex: 2,
                child: ElevatedButton(
                  onPressed: _submitting ? null : () => _submit('handover'),
                  child: _submitting
                      ? const SizedBox(
                          height: 18,
                          width: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Text('Hand Over to Clinical'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _SectionCard extends StatelessWidget {
  const _SectionCard({
    required this.step,
    required this.title,
    required this.children,
  });

  final String step;
  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: ShmsColors.navy,
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    step,
                    style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800),
                  ),
                ),
                const SizedBox(width: 8),
                Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
              ],
            ),
            const SizedBox(height: 12),
            ...children,
          ],
        ),
      ),
    );
  }
}
