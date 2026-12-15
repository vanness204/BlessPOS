import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/api/connectivity_monitor.dart';
import 'package:mobile_desktop/core/offline/pending_sale_synchronizer.dart';

void main() {
  test('online probe retries queued sales and publishes sync state', () async {
    var online = false;
    var syncCalls = 0;
    var queued = 2;
    final monitor = ConnectivityMonitor(
      probe: () async => online,
      synchronize: () async {
        syncCalls++;
        queued = 0;
        return const PendingSalesSyncResult(syncedCount: 2, pendingCount: 0);
      },
      pendingCount: () async => queued,
    );
    addTearDown(monitor.dispose);

    await monitor.checkNow();
    expect(monitor.status, ApiConnectivity.offline);
    expect(monitor.queuedSales, 2);
    expect(syncCalls, 0);

    online = true;
    await monitor.checkNow();
    expect(monitor.status, ApiConnectivity.online);
    expect(monitor.queuedSales, 0);
    expect(syncCalls, 1);
  });

  test('in-flight connectivity check is safe after monitor disposal', () async {
    final probeResult = Completer<bool>();
    final monitor = ConnectivityMonitor(
      probe: () => probeResult.future,
      synchronize: () async =>
          const PendingSalesSyncResult(syncedCount: 0, pendingCount: 0),
      pendingCount: () async => 0,
    );

    final check = monitor.checkNow();
    monitor.dispose();
    probeResult.complete(false);
    await check;
  });
}
