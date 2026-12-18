import 'package:mobile_desktop/core/utils/api_number.dart';

class StockConflict {
  final String productName;
  final int requested;
  final int available;

  const StockConflict({
    required this.productName,
    required this.requested,
    required this.available,
  });
}

List<StockConflict> findStockConflicts({
  required List<Map<String, dynamic>> saleItems,
  required List<Map<String, dynamic>> products,
  Map<int, int> reservedQuantities = const {},
}) {
  final requested = <int, int>{};
  final names = <int, String>{};
  final productIds = <int, int>{};

  for (final item in saleItems) {
    final key = int.tryParse(
      item['variant_id']?.toString() ?? item['id']?.toString() ?? '',
    );
    final productId = int.tryParse(item['id']?.toString() ?? '');
    final quantity = int.tryParse(item['quantity']?.toString() ?? '');
    if (key == null || quantity == null || quantity <= 0) continue;
    requested.update(
      key,
      (existing) => existing + quantity,
      ifAbsent: () => quantity,
    );
    names[key] = item['name']?.toString() ?? 'Produk';
    if (productId != null) productIds[key] = productId;
  }

  final rowsByVariant = <int, Map<String, dynamic>>{};
  final rowsByProduct = <int, Map<String, dynamic>>{};
  for (final product in products) {
    final variantId = int.tryParse(product['variant_id']?.toString() ?? '');
    final productId = int.tryParse(product['id']?.toString() ?? '');
    if (variantId != null) rowsByVariant[variantId] = product;
    if (productId != null) rowsByProduct[productId] = product;
  }

  final conflicts = <StockConflict>[];
  for (final entry in requested.entries) {
    final product =
        rowsByVariant[entry.key] ?? rowsByProduct[productIds[entry.key]];
    final stock = apiNumber(product?['stock']).floor();
    final available = (stock - (reservedQuantities[entry.key] ?? 0)).clamp(
      0,
      stock,
    );
    if (entry.value > available) {
      conflicts.add(
        StockConflict(
          productName: names[entry.key] ?? 'Produk',
          requested: entry.value,
          available: available,
        ),
      );
    }
  }
  return conflicts;
}
