import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../cashier/cashier_screen.dart';
import '../clients/reception_inquiries_screen.dart';
import '../clinical/clinical_screen.dart';
import '../hr/hr_screen.dart';
import '../inventory/inventory_screen.dart';
import '../modules/notifications_screen.dart';
import '../reports/reports_screen.dart';
import '../sessions/recovery_sessions_screen.dart';
import '../updater/update_service.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({
    super.key,
    required this.user,
    required this.updateInfo,
    required this.onApprovalsCount,
    required this.onNavigateTab,
    required this.onOpenUpdate,
  });

  final Map<String, dynamic> user;
  final AppUpdateInfo? updateInfo;
  final ValueChanged<int> onApprovalsCount;
  final ValueChanged<int> onNavigateTab;
  final VoidCallback onOpenUpdate;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic>? _data;
  int? _selectedCentreId;
  int _selectedMonthIdx = 5;

  List<Map<String, dynamic>> get _centres {
    final raw = widget.user['centres'];
    if (raw is List) {
      return raw.map((e) => Map<String, dynamic>.from(e as Map)).toList();
    }
    return [];
  }

  String get _selectedCentreLabel {
    if (_selectedCentreId == null) {
      return 'All Centres (${_centres.length})';
    }
    final found = _centres.where((c) => c['id'] == _selectedCentreId).firstOrNull;
    return found != null ? '${found['code']}' : 'Centre';
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final resp = await ShmsApiClient.instance.dio.get(
        '/dashboard',
        queryParameters: _selectedCentreId != null ? {'centre_id': _selectedCentreId} : null,
      );
      final body = resp.data;
      if (body is Map<String, dynamic> && body['ok'] == true) {
        if (!mounted) return;
        setState(() {
          _data = body;
          _loading = false;
        });
        widget.onApprovalsCount((body['pending_approvals'] as num?)?.toInt() ?? 0);
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = 'Unable to load dashboard. Pull down to retry.';
        });
      }
    }
  }

  Future<void> _openCentreSwitcher() async {
    HapticFeedback.lightImpact();
    await showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ShmsColors.border,
                    borderRadius: BorderRadius.circular(4),
                  ),
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Select Active Centre Scope',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 12),
              _centreOption(ctx, null, 'All Centres (${_centres.length})'),
              ..._centres.map(
                (c) => _centreOption(ctx, c['id'] as int, '${c['name']} (${c['code']})'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _centreOption(BuildContext ctx, int? id, String label) {
    final selected = _selectedCentreId == id;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () {
          Navigator.of(ctx).pop();
          setState(() => _selectedCentreId = id);
          _load();
        },
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
          decoration: BoxDecoration(
            color: selected ? ShmsColors.pimifoBlue.withValues(alpha: 0.08) : Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: selected ? ShmsColors.pimifoBlue : ShmsColors.border,
            ),
          ),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: selected ? ShmsColors.pimifoBlue : ShmsColors.textPrimary,
                  ),
                ),
              ),
              if (selected)
                const Icon(Icons.check_rounded, size: 18, color: ShmsColors.pimifoBlue),
            ],
          ),
        ),
      ),
    );
  }

  String _formatCompactTzs(num val) {
    if (val >= 1000000) return '${(val / 1000000).toStringAsFixed(1)}M';
    if (val >= 1000) return '${(val / 1000).toStringAsFixed(0)}K';
    return val.toStringAsFixed(0);
  }

  @override
  Widget build(BuildContext context) {
    final census = (_data?['census'] as Map?) ?? {};
    final roll = (_data?['roll_call'] as Map?) ?? {};
    final finance = (_data?['finance'] as Map?) ?? {};
    final pulse = (_data?['pulse'] as Map?) ?? {};
    final trend = (finance['monthly_trend'] as List?) ?? [];
    final unread = (_data?['unread_notifications'] as num?)?.toInt() ?? 0;
    final pendingApprovals = (_data?['pending_approvals'] as num?)?.toInt() ?? 0;
    final activeRes = (census['active_residents'] as num?)?.toInt() ?? 0;
    final totalBeds = (census['total_beds'] as num?)?.toInt() ?? 0;
    final occPct = (census['occupancy_pct'] as num?)?.toInt() ?? 0;
    final admittedWeek = (census['admitted_this_week'] as num?)?.toInt() ?? 0;

    return Scaffold(
      backgroundColor: ShmsColors.canvas,
      body: RefreshIndicator(
        color: ShmsColors.pimifoBlue,
        onRefresh: _load,
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            // Solid Flat Navy Executive Header
            SliverToBoxAdapter(
              child: Container(
                color: ShmsColors.navy,
                padding: EdgeInsets.fromLTRB(
                  16,
                  MediaQuery.of(context).padding.top + 12,
                  16,
                  20,
                ),
                child: Column(
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 38,
                          height: 38,
                          padding: const EdgeInsets.all(2),
                          decoration: const BoxDecoration(
                            color: Colors.white,
                            shape: BoxShape.circle,
                          ),
                          child: ClipOval(
                            child: Image.asset('assets/images/pimifo-logo.png', fit: BoxFit.contain),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${widget.user['role_label'] ?? 'Executive'}',
                                style: const TextStyle(
                                  color: Color(0xFF93C5FD),
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              Text(
                                '${widget.user['name'] ?? 'Staff'}',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 15.5,
                                  fontWeight: FontWeight.w800,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                        InkWell(
                          onTap: _openCentreSwitcher,
                          borderRadius: BorderRadius.circular(20),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.12),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  _selectedCentreLabel,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(width: 4),
                                const Icon(Icons.keyboard_arrow_down_rounded, color: Colors.white70, size: 16),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        IconButton(
                          onPressed: () {
                            Navigator.of(context).push(
                              MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
                            ).then((_) => _load());
                          },
                          icon: Badge(
                            isLabelVisible: unread > 0,
                            backgroundColor: ShmsColors.danger,
                            label: Text('$unread'),
                            child: const Icon(Icons.notifications_outlined, color: Colors.white, size: 22),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),

                    // Executive Census + Occupancy Ring Card
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(18),
                        border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
                      ),
                      child: Column(
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text(
                                      'ACTIVE RESIDENTS & BEDS',
                                      style: TextStyle(
                                        color: Color(0xFF93C5FD),
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w700,
                                        letterSpacing: 0.8,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.baseline,
                                      textBaseline: TextBaseline.alphabetic,
                                      children: [
                                        Text(
                                          '$activeRes',
                                          style: ShmsTheme.mono(size: 26, color: Colors.white),
                                        ),
                                        const SizedBox(width: 6),
                                        Text(
                                          '/ $totalBeds beds',
                                          style: ShmsTheme.mono(
                                            size: 12,
                                            color: const Color(0xFFCBD5E1),
                                            weight: FontWeight.w500,
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      '+$admittedWeek admitted this week  •  ${_centres.length} centres',
                                      style: const TextStyle(
                                        color: Color(0xFF86EFAC),
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              TweenAnimationBuilder<double>(
                                tween: Tween<double>(begin: 0, end: occPct / 100.0),
                                duration: const Duration(milliseconds: 700),
                                curve: Curves.easeOutCubic,
                                builder: (_, val, __) => SizedBox(
                                  width: 64,
                                  height: 64,
                                  child: CustomPaint(
                                    painter: _RingPainter(progress: val),
                                    child: Center(
                                      child: Text(
                                        '${(val * 100).round()}%',
                                        style: ShmsTheme.mono(size: 12.5, color: Colors.white),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 12),
                          Divider(height: 1, color: Colors.white.withValues(alpha: 0.12)),
                          const SizedBox(height: 10),
                          InkWell(
                            onTap: () => widget.onNavigateTab(2),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text(
                                  'Today Roll Call:',
                                  style: TextStyle(color: Color(0xFFCBD5E1), fontSize: 11.5, fontWeight: FontWeight.w600),
                                ),
                                Row(
                                  children: [
                                    Text(
                                      '${roll['present'] ?? 0} Present',
                                      style: ShmsTheme.mono(size: 11, color: const Color(0xFF86EFAC)),
                                    ),
                                    const SizedBox(width: 8),
                                    Text(
                                      '${roll['sick'] ?? 0} Sick',
                                      style: ShmsTheme.mono(size: 11, color: const Color(0xFFFDE68A)),
                                    ),
                                    const SizedBox(width: 8),
                                    Text(
                                      '${roll['missing'] ?? 0} Missing',
                                      style: ShmsTheme.mono(size: 11, color: const Color(0xFFFCA5A5)),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),

            if (_loading)
              const SliverFillRemaining(
                child: Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue)),
              )
            else if (_error != null)
              SliverFillRemaining(
                child: Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, style: const TextStyle(color: ShmsColors.danger, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _load, child: const Text('Retry')),
                      ],
                    ),
                  ),
                ),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.all(16),
                sliver: SliverList(
                  delegate: SliverChildListDelegate([
                    if (widget.updateInfo != null && widget.updateInfo!.hasUpdate) ...[
                      Card(
                        child: ListTile(
                          onTap: widget.onOpenUpdate,
                          leading: Container(
                            width: 40,
                            height: 40,
                            decoration: BoxDecoration(
                              color: ShmsColors.pimifoBlue.withValues(alpha: 0.12),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: const Icon(Icons.system_update_rounded, color: ShmsColors.pimifoBlue),
                          ),
                          title: Text(
                            'Update v${widget.updateInfo!.latestVersion} Available',
                            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                          ),
                          subtitle: const Text('Tap to download & install in 1 click', style: TextStyle(fontSize: 11.5)),
                          trailing: const Icon(Icons.chevron_right_rounded, color: ShmsColors.pimifoBlue),
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],

                    // Role-Specific Quick Action Cards (1-Tap Bi. Pill Friendly Shortcuts)
                    _buildRoleQuickActions(context),
                    const SizedBox(height: 16),

                    // Financial Snapshot Row
                    if (finance['visible'] == true) ...[
                      Row(
                        children: [
                          Expanded(
                            child: _kpiTile(
                              'Today Cash',
                              _formatCompactTzs((finance['today_cash'] as num?) ?? 0),
                              'TZS',
                              ShmsColors.success,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: _kpiTile(
                              'Month Rev',
                              _formatCompactTzs((finance['month_revenue'] as num?) ?? 0),
                              'TZS',
                              ShmsColors.textPrimary,
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: _kpiTile(
                              'Debtors',
                              _formatCompactTzs((finance['debtors_total'] as num?) ?? 0),
                              '${finance['debtors_count'] ?? 0} clients',
                              ShmsColors.danger,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),

                      // Interactive 6-Month Revenue Bar Chart
                      if (trend.isNotEmpty) _buildTrendCard(trend),
                      const SizedBox(height: 14),
                    ],

                    // Live Operational Pulse Grid
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text(
                          'LIVE OPERATIONS PULSE',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 0.7,
                            color: ShmsColors.textMuted,
                          ),
                        ),
                        TextButton(
                          onPressed: () => widget.onNavigateTab(4),
                          child: const Text('All Modules'),
                        ),
                      ],
                    ),
                    GridView.count(
                      crossAxisCount: 2,
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      mainAxisSpacing: 10,
                      crossAxisSpacing: 10,
                      childAspectRatio: 1.55,
                      children: [
                        _pulseCard(
                          'Clinical',
                          pulse['clinical_visible'] == true
                              ? '${pulse['abnormal_vitals_today'] ?? 0} Abnormal'
                              : 'Option A Locked',
                          pulse['clinical_visible'] == true
                              ? 'Vitals flagged today'
                              : 'Clinical roles only',
                          ShmsColors.pimifoBlue,
                        ),
                        _pulseCard(
                          'Stock & Kitchen',
                          '${pulse['low_stock_count'] ?? 0} Low Stock',
                          '${pulse['meals_logged_today'] ?? 0} meals logged today',
                          ShmsColors.warning,
                        ),
                        _pulseCard(
                          'Maintenance',
                          '${pulse['open_maintenance_tickets'] ?? 0} Open',
                          '${pulse['critical_maintenance_tickets'] ?? 0} critical urgent',
                          ((pulse['critical_maintenance_tickets'] as num?) ?? 0) > 0
                              ? ShmsColors.danger
                              : ShmsColors.success,
                        ),
                        _pulseCard(
                          'HR & Staff',
                          '${pulse['staff_present_today'] ?? 0}/${pulse['staff_total'] ?? 0} Present',
                          '${pulse['pending_leaves'] ?? 0} leave pending',
                          ShmsColors.success,
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),

                    // Pending Approvals Shortcut
                    Card(
                      child: ListTile(
                        onTap: () => widget.onNavigateTab(3),
                        title: Text(
                          'Pending Approvals ($pendingApprovals)',
                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                        ),
                        subtitle: const Text(
                          'Requisitions, leave & refund requests',
                          style: TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                        ),
                        trailing: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                          decoration: BoxDecoration(
                            color: ShmsColors.navy,
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Text(
                            'Review',
                            style: TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                          ),
                        ),
                      ),
                    ),
                  ]),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _kpiTile(String title, String value, String sub, Color valueColor) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: ShmsColors.textMuted)),
            const SizedBox(height: 6),
            Text(value, style: ShmsTheme.mono(size: 16, color: valueColor)),
            const SizedBox(height: 2),
            Text(sub, style: const TextStyle(fontSize: 10.5, color: ShmsColors.textMuted)),
          ],
        ),
      ),
    );
  }

  Widget _pulseCard(String domain, String headline, String sub, Color dotColor) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(13),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(domain, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: dotColor)),
                Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle),
                ),
              ],
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(headline, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 2),
                Text(sub, style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted), overflow: TextOverflow.ellipsis),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRoleQuickActions(BuildContext context) {
    final role = '${widget.user['role_key'] ?? ''}';
    final canClinical = widget.user['can_view_clinical'] == true;
    final isCook = role == 'cook';
    final isAccountant = role == 'accountant';
    final isExec = role == 'top_director' || role == 'manager' || role == 'assistant_manager';

    final actions = <(String, IconData, Color, VoidCallback)>[];
    if (isCook) {
      actions.addAll([
        ('Log Meals', Icons.restaurant_rounded, ShmsColors.pimifoBlue, () => widget.onNavigateTab(2)),
        ('Request Food', Icons.shopping_basket_outlined, ShmsColors.warning, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => InventoryScreen(user: widget.user)));
        }),
        ('My Requests', Icons.fact_check_outlined, ShmsColors.success, () => widget.onNavigateTab(3)),
        ('Clock In / Out', Icons.access_time_rounded, ShmsColors.navy, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => HrScreen(user: widget.user)));
        }),
      ]);
    } else if (canClinical) {
      actions.addAll([
        ('Incoming Arrivals', Icons.medical_services_outlined, ShmsColors.danger, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ClinicalScreen(user: widget.user)));
        }),
        ('Record Vitals', Icons.monitor_heart_outlined, ShmsColors.pimifoBlue, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ClinicalScreen(user: widget.user)));
        }),
        ('Recovery Lessons', Icons.menu_book_rounded, ShmsColors.success, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => RecoverySessionsScreen(user: widget.user)));
        }),
        ('Clock In / Out', Icons.access_time_rounded, ShmsColors.navy, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => HrScreen(user: widget.user)));
        }),
      ]);
    } else if (isAccountant) {
      actions.addAll([
        ('Cashier & Billing', Icons.payments_outlined, ShmsColors.success, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => CashierScreen(user: widget.user)));
        }),
        ('Reports Hub', Icons.bar_chart_rounded, ShmsColors.navy, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ReportsScreen(user: widget.user)));
        }),
        ('Approvals', Icons.verified_outlined, ShmsColors.warning, () => widget.onNavigateTab(3)),
        ('Clock In / Out', Icons.access_time_rounded, ShmsColors.pimifoBlue, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => HrScreen(user: widget.user)));
        }),
      ]);
    } else if (isExec) {
      actions.addAll([
        ('Approve Requests', Icons.verified_outlined, ShmsColors.warning, () => widget.onNavigateTab(3)),
        ('Money & Billing', Icons.payments_outlined, ShmsColors.success, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => CashierScreen(user: widget.user)));
        }),
        ('Recovery Lessons', Icons.menu_book_rounded, ShmsColors.pimifoBlue, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => RecoverySessionsScreen(user: widget.user)));
        }),
        ('Receive Client', Icons.how_to_reg_outlined, ShmsColors.navy, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ReceptionInquiriesScreen(user: widget.user)));
        }),
      ]);
    } else {
      actions.addAll([
        ('Daily Roll Call', Icons.checklist_rounded, ShmsColors.pimifoBlue, () => widget.onNavigateTab(2)),
        ('Receive Client', Icons.how_to_reg_outlined, ShmsColors.navy, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ReceptionInquiriesScreen(user: widget.user)));
        }),
        ('Recovery Lessons', Icons.menu_book_rounded, ShmsColors.success, () {
          Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => RecoverySessionsScreen(user: widget.user)));
        }),
        ('My Requests', Icons.fact_check_outlined, ShmsColors.warning, () => widget.onNavigateTab(3)),
      ]);
    }

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 2.35,
      children: actions.map((a) {
        return Card(
          margin: EdgeInsets.zero,
          child: InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () {
              HapticFeedback.lightImpact();
              a.$4();
            },
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              child: Row(
                children: [
                  Container(
                    width: 38,
                    height: 38,
                    decoration: BoxDecoration(
                      color: a.$3.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(a.$2, color: a.$3, size: 21),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      a.$1,
                      style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _buildTrendCard(List<dynamic> trend) {
    final safeIdx = _selectedMonthIdx.clamp(0, trend.length - 1);
    final selected = Map<String, dynamic>.from(trend[safeIdx] as Map);
    double maxVal = 1;
    for (final item in trend) {
      final v = ((item as Map)['revenue'] as num?)?.toDouble() ?? 0;
      if (v > maxVal) maxVal = v;
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('6-Month Revenue Trend', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800)),
                Text(
                  '${selected['month']} ${selected['year']}: TZS ${_formatCompactTzs((selected['revenue'] as num?) ?? 0)}',
                  style: ShmsTheme.mono(size: 11.5, color: ShmsColors.pimifoBlue),
                ),
              ],
            ),
            const SizedBox(height: 16),
            SizedBox(
              height: 96,
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: List.generate(trend.length, (i) {
                  final row = Map<String, dynamic>.from(trend[i] as Map);
                  final rev = (row['revenue'] as num?)?.toDouble() ?? 0;
                  final frac = maxVal > 0 ? (rev / maxVal).clamp(0.12, 1.0) : 0.12;
                  final isSel = i == safeIdx;
                  return Expanded(
                    child: GestureDetector(
                      onTap: () {
                        HapticFeedback.selectionClick();
                        setState(() => _selectedMonthIdx = i);
                      },
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 5),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            Expanded(
                              child: Align(
                                alignment: Alignment.bottomCenter,
                                child: AnimatedFractionallySizedBox(
                                  duration: const Duration(milliseconds: 350),
                                  curve: Curves.easeOutCubic,
                                  heightFactor: frac,
                                  child: Container(
                                    decoration: BoxDecoration(
                                      color: isSel ? ShmsColors.pimifoBlue : ShmsColors.border,
                                      borderRadius: const BorderRadius.vertical(top: Radius.circular(6)),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              '${row['month']}',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: isSel ? FontWeight.w800 : FontWeight.w500,
                                color: isSel ? ShmsColors.textPrimary : ShmsColors.textMuted,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  );
                }),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _RingPainter extends CustomPainter {
  _RingPainter({required this.progress});
  final double progress;

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = (size.width - 8) / 2;
    final bgPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.16)
      ..strokeWidth = 6
      ..style = PaintingStyle.stroke;
    final fgPaint = Paint()
      ..color = const Color(0xFF60A5FA)
      ..strokeWidth = 6
      ..strokeCap = StrokeCap.round
      ..style = PaintingStyle.stroke;

    canvas.drawCircle(center, radius, bgPaint);
    canvas.drawArc(
      Rect.fromCircle(center: center, radius: radius),
      -math.pi / 2,
      2 * math.pi * progress.clamp(0.0, 1.0),
      false,
      fgPaint,
    );
  }

  @override
  bool shouldRepaint(covariant _RingPainter oldDelegate) => oldDelegate.progress != progress;
}
