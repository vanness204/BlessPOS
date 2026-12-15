import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/offline/stock_conflict.dart';

void main() {
  test('reserved pending quantities reduce authoritative available stock', () {
    final conflicts = findStockConflicts(
      saleItems: [
        {'id': 7, 'variant_id': 70, 'name': 'Kopi', 'quantity': 3},
      ],
      products: [
        {'id': 7, 'variant_id': 70, 'stock': 4},
      ],
      reservedQuantities: {70: 2},
    );

    expect(conflicts, hasLength(1));
    expect(conflicts.single.productName, 'Kopi');
    expect(conflicts.single.available, 2);
    expect(conflicts.single.requested, 3);
  });

  test('sale within unreserved stock has no conflict', () {
    final conflicts = findStockConflicts(
      saleItems: [
        {'id': 7, 'variant_id': 70, 'quantity': 2},
      ],
      products: [
        {'id': 7, 'variant_id': 70, 'stock': 5},
      ],
      reservedQuantities: {70: 2},
    );

    expect(conflicts, isEmpty);
  });
}
