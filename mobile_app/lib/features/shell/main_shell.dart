import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/theme.dart';
import '../approvals/approvals_screen.dart';
import '../home/home_screen.dart';
import '../modules/modules_screen.dart';
import '../updater/update_service.dart';
import '../updater/update_sheet.dart';

class MainShell extends StatefulWidget {
  const MainShell({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _index = 0;
  int _pendingApprovals = 0;
  AppUpdateInfo? _updateInfo;

  @override
  void initState() {
    super.initState();
    _checkUpdatesSilently();
  }

  Future<void> _checkUpdatesSilently() async {
    final info = await UpdateService.checkForUpdate();
    if (!mounted || info == null) return;
    setState(() => _updateInfo = info);
    if (info.hasUpdate) {
      UpdateBottomSheet.show(context, info);
    }
  }

  void _selectTab(int idx) {
    if (idx == _index) return;
    HapticFeedback.lightImpact();
    setState(() => _index = idx);
  }

  @override
  Widget build(BuildContext context) {
    final screens = [
      HomeScreen(
        user: widget.user,
        updateInfo: _updateInfo,
        onApprovalsCount: (c) {
          if (mounted && c != _pendingApprovals) {
            setState(() => _pendingApprovals = c);
          }
        },
        onNavigateTab: _selectTab,
        onOpenUpdate: () {
          if (_updateInfo != null) {
            UpdateBottomSheet.show(context, _updateInfo!);
          }
        },
      ),
      const _PhaseTwoWorkspacePlaceholder(
        title: 'Clients & Client 360',
        subtitle: 'Searchable client directory, Reception inquiries, Admissions & full Client 360 profile.',
        phaseLabel: 'Phase 2 Native Screen — Arriving via 1-Click Update',
        icon: Icons.people_outline_rounded,
      ),
      const _PhaseTwoWorkspacePlaceholder(
        title: 'Daily Tasks (Offline-First)',
        subtitle: 'Morning/Evening Roll Call, Nursing Vitals & Shift Handover with local SQLite offline queue.',
        phaseLabel: 'Phase 2 Native Screen — Arriving via 1-Click Update',
        icon: Icons.fact_check_outlined,
      ),
      ApprovalsScreen(
        user: widget.user,
        onCountChanged: (c) {
          if (mounted) setState(() => _pendingApprovals = c);
        },
      ),
      ModulesScreen(
        user: widget.user,
        updateInfo: _updateInfo,
        onCheckUpdate: () async {
          final info = await UpdateService.checkForUpdate();
          if (!mounted) return;
          setState(() => _updateInfo = info);
          if (!context.mounted) return;
          if (info != null && info.hasUpdate) {
            UpdateBottomSheet.show(context, info);
          } else {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('You are running the latest version of PIMIFO SHMS.')),
            );
          }
        },
      ),
    ];

    return Scaffold(
      body: AnimatedSwitcher(
        duration: const Duration(milliseconds: 220),
        switchInCurve: Curves.easeOutCubic,
        child: KeyedSubtree(
          key: ValueKey<int>(_index),
          child: screens[_index],
        ),
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          border: Border(top: BorderSide(color: ShmsColors.border)),
        ),
        child: NavigationBar(
          selectedIndex: _index,
          onDestinationSelected: _selectTab,
          backgroundColor: Colors.white,
          indicatorColor: ShmsColors.pimifoBlue.withValues(alpha: 0.14),
          surfaceTintColor: Colors.transparent,
          labelBehavior: NavigationDestinationLabelBehavior.alwaysShow,
          height: 68,
          destinations: [
            const NavigationDestination(
              icon: Icon(Icons.home_outlined),
              selectedIcon: Icon(Icons.home_rounded, color: ShmsColors.pimifoBlue),
              label: 'Home',
            ),
            const NavigationDestination(
              icon: Icon(Icons.people_outline_rounded),
              selectedIcon: Icon(Icons.people_rounded, color: ShmsColors.pimifoBlue),
              label: 'Clients',
            ),
            const NavigationDestination(
              icon: Icon(Icons.fact_check_outlined),
              selectedIcon: Icon(Icons.fact_check_rounded, color: ShmsColors.pimifoBlue),
              label: 'Tasks',
            ),
            NavigationDestination(
              icon: Badge(
                isLabelVisible: _pendingApprovals > 0,
                backgroundColor: ShmsColors.danger,
                label: Text('$_pendingApprovals'),
                child: const Icon(Icons.check_circle_outline_rounded),
              ),
              selectedIcon: Badge(
                isLabelVisible: _pendingApprovals > 0,
                backgroundColor: ShmsColors.danger,
                label: Text('$_pendingApprovals'),
                child: const Icon(Icons.check_circle_rounded, color: ShmsColors.pimifoBlue),
              ),
              label: 'Approvals',
            ),
            const NavigationDestination(
              icon: Icon(Icons.grid_view_outlined),
              selectedIcon: Icon(Icons.grid_view_rounded, color: ShmsColors.pimifoBlue),
              label: 'Modules',
            ),
          ],
        ),
      ),
    );
  }
}

class _PhaseTwoWorkspacePlaceholder extends StatelessWidget {
  const _PhaseTwoWorkspacePlaceholder({
    required this.title,
    required this.subtitle,
    required this.phaseLabel,
    required this.icon,
  });

  final String title;
  final String subtitle;
  final String phaseLabel;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 56,
                    height: 56,
                    decoration: BoxDecoration(
                      color: ShmsColors.pimifoBlue.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(16),
                    ),
                    child: Icon(icon, color: ShmsColors.pimifoBlue, size: 28),
                  ),
                  const SizedBox(height: 16),
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: ShmsColors.textPrimary,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    subtitle,
                    style: const TextStyle(
                      fontSize: 12.5,
                      color: ShmsColors.textMuted,
                      height: 1.45,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: ShmsColors.canvas,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: ShmsColors.border),
                    ),
                    child: Text(
                      phaseLabel,
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                        color: ShmsColors.pimifoBlue,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
