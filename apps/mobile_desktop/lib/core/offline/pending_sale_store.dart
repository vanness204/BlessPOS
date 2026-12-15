import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class PendingSaleStore {
  static const _storageKey = 'blesspos_pending_sales';

  Future<List<Map<String, dynamic>>> all({String? tenantId}) async {
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString(_storageKey);
    if (raw == null) return [];

    final decoded = jsonDecode(raw);
    if (decoded is! List<dynamic>) {
      throw const FormatException('Antrean transaksi offline tidak valid.');
    }

    final sales = decoded.map((entry) {
      if (entry is! Map<String, dynamic>) {
        throw const FormatException('Data transaksi offline tidak valid.');
      }
      return entry;
    }).toList();
    if (tenantId == null) return sales;
    return sales.where((sale) => sale['tenant_id'] == tenantId).toList();
  }

  Future<void> enqueue(
    Map<String, dynamic> payload, {
    required String tenantId,
  }) async {
    final localId = payload['local_id']?.toString();
    if (localId == null || localId.isEmpty) {
      throw ArgumentError.value(payload, 'payload', 'local_id wajib diisi.');
    }

    final sales = await all();
    if (sales.any(
      (sale) =>
          sale['local_id'] == localId && sale['tenant_id'] == tenantId,
    )) {
      return;
    }
    sales.add({
      'tenant_id': tenantId,
      'local_id': localId,
      'queued_at': DateTime.now().toUtc().toIso8601String(),
      'payload': payload,
    });
    await _save(sales);
  }

  Future<void> remove(String localId, {required String tenantId}) async {
    final sales = await all();
    sales.removeWhere(
      (sale) =>
          sale['local_id'] == localId && sale['tenant_id'] == tenantId,
    );
    await _save(sales);
  }

  Future<int> count({String? tenantId}) async =>
      (await all(tenantId: tenantId)).length;

  Future<Map<int, int>> pendingQuantitiesByProduct({
    required String tenantId,
  }) async {
    final quantities = <int, int>{};
    for (final sale in await all(tenantId: tenantId)) {
      final payload = sale['payload'];
      if (payload is! Map<String, dynamic>) {
        throw const FormatException('Data transaksi offline tidak valid.');
      }
      final items = payload['items'];
      if (items is! List<dynamic>) continue;
      for (final item in items) {
        if (item is! Map<String, dynamic>) continue;
        final productId = int.tryParse(
          item['variant_id']?.toString() ??
              item['product_id']?.toString() ??
              '',
        );
        final quantity = int.tryParse(item['quantity']?.toString() ?? '');
        if (productId == null || quantity == null || quantity <= 0) continue;
        quantities.update(
          productId,
          (existing) => existing + quantity,
          ifAbsent: () => quantity,
        );
      }
    }
    return quantities;
  }

  Future<Map<int, int>> pendingQuantitiesByProductForOutlet({
    required String tenantId,
    required int outletId,
  }) async {
    final quantities = <int, int>{};
    for (final sale in await all(tenantId: tenantId)) {
      final payload = sale['payload'];
      if (payload is! Map<String, dynamic> ||
          int.tryParse(payload['outlet_id']?.toString() ?? '') != outletId) {
        continue;
      }
      final items = payload['items'];
      if (items is! List<dynamic>) continue;
      for (final item in items) {
        if (item is! Map<String, dynamic>) continue;
        final productId = int.tryParse(
          item['variant_id']?.toString() ??
              item['product_id']?.toString() ??
              '',
        );
        final quantity = int.tryParse(item['quantity']?.toString() ?? '');
        if (productId == null || quantity == null || quantity <= 0) continue;
        quantities.update(
          productId,
          (existing) => existing + quantity,
          ifAbsent: () => quantity,
        );
      }
    }
    return quantities;
  }

  Future<void> _save(List<Map<String, dynamic>> sales) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_storageKey, jsonEncode(sales));
  }
}
