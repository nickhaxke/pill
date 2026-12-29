import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class CashierScreen extends StatefulWidget {
  const CashierScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<CashierScreen> createState() => _CashierScreenState();
}

class _CashierScreenState extends State<CashierScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  bool _canCollect = false;
  Map<String, dynamic> _kpis = {};
  List<Map<String, dynamic>> _pendingIntakes = [];
  List<Map<String, dynamic>> _invoices = [];
  List<Map<String, dynamic>> _payments = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  String _tzs(dynamic v) {
    final n = (v is num) ? v.toDouble() : double.tryParse('$v') ?? 0;
    final parts = n.round().toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => ',');
    return 'TZS $parts';
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final resp = await ShmsApiClient.instance.dio.get('/cashier/overview');
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _canCollect = data['can_collect'] == true;
          _kpis = Map<String, dynamic>.from((data['kpis'] as Map?) ?? {});
          _pendingIntakes = (data['pending_finance_intakes'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _invoices = (data['invoices'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _payments = (data['recent_payments'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openReceiptUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null && await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _openCollectPaymentModal(Map<String, dynamic> invoice) async {
    final amountCtrl = TextEditingController(text: '${(invoice['balance'] as num?)?.round() ?? ''}');
    final payerCtrl = TextEditingController(text: '${invoice['client_name'] ?? ''}');
    final refCtrl = TextEditingController();
    String method = 'mpesa';
    bool saving = false;

    final receiptNo = await showModalBottomSheet<String>(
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
                Text('Collect Payment — ${invoice['invoice_no']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text(
                  '${invoice['client_name']}  •  Balance: ${_tzs(invoice['balance'])}',
                  style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                ),
                const SizedBox(height: 14),
                TextField(
                  controller: amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Amount (TZS) *'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: method,
                  decoration: const InputDecoration(labelText: 'Payment Method *'),
                  items: const [
                    DropdownMenuItem(value: 'mpesa', child: Text('M-Pesa')),
                    DropdownMenuItem(value: 'mixx', child: Text('Mixx by Yas (Tigo Pesa)')),
                    DropdownMenuItem(value: 'airtel', child: Text('Airtel Money')),
                    DropdownMenuItem(value: 'bank', child: Text('Bank Transfer / Deposit')),
                    DropdownMenuItem(value: 'cash', child: Text('Cash')),
                  ],
                  onChanged: (v) => setM(() => method = v ?? 'mpesa'),
                ),
                const SizedBox(height: 10),
                TextField(controller: payerCtrl, decoration: const InputDecoration(labelText: 'Payer Full Name *')),
                const SizedBox(height: 10),
                TextField(controller: refCtrl, decoration: const InputDecoration(labelText: 'Transaction / Reference No')),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                  onPressed: saving
                      ? null
                      : () async {
                          final amt = double.tryParse(amountCtrl.text.trim()) ?? 0;
                          if (amt < 100 || payerCtrl.text.trim().isEmpty) return;
                          setM(() => saving = true);
                          try {
                            final resp = await ShmsApiClient.instance.dio.post('/cashier/payments', data: {
                              'invoice_id': invoice['id'],
                              'amount': amt,
                              'payment_method': method,
                              'payer_name': payerCtrl.text.trim(),
                              if (refCtrl.text.trim().isNotEmpty) 'reference_no': refCtrl.text.trim(),
                            });
                            final rec = (resp.data is Map ? resp.data['receipt_no'] : null)?.toString() ?? 'Issued';
                            if (ctx.mounted) Navigator.of(ctx).pop(rec);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: saving
                      ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Confirm & Issue Receipt'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (receiptNo != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(backgroundColor: ShmsColors.success, content: Text('Payment recorded! Receipt $receiptNo issued.')),
      );
      _load();
    }
  }

  Future<void> _openSetupBillingModal(Map<String, dynamic> intake) async {
    String payerMode = 'family';
    String method = 'mpesa';
    final feeCtrl = TextEditingController(text: '${(intake['default_monthly_fee'] as num?)?.round() ?? 600000}');
    final initPayCtrl = TextEditingController(text: '${((intake['default_monthly_fee'] as num?)?.round() ?? 600000) + 100000}');
    final notesCtrl = TextEditingController();
    bool saving = false;

    final done = await showModalBottomSheet<String>(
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
                Text('Billing Clearance — ${intake['intake_ref']}', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800)),
                const SizedBox(height: 4),
                Text('${intake['client_name']} • ${intake['centre_name']}', style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted)),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  initialValue: payerMode,
                  decoration: const InputDecoration(labelText: 'Payer Mode *'),
                  items: const [
                    DropdownMenuItem(value: 'family', child: Text('Family / Self')),
                    DropdownMenuItem(value: 'partial_sponsor', child: Text('Partial Sponsor')),
                    DropdownMenuItem(value: 'full_sponsor', child: Text('Full Sponsor')),
                  ],
                  onChanged: (v) => setM(() => payerMode = v ?? 'family'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: feeCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Monthly Agreed Fee (TZS) *'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: initPayCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(
                    labelText: 'Initial Payment Collected Now (TZS)',
                    hintText: 'Include Kit + Month 1 to clear for Bed',
                  ),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: method,
                  decoration: const InputDecoration(labelText: 'Payment Method'),
                  items: const [
                    DropdownMenuItem(value: 'mpesa', child: Text('M-Pesa')),
                    DropdownMenuItem(value: 'mixx', child: Text('Mixx by Yas')),
                    DropdownMenuItem(value: 'airtel', child: Text('Airtel Money')),
                    DropdownMenuItem(value: 'bank', child: Text('Bank Deposit')),
                    DropdownMenuItem(value: 'cash', child: Text('Cash')),
                  ],
                  onChanged: (v) => setM(() => method = v ?? 'mpesa'),
                ),
                const SizedBox(height: 10),
                TextField(controller: notesCtrl, decoration: const InputDecoration(labelText: 'Agreement Notes')),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(backgroundColor: ShmsColors.success),
                  onPressed: saving
                      ? null
                      : () async {
                          setM(() => saving = true);
                          try {
                            final initAmt = double.tryParse(initPayCtrl.text.trim()) ?? 0;
                            final resp = await ShmsApiClient.instance.dio.post(
                              '/cashier/intakes/${intake['id']}/setup-billing',
                              data: {
                                'payer_mode': payerMode,
                                'monthly_agreed_fee': double.tryParse(feeCtrl.text.trim()) ?? 600000,
                                if (initAmt > 0) 'initial_payment_amount': initAmt,
                                'payment_method': method,
                                'payer_name': '${intake['client_name']}',
                                if (notesCtrl.text.trim().isNotEmpty) 'agreement_notes': notesCtrl.text.trim(),
                              },
                            );
                            final msg = (resp.data is Map ? resp.data['message'] : null)?.toString() ?? 'Billing agreement created.';
                            if (ctx.mounted) Navigator.of(ctx).pop(msg);
                          } catch (_) {
                            setM(() => saving = false);
                          }
                        },
                  child: const Text('Create Billing & Clear'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (done != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(backgroundColor: ShmsColors.success, content: Text(done)));
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Cashier & Billing'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Invoices (${_invoices.length})'),
            Tab(text: 'Receipts (${_payments.length})'),
          ],
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
          : Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
                  child: Row(
                    children: [
                      _MoneyTile('Today', _tzs(_kpis['today_collected']), ShmsColors.success),
                      const SizedBox(width: 8),
                      _MoneyTile('This Month', _tzs(_kpis['month_collected']), ShmsColors.pimifoBlue),
                      const SizedBox(width: 8),
                      _MoneyTile('Receivables', _tzs(_kpis['total_receivables']), ShmsColors.danger),
                    ],
                  ),
                ),
                Expanded(
                  child: TabBarView(
                    controller: _tabCtrl,
                    children: [
                      // Invoices & Pending Intake Clearances
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: ListView(
                          padding: const EdgeInsets.all(16),
                          children: [
                            if (_pendingIntakes.isNotEmpty) ...[
                              const Text(
                                'APPROVED INTAKES AWAITING BILLING CLEARANCE',
                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: ShmsColors.warning),
                              ),
                              const SizedBox(height: 8),
                              ..._pendingIntakes.map((pi) => Card(
                                    margin: const EdgeInsets.only(bottom: 10),
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Row(
                                        children: [
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text('${pi['client_name']}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
                                                Text(
                                                  '${pi['intake_ref']} • ${pi['centre_code']}',
                                                  style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted),
                                                ),
                                              ],
                                            ),
                                          ),
                                          if (_canCollect)
                                            ElevatedButton(
                                              onPressed: () => _openSetupBillingModal(pi),
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: ShmsColors.warning,
                                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                                minimumSize: Size.zero,
                                              ),
                                              child: const Text('Setup Billing', style: TextStyle(fontSize: 12)),
                                            ),
                                        ],
                                      ),
                                    ),
                                  )),
                              const SizedBox(height: 10),
                            ],
                            if (_invoices.isEmpty)
                              const Padding(
                                padding: EdgeInsets.only(top: 80),
                                child: Center(child: Text('No invoices found.', style: TextStyle(color: ShmsColors.textMuted))),
                              )
                            else
                              ..._invoices.map((inv) {
                                final bal = (inv['balance'] as num?)?.toDouble() ?? 0;
                                final cleared = bal <= 0;
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  child: Padding(
                                    padding: const EdgeInsets.all(14),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text('${inv['invoice_no']}  •  ${inv['centre_code']}',
                                                style: ShmsTheme.mono(size: 11, color: ShmsColors.textMuted, weight: FontWeight.w700)),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: cleared ? ShmsColors.successBg : ShmsColors.warningBg,
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                '${inv['status']}'.toUpperCase(),
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.w800,
                                                  color: cleared ? ShmsColors.success : ShmsColors.warning,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text('${inv['client_name']}', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                        const SizedBox(height: 4),
                                        Text(
                                          'Total: ${_tzs(inv['net_total'])}  •  Paid: ${_tzs(inv['amount_paid'])}',
                                          style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                                        ),
                                        const SizedBox(height: 6),
                                        Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text(
                                              'Balance: ${_tzs(bal)}',
                                              style: ShmsTheme.mono(
                                                size: 13,
                                                color: cleared ? ShmsColors.success : ShmsColors.danger,
                                                weight: FontWeight.w800,
                                              ),
                                            ),
                                            if (!cleared && _canCollect)
                                              ElevatedButton(
                                                onPressed: () => _openCollectPaymentModal(inv),
                                                style: ElevatedButton.styleFrom(
                                                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                                                  minimumSize: Size.zero,
                                                ),
                                                child: const Text('Collect', style: TextStyle(fontSize: 12)),
                                              ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              }),
                          ],
                        ),
                      ),

                      // Receipts
                      RefreshIndicator(
                        color: ShmsColors.pimifoBlue,
                        onRefresh: _load,
                        child: _payments.isEmpty
                            ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No payments recorded yet.', style: TextStyle(color: ShmsColors.textMuted)))])
                            : ListView.separated(
                                padding: const EdgeInsets.all(16),
                                itemCount: _payments.length,
                                separatorBuilder: (_, __) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final p = _payments[idx];
                                  return Card(
                                    child: ListTile(
                                      title: Text('${p['client_name']} — ${_tzs(p['amount'])}',
                                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800)),
                                      subtitle: Text(
                                        '${p['receipt_no']}  •  ${p['payment_method']}  •  ${p['paid_at']}',
                                        style: const TextStyle(fontSize: 11.5, color: ShmsColors.textMuted),
                                      ),
                                      trailing: IconButton(
                                        tooltip: 'View Receipt PDF',
                                        icon: const Icon(Icons.picture_as_pdf_outlined, color: ShmsColors.pimifoBlue),
                                        onPressed: () => _openReceiptUrl('${p['receipt_url'] ?? ''}'),
                                      ),
                                    ),
                                  );
                                },
                              ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
    );
  }
}

class _MoneyTile extends StatelessWidget {
  const _MoneyTile(this.label, this.value, this.color);

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ShmsColors.border),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: ShmsTheme.mono(size: 11.5, color: color, weight: FontWeight.w800),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 2),
            Text(label, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: ShmsColors.textMuted)),
          ],
        ),
      ),
    );
  }
}
