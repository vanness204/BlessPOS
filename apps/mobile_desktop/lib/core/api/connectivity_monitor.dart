import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:mobile_desktop/core/offline/pending_sale_synchronizer.dart';

enum ApiConnectivity { checking, online, offline }

class ConnectivityMonitor extends ChangeNotifier {
  final Future<bool> Function() probe;
  final Future<PendingSalesSyncResult> Function() synchronize;
  final Future<int> Function() pendingCount;
  final Duration interval;

  Timer? _timer;
  bool _checking = false;
  bool _disposed = false;
  ApiConnectivity status = ApiConnectivity.checking;
  int queuedSales = 0;
  String? syncError;

  ConnectivityMonitor({
    required this.probe,
    required this.synchronize,
    required this.pendingCount,
    this.interval = const Duration(seconds: 20),
  });

  ConnectivityMonitor start() {
    if (_timer != null) return this;
    unawaited(checkNow());
    _timer = Timer.periodic(interval, (_) => unawaited(checkNow()));
    return this;
  }

  Future<void> checkNow() async {
    if (_checking || _disposed) return;
    _checking = true;
    notifyListeners();
    try {
      final isOnline = await probe();
      status = isOnline ? ApiConnectivity.online : ApiConnectivity.offline;
      if (isOnline) {
        final result = await synchronize();
        queuedSales = result.pendingCount;
        syncError = result.error;
      } else {
        queuedSales = await pendingCount();
        syncError = null;
      }
    } catch (error) {
      status = ApiConnectivity.offline;
      syncError = error.toString();
    } finally {
      _checking = false;
      if (!_disposed) notifyListeners();
    }
  }

  @override
  void dispose() {
    _disposed = true;
    _timer?.cancel();
    super.dispose();
  }
}
