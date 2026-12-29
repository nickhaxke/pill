import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/theme.dart';

class InventoryScreen extends StatefulWidget {
  const InventoryScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<InventoryScreen> createState() => _InventoryScreenState();
}

class _InventoryScreenState extends State<InventoryScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  bool _loading = true;
  bool _isCook = false;
  String _store = 'all';
  Map<String, dynamic> _kpis = {};
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _requisitions = [];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _isCook = '${widget.user['role_key'] ?? ''}' == 'cook';
    if (_isCook) _store = 'kitchen';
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
      final resp = await ShmsApiClient.instance.dio.get(
        '/inventory/overview',
        queryParameters: {if (_store != 'all') 'store': _store},
      );
      final data = resp.data;
      if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
        setState(() {
          _isCook = data['is_cook'] == true || _isCook;
          _kpis = Map<String, dynamic>.from((data['kpis'] as Map?) ?? {});
          _items = (data['items'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _requisitions = (data['requisitions'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)).toList();
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openMovementModal(Map<String, dynamic> item, String type) async {
    final qtyCtrl = TextEditingController();
    final noteCtrl = TextEditingController();
    bool saving = false;
    String? err;

    final updated = await showModalBottomSheet<bool>(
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
                Text(
                  '${type == 'stock_in' ? 'Stock In' : 'Stock Out'} — ${item['item_name']}',
                  style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  'Current Stock: ${item['current_stock']} ${item['unit']}',
                  style: const TextStyle(fontSize: 12, color: ShmsColors.textMuted),
                ),
                if (err != null) ...[
                  const SizedBox(height: 8),
                  Text(err!, style: const TextStyle(color: ShmsColors.danger, fontSize: 12, fontWeight: FontWeight.w600)),
                ],
                const SizedBox(height: 12),
                TextField(
                  controller: qtyCtrl,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  autofocus: true,
                  decoration: InputDecoration(labelText: 'Quantity (${item['unit']}) *'),
                ),
                const SizedBox(height: 10),
                TextField(controller: noteCtrl, decoration: const InputDecoration(labelText: 'Note / Reference')),
                const SizedBox(height: 16),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: type == 'stock_in' ? ShmsColors.success : ShmsColors.warning,
                  ),
                  onPressed: saving
                      ? null
                      : () async {
                          final q = double.tryParse(qtyCtrl.text.trim()) ?? 0;
                          if (q <= 0) return;
                          setM(() {
                            saving = true;
                            err = null;
                          });
                          try {
                            await ShmsApiClient.instance.dio.post('/inventory/movements', data: {
                              'inventory_item_id': item['id'],
                              'movement_type': type,
                              'quantity': q,
                              if (noteCtrl.text.trim().isNotEmpty) 'note': noteCtrl.text.trim(),
                            });
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } on DioException catch (e) {
                            setM(() {
                              saving = false;
                              err = (e.response?.data is Map ? e.response?.data['message'] : null)?.toString() ??
                                  'Could not update stock.';
                            });
                          }
                        },
                  child: Text(type == 'stock_in' ? 'Confirm Stock In' : 'Confirm Stock Out'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (updated == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Inventory stock updated.')),
      );
      _load();
    }
  }

  Future<void> _openFoodRequisitionModal() async {
    final titleCtrl = TextEditingController();
    final justCtrl = TextEditingController();
    final amountCtrl = TextEditingController();
    String category = _isCook ? 'kitchen' : (_store == 'all' ? 'kitchen' : _store);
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
                Text(
                  _isCook ? 'New Kitchen Food Requisition' : 'New Stock / Food Requisition',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                if (!_isCook) ...[
                  DropdownButtonFormField<String>(
                    initialValue: category,
                    decoration: const InputDecoration(labelText: 'Store Category *'),
                    items: const [
                      DropdownMenuItem(value: 'kitchen', child: Text('Kitchen & Food')),
                      DropdownMenuItem(value: 'medical', child: Text('Medical & Pharmacy')),
                      DropdownMenuItem(value: 'housekeeping', child: Text('Housekeeping')),
                      DropdownMenuItem(value: 'maintenance', child: Text('Maintenance')),
                    ],
                    onChanged: (v) => setM(() => category = v ?? 'kitchen'),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(
                  controller: titleCtrl,
                  decoration: const InputDecoration(labelText: 'Items Needed *', hintText: 'e.g. Rice 50kg, Beans 25kg, Cooking Oil'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: amountCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Estimated Cost (TZS) *'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: justCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Reason / Meal Plan Justification *'),
                ),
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
                  child: const Text('Submit Food Request for Approval'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(backgroundColor: ShmsColors.success, content: Text('Food / Stock request sent to Approvals Queue.')),
      );
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_isCook ? 'Kitchen & Food Requests' : '4-Store Inventory'),
        bottom: TabBar(
          controller: _tabCtrl,
          indicatorColor: ShmsColors.pimifoBlue,
          labelColor: ShmsColors.pimifoBlue,
          unselectedLabelColor: ShmsColors.textMuted,
          labelStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          tabs: [
            Tab(text: 'Stock (${_items.length})'),
            Tab(text: 'Food Requests (${_requisitions.length})'),
          ],
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openFoodRequisitionModal,
        backgroundColor: ShmsColors.pimifoBlue,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.restaurant_outlined),
        label: Text(_isCook ? 'Request Food' : 'New Request', style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: TabBarView(
        controller: _tabCtrl,
        children: [
          Column(
            children: [
              Container(
                color: Colors.white,
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                child: Column(
                  children: [
                    Row(
                      children: [
                        _InvStat('Items', '${_kpis['total_items'] ?? 0}', ShmsColors.navy),
                        const SizedBox(width: 8),
                        _InvStat('Low Stock', '${_kpis['low_stock_count'] ?? 0}', ShmsColors.danger),
                      ],
                    ),
                    if (!_isCook) ...[
                      const SizedBox(height: 10),
                      SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(
                          children: [
                            for (final s in const [
                              ('all', 'All Stores'),
                              ('kitchen', 'Kitchen'),
                              ('medical', 'Medical'),
                              ('housekeeping', 'Housekeeping'),
                              ('maintenance', 'Maintenance'),
                            ])
                              Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(s.$2),
                                  selected: _store == s.$1,
                                  selectedColor: ShmsColors.navy,
                                  labelStyle: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: _store == s.$1 ? Colors.white : ShmsColors.textPrimary,
                                  ),
                                  onSelected: (_) {
                                    setState(() => _store = s.$1);
                                    _load();
                                  },
                                ),
                              ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              Expanded(
                child: RefreshIndicator(
                  color: ShmsColors.pimifoBlue,
                  onRefresh: _load,
                  child: _loading
                      ? const Center(child: CircularProgressIndicator(color: ShmsColors.pimifoBlue))
                      : _items.isEmpty
                          ? ListView(children: const [SizedBox(height: 100), Center(child: Text('No inventory items found.', style: TextStyle(color: ShmsColors.textMuted)))])
                          : ListView.separated(
                              padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
                              itemCount: _items.length,
                              separatorBuilder: (_, __) => const SizedBox(height: 10),
                              itemBuilder: (_, idx) {
                                final item = _items[idx];
                                final low = item['is_low_stock'] == true;
                                return Card(
                                  child: Padding(
                                    padding: const EdgeInsets.all(14),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text('${item['sku']}  •  ${item['store_category']}'.toUpperCase(),
                                                style: ShmsTheme.mono(size: 10.5, color: ShmsColors.textMuted, weight: FontWeight.w700)),
                                            if (low)
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                                decoration: BoxDecoration(color: ShmsColors.dangerBg, borderRadius: BorderRadius.circular(6)),
                                                child: const Text('LOW STOCK', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: ShmsColors.danger)),
                                              ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text('${item['item_name']}', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                                        const SizedBox(height: 4),
                                        Text(
                                          'Stock: ${item['current_stock']} ${item['unit']}  (Reorder at ${item['reorder_level']})',
                                          style: TextStyle(
                                            fontSize: 12.5,
                                            fontWeight: FontWeight.w700,
                                            color: low ? ShmsColors.danger : ShmsColors.success,
                                          ),
                                        ),
                                        const SizedBox(height: 10),
                                        Row(
                                          children: [
                                            Expanded(
                                              child: OutlinedButton.icon(
                                                onPressed: () => _openMovementModal(item, 'stock_in'),
                                                icon: const Icon(Icons.add_rounded, size: 16, color: ShmsColors.success),
                                                label: const Text('Stock In', style: TextStyle(color: ShmsColors.success, fontWeight: FontWeight.w700)),
                                              ),
                                            ),
                                            const SizedBox(width: 8),
                                            Expanded(
                                              child: OutlinedButton.icon(
                                                onPressed: () => _openMovementModal(item, 'stock_out'),
                                                icon: const Icon(Icons.remove_rounded, size: 16, color: ShmsColors.warning),
                                                label: const Text('Stock Out', style: TextStyle(color: ShmsColors.warning, fontWeight: FontWeight.w700)),
                                              ),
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
              ),
            ],
          ),

          // TAB 2: Food & Store Requisitions
          RefreshIndicator(
            color: ShmsColors.pimifoBlue,
            onRefresh: _load,
            child: _requisitions.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 100),
                      Center(child: Text('No food/stock requests yet. Tap "Request Food" below.', style: TextStyle(color: ShmsColors.textMuted))),
                    ],
                  )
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
                            '${r['req_no']}  •  ${r['category']}  •  TZS ${(r['estimated_total'] as num?)?.round() ?? 0}\nBy ${r['requester']} • ${r['created_at']}',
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

class _InvStat extends StatelessWidget {
  const _InvStat(this.label, this.value, this.color);

  final String label;
  final String value;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 10),
        decoration: BoxDecoration(
          color: ShmsColors.canvas,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ShmsColors.border),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: ShmsColors.textMuted)),
            Text(value, style: ShmsTheme.mono(size: 16, color: color, weight: FontWeight.w800)),
          ],
        ),
      ),
    );
  }
}
