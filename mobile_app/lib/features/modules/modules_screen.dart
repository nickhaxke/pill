import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../auth/login_screen.dart';
import '../cashier/cashier_screen.dart';
import '../clients/reception_inquiries_screen.dart';
import '../clinical/clinical_screen.dart';
import '../hr/hr_screen.dart';
import '../inventory/inventory_screen.dart';
import '../maintenance/maintenance_screen.dart';
import '../reports/reports_screen.dart';
import '../settings/settings_screen.dart';
import '../updater/update_service.dart';
import 'notifications_screen.dart';
import 'org_chart_screen.dart';

class ModulesScreen extends StatelessWidget {
  const ModulesScreen({
    super.key,
    required this.user,
    required this.updateInfo,
    required this.onCheckUpdate,
  });

  final Map<String, dynamic> user;
  final AppUpdateInfo? updateInfo;
  final VoidCallback onCheckUpdate;

  Future<void> _signOut(BuildContext context) async {
    try {
      await ShmsApiClient.instance.dio.post('/auth/logout');
    } catch (_) {}
    await ShmsApiClient.instance.setToken(null);
    if (!context.mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute<void>(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final hasUpdate = updateInfo != null && updateInfo!.hasUpdate;

    return Scaffold(
      appBar: AppBar(
        title: const Text('All Modules'),
        actions: [
          IconButton(
            onPressed: () => _signOut(context),
            icon: const Icon(Icons.logout_rounded, color: ShmsColors.danger),
            tooltip: 'Sign Out',
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Staff Profile Strip
          Card(
            child: ListTile(
              leading: Container(
                width: 44,
                height: 44,
                padding: const EdgeInsets.all(3),
                decoration: BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                  border: Border.all(color: ShmsColors.border),
                ),
                child: ClipOval(
                  child: Image.asset('assets/images/pimifo-logo.png', fit: BoxFit.contain),
                ),
              ),
              title: Text(
                '${user['name'] ?? 'Staff Member'}',
                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              subtitle: Text(
                '${user['role_label'] ?? ''}  •  ${user['email'] ?? ''}',
                style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
              ),
            ),
          ),
          const SizedBox(height: 18),

          const _SectionHeader('LIVE NOW (PHASE 1)'),
          const SizedBox(height: 10),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.38,
            children: [
              _ModuleCard(
                title: 'Live Org Chart',
                subtitle: 'Reporting hierarchy & team',
                icon: Icons.account_tree_outlined,
                color: ShmsColors.pimifoBlue,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => const OrgChartScreen()),
                ),
              ),
              _ModuleCard(
                title: 'Notifications',
                subtitle: 'Approvals, alerts & handovers',
                icon: Icons.notifications_none_rounded,
                color: ShmsColors.navy,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
                ),
              ),
              _ModuleCard(
                title: hasUpdate ? 'Update v${updateInfo!.latestVersion}' : 'App Updates',
                subtitle: hasUpdate ? '1-Click APK ready now' : 'Check for latest release',
                icon: Icons.system_update_rounded,
                color: hasUpdate ? ShmsColors.success : ShmsColors.pimifoBlue,
                onTap: onCheckUpdate,
              ),
              _ModuleCard(
                title: 'Sign Out',
                subtitle: 'Switch staff account',
                icon: Icons.logout_rounded,
                color: ShmsColors.danger,
                onTap: () => _signOut(context),
              ),
            ],
          ),

          const SizedBox(height: 20),
          const _SectionHeader('CARE, FINANCE & OPERATIONS SUITE'),
          const SizedBox(height: 10),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 1.38,
            children: [
              _ModuleCard(
                title: 'Reception & Intake',
                subtitle: 'Inquiries & admissions',
                icon: Icons.how_to_reg_outlined,
                color: ShmsColors.pimifoBlue,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => ReceptionInquiriesScreen(user: user),
                  ),
                ),
              ),
              _ModuleCard(
                title: 'Clinical & MAR',
                subtitle: 'Doctor, Vitals & Therapy',
                icon: Icons.medical_services_outlined,
                color: ShmsColors.danger,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => ClinicalScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'Cashier & Billing',
                subtitle: 'Invoices, receipts & PDF',
                icon: Icons.payments_outlined,
                color: ShmsColors.success,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => CashierScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'Inventory & Kitchen',
                subtitle: '4-Store stock & meals',
                icon: Icons.inventory_2_outlined,
                color: ShmsColors.warning,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => InventoryScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'Maintenance',
                subtitle: 'Assets & photo tickets',
                icon: Icons.build_outlined,
                color: ShmsColors.warning,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => MaintenanceScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'HR & Payroll',
                subtitle: 'Attendance, leave & PDF',
                icon: Icons.badge_outlined,
                color: ShmsColors.pimifoBlue,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => HrScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'Reports Hub (20)',
                subtitle: 'Executive PDF & CSV',
                icon: Icons.bar_chart_rounded,
                color: ShmsColors.navy,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => ReportsScreen(user: user)),
                ),
              ),
              _ModuleCard(
                title: 'Settings & Centres',
                subtitle: 'Centres, beds & users',
                icon: Icons.tune_rounded,
                color: ShmsColors.navy,
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => SettingsScreen(user: user)),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  const _SectionHeader(this.text);
  final String text;

  @override
  Widget build(BuildContext context) {
    return Text(
      text,
      style: const TextStyle(
        fontSize: 11,
        fontWeight: FontWeight.w800,
        letterSpacing: 0.7,
        color: ShmsColors.textMuted,
      ),
    );
  }
}

class _ModuleCard extends StatelessWidget {
  const _ModuleCard({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.color,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final Color color;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, color: color, size: 21),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: const TextStyle(fontSize: 11, color: ShmsColors.textMuted),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
