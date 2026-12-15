import 'package:mobile_desktop/core/offline/pending_sale_store.dart';

class PendingSalesSyncResult {
  final int syncedCount;
  final int pendingCount;
  final String? error;

  const PendingSalesSyncResult({
    required this.syncedCount,
    required this.pendingCount,
    this.error,
  });
}

class PendingSaleSynchronizer {
  final PendingSaleStore store;
  final Future<void> Function(Map<String, dynamic> payload) submit;

  const PendingSaleSynchronizer({required this.store, required this.submit});

  Future<PendingSalesSyncResult> synchronize({required String tenantId}) async {
    var syncedCount = 0;
    String? error;
    final sales = await store.all(tenantId: tenantId);

    for (final sale in sales) {
      final localId = sale['local_id']?.toString();
      final payload = sale['payload'];
      if (localId == null || payload is! Map<String, dynamic>) {
        error = 'Data transaksi offline tidak valid.';
        break;
      }

      try {
        await submit(payload);
        await store.remove(localId, tenantId: tenantId);
        syncedCount++;
      } catch (exception) {
        error = exception.toString();
        break;
      }
    }

    return PendingSalesSyncResult(
      syncedCount: syncedCount,
      pendingCount: await store.count(tenantId: tenantId),
      error: error,
    );
  }
}
