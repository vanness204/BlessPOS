import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/offline/pending_sale_synchronizer.dart';
import 'package:mobile_desktop/core/offline/pending_sale_store.dart';
import 'package:mobile_desktop/core/offline/pos_cart_store.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  test('pending sales are idempotent and reserve sold product quantities', () async {
    final store = PendingSaleStore();
    final sale = {
      'local_id': 'sale-1',
      'items': [
        {'product_id': 7, 'quantity': 2},
      ],
    };

    await store.enqueue(sale, tenantId: 'tenant-1');
    await store.enqueue(sale, tenantId: 'tenant-1');

    expect(await store.count(tenantId: 'tenant-1'), 1);
    expect(await store.count(tenantId: 'tenant-2'), 0);
    expect(
      await store.pendingQuantitiesByProduct(tenantId: 'tenant-1'),
      {7: 2},
    );

    await store.remove('sale-1', tenantId: 'tenant-1');
    expect(await store.count(tenantId: 'tenant-1'), 0);
    expect(
      await store.pendingQuantitiesByProduct(tenantId: 'tenant-1'),
      isEmpty,
    );
  });

  test('POS cart is stored per outlet and can be cleared', () async {
    final store = PosCartStore();

    await store.save('12', {4: 3});

    expect(await store.load('12'), {4: 3});
    expect(await store.load('13'), isEmpty);

    await store.clear('12');
    expect(await store.load('12'), isEmpty);
  });

  test('failed sync retains non-cash sales for retry in original order', () async {
    final store = PendingSaleStore();
    await store.enqueue(
      {
        'local_id': 'sale-1',
        'outlet_id': 3,
        'payment_method': 'Transfer / QRIS Manual',
        'items': [
          {'product_id': 7, 'variant_id': 70, 'quantity': 2},
        ],
      },
      tenantId: 'tenant-1',
    );
    await store.enqueue(
      {'local_id': 'sale-2', 'payment_method': 'Tunai', 'items': []},
      tenantId: 'tenant-1',
    );

    var shouldFail = true;
    final attempted = <String>[];
    final synchronizer = PendingSaleSynchronizer(
      store: store,
      submit: (payload) async {
        attempted.add(payload['local_id'].toString());
        if (shouldFail) throw StateError('offline');
      },
    );

    final firstAttempt = await synchronizer.synchronize(tenantId: 'tenant-1');
    expect(firstAttempt.syncedCount, 0);
    expect(firstAttempt.pendingCount, 2);
    expect(firstAttempt.error, contains('offline'));
    expect(attempted, ['sale-1']);
    expect(
      await store.pendingQuantitiesByProductForOutlet(
        tenantId: 'tenant-1',
        outletId: 3,
      ),
      {70: 2},
    );

    shouldFail = false;
    final retry = await synchronizer.synchronize(tenantId: 'tenant-1');
    expect(retry.syncedCount, 2);
    expect(retry.pendingCount, 0);
    expect(attempted, ['sale-1', 'sale-1', 'sale-2']);
  });
}
