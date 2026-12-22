import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/printing/receipt_data.dart';
import 'package:mobile_desktop/core/printing/receipt_print_service.dart';
import 'package:mobile_desktop/core/reports/report_summary.dart';
import 'package:mobile_desktop/core/utils/api_number.dart';

enum OperationsModule {
  products,
  inventory,
  purchases,
  employees,
  reports,
  settings,
  suppliers,
  customers,
  categories,
  transactions,
  reservations,
  loyalty,
  giftCards,
  foodcourt,
}

class OperationsPage extends StatefulWidget {
  final OperationsModule module;
  final Map<String, String> outlet;

  const OperationsPage({super.key, required this.module, required this.outlet});

  @override
  State<OperationsPage> createState() => _OperationsPageState();
}

class _OperationsPageState extends State<OperationsPage> {
  bool loading = true;
  String? error;
  Map<String, dynamic> responseData = {};
  List<Map<String, dynamic>> rows = [];
  List<Map<String, dynamic>> attendanceRows = [];
  DateTime reportFrom = DateTime(DateTime.now().year, DateTime.now().month, 1);
  DateTime reportTo = DateTime.now();

  int get outletId => int.tryParse(widget.outlet['id'] ?? '') ?? 0;
  ReportSummary get reportSummary => ReportSummary.fromApi(responseData, rows);

  String get title => switch (widget.module) {
    OperationsModule.products => 'Produk',
    OperationsModule.inventory => 'Inventory',
    OperationsModule.purchases => 'Pembelian',
    OperationsModule.employees => 'Karyawan & Absensi',
    OperationsModule.reports => 'Laporan',
    OperationsModule.settings => 'Pengaturan Outlet',
    OperationsModule.suppliers => 'Supplier',
    OperationsModule.customers => 'Pelanggan',
    OperationsModule.categories => 'Master Kategori',
    OperationsModule.transactions => 'Riwayat Transaksi',
    OperationsModule.reservations => 'Reservasi',
    OperationsModule.loyalty => 'Program Loyalitas',
    OperationsModule.giftCards => 'Gift Card',
    OperationsModule.foodcourt => 'Pengelolaan Foodcourt',
  };

  String get endpoint => switch (widget.module) {
    OperationsModule.products => '/outlets/$outletId/products',
    OperationsModule.inventory => '/outlets/$outletId/inventory',
    OperationsModule.purchases => '/purchases',
    OperationsModule.employees => '/outlets/$outletId/employees?manage=true',
    OperationsModule.reports => '/reports',
    OperationsModule.settings => '/outlets/$outletId/settings',
    OperationsModule.suppliers => '/suppliers',
    OperationsModule.customers => '/customers',
    OperationsModule.categories => '/categories',
    OperationsModule.transactions => '/sales',
    OperationsModule.reservations => '/outlets/$outletId/reservations',
    OperationsModule.loyalty => '/loyalty/programs',
    OperationsModule.giftCards => '/outlets/$outletId/gift-cards',
    OperationsModule.foodcourt => '/foodcourts',
  };

  bool get canCreate => const {
    OperationsModule.products,
    OperationsModule.purchases,
    OperationsModule.employees,
    OperationsModule.suppliers,
    OperationsModule.customers,
    OperationsModule.categories,
    OperationsModule.reservations,
    OperationsModule.loyalty,
    OperationsModule.giftCards,
  }.contains(widget.module);

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant OperationsPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.module != widget.module ||
        oldWidget.outlet['id'] != widget.outlet['id']) {
      _load();
    }
  }

  Future<void> _load() async {
    final module = widget.module;
    final requestOutletId = outletId;
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final requestEndpoint = module == OperationsModule.reports
          ? '$endpoint?from=${_dateOnly(reportFrom)}&to=${_dateOnly(reportTo)}'
          : endpoint;
      final result = await ApiClient.get(requestEndpoint);
      List<Map<String, dynamic>> attendance = [];
      if (module == OperationsModule.employees) {
        final attendanceResult = await ApiClient.get(
          '/outlets/$requestOutletId/attendances',
        );
        final attendanceData = attendanceResult['data'];
        if (attendanceData is List<dynamic>) {
          attendance = attendanceData
              .whereType<Map<String, dynamic>>()
              .toList();
        }
      }
      final raw = result['data'];
      final parsed = raw is Map<String, dynamic> ? raw : <String, dynamic>{};
      List<Map<String, dynamic>> items;
      if (raw is List<dynamic>) {
        items = raw.whereType<Map<String, dynamic>>().toList();
      } else {
        final listKey = switch (module) {
          OperationsModule.inventory => 'items',
          OperationsModule.reports => 'by_day',
          _ => '',
        };
        final dataList = parsed[listKey];
        items = dataList is List<dynamic>
            ? dataList.whereType<Map<String, dynamic>>().toList()
            : [];
      }
      if (!mounted || widget.module != module || outletId != requestOutletId) {
        return;
      }
      setState(() {
        responseData = parsed;
        rows = items;
        attendanceRows = attendance;
        loading = false;
      });
    } catch (exception) {
      if (!mounted || widget.module != module || outletId != requestOutletId) {
        return;
      }
      setState(() {
        error = exception.toString();
        loading = false;
      });
    }
  }

  Future<void> _selectReportPeriod() async {
    final selected = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
      initialDateRange: DateTimeRange(start: reportFrom, end: reportTo),
    );
    if (selected == null) return;
    setState(() {
      reportFrom = selected.start;
      reportTo = selected.end;
    });
    await _load();
  }

  Future<void> _copyReportCsv() async {
    await Clipboard.setData(
      ClipboardData(
        text: reportSummary.toCsv(
          from: responseData['from'],
          to: responseData['to'],
        ),
      ),
    );
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('CSV laporan disalin ke clipboard.')),
    );
  }

  Future<void> _createRecord() async {
    if (widget.module == OperationsModule.purchases) {
      await _createPurchase();
      return;
    }

    final fields = switch (widget.module) {
      OperationsModule.categories => const [
        _FormField('name', 'Nama kategori', required: true),
        _FormField('description', 'Deskripsi'),
      ],
      OperationsModule.suppliers => const [
        _FormField('name', 'Nama supplier', required: true),
        _FormField('contact_person', 'Nama kontak'),
        _FormField('phone', 'Nomor telepon'),
        _FormField('email', 'Email'),
        _FormField('address', 'Alamat'),
      ],
      OperationsModule.customers => const [
        _FormField('name', 'Nama pelanggan', required: true),
        _FormField('phone', 'Nomor telepon'),
        _FormField('email', 'Email'),
        _FormField('address', 'Alamat'),
      ],
      OperationsModule.employees => const [
        _FormField('name', 'Nama karyawan', required: true),
        _FormField('job_title', 'Jabatan'),
        _FormField('phone', 'Nomor telepon'),
        _FormField('email', 'Email'),
        _FormField('pin', 'PIN 6 digit', numeric: true, required: true),
      ],
      OperationsModule.products => const [
        _FormField('name', 'Nama produk', required: true),
        _FormField('sku', 'SKU'),
        _FormField(
          'selling_price',
          'Harga jual',
          numeric: true,
          required: true,
        ),
        _FormField('cost_price', 'Harga modal', numeric: true),
        _FormField('opening_stock', 'Stok awal', numeric: true),
      ],
      OperationsModule.reservations => const [
        _FormField('customer_name', 'Nama pelanggan', required: true),
        _FormField('customer_phone', 'Nomor telepon'),
        _FormField(
          'reservation_at',
          'Tanggal & waktu (YYYY-MM-DD HH:MM)',
          required: true,
        ),
        _FormField('guest_count', 'Jumlah tamu', numeric: true, required: true),
        _FormField('notes', 'Catatan'),
      ],
      OperationsModule.loyalty => const [
        _FormField('name', 'Nama program', required: true),
        _FormField(
          'spend_amount',
          'Belanja untuk mendapatkan poin (Rp)',
          numeric: true,
          required: true,
        ),
        _FormField(
          'points_earned',
          'Poin yang didapat',
          numeric: true,
          required: true,
        ),
        _FormField(
          'reward_points',
          'Poin untuk ditukar',
          numeric: true,
          required: true,
        ),
        _FormField(
          'reward_amount',
          'Nilai reward (Rp)',
          numeric: true,
          required: true,
        ),
      ],
      OperationsModule.giftCards => const [
        _FormField('recipient_name', 'Nama penerima'),
        _FormField(
          'initial_balance',
          'Saldo awal (Rp)',
          numeric: true,
          required: true,
        ),
        _FormField('expires_at', 'Tanggal kedaluwarsa (YYYY-MM-DD)'),
      ],
      _ => const <_FormField>[],
    };
    final values = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) =>
          _RecordDialog(title: 'Tambah $title', fields: fields),
    );
    if (values == null) return;

    final payload = <String, dynamic>{};
    for (final entry in values.entries) {
      if (entry.value.trim().isNotEmpty) {
        payload[entry.key] = entry.value.trim();
      }
    }
    final createEndpoint = switch (widget.module) {
      OperationsModule.categories => '/categories',
      OperationsModule.suppliers => '/suppliers',
      OperationsModule.customers => '/customers',
      OperationsModule.employees => '/outlets/$outletId/employees',
      OperationsModule.products => '/products',
      OperationsModule.reservations => '/outlets/$outletId/reservations',
      OperationsModule.loyalty => '/loyalty/programs',
      OperationsModule.giftCards => '/outlets/$outletId/gift-cards',
      _ => '',
    };
    if (widget.module == OperationsModule.products) {
      payload['outlet_id'] = outletId;
      payload['variant_name'] = 'Reguler';
    }

    try {
      await ApiClient.post(createEndpoint, payload);
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('$title berhasil ditambahkan.')));
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _createPurchase() async {
    try {
      final results = await Future.wait([
        ApiClient.get('/suppliers'),
        ApiClient.get('/warehouses?outlet_id=$outletId'),
        ApiClient.get('/outlets/$outletId/products'),
      ]);
      if (!mounted) return;
      final suppliers = (results[0]['data'] as List<dynamic>)
          .whereType<Map<String, dynamic>>()
          .toList();
      final warehouses = (results[1]['data'] as List<dynamic>)
          .whereType<Map<String, dynamic>>()
          .toList();
      final products = (results[2]['data'] as List<dynamic>)
          .whereType<Map<String, dynamic>>()
          .toList();
      if (suppliers.isEmpty || warehouses.isEmpty || products.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Siapkan supplier, gudang, dan produk sebelum membuat pembelian.',
            ),
          ),
        );
        return;
      }
      final payload = await showDialog<Map<String, dynamic>>(
        context: context,
        builder: (context) => _PurchaseDialog(
          suppliers: suppliers,
          warehouses: warehouses,
          products: products,
          outletId: outletId,
        ),
      );
      if (payload == null || !mounted) return;
      await ApiClient.post('/purchases', payload);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pembelian berhasil dibuat.')),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _toggleEmployeeStatus(Map<String, dynamic> employee) async {
    final employeeId = employee['id'];
    if (employeeId == null) return;
    await _toggleActiveRecord(
      endpoint: '/outlets/$outletId/employees/$employeeId',
      isActive: employee['is_active'] == true,
      recordName: 'karyawan',
      inactiveDescription:
          'Karyawan ini tidak dapat masuk dengan PIN atau mencatat transaksi.',
      activeDescription:
          'Karyawan ini dapat kembali masuk dengan PIN dan mencatat transaksi.',
    );
  }

  Future<void> _toggleCustomerStatus(Map<String, dynamic> customer) async {
    final customerId = customer['id'];
    if (customerId == null) return;
    await _toggleActiveRecord(
      endpoint: '/customers/$customerId/status',
      isActive: customer['is_active'] == true,
      recordName: 'pelanggan',
      inactiveDescription: 'Pelanggan ini akan ditandai nonaktif.',
      activeDescription: 'Pelanggan ini akan ditandai aktif kembali.',
    );
  }

  Future<void> _toggleActiveRecord({
    required String endpoint,
    required bool isActive,
    required String recordName,
    required String inactiveDescription,
    required String activeDescription,
  }) async {
    final shouldUpdate = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(
          isActive ? 'Nonaktifkan $recordName?' : 'Aktifkan $recordName?',
        ),
        content: Text(isActive ? inactiveDescription : activeDescription),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: Text(isActive ? 'Nonaktifkan' : 'Aktifkan'),
          ),
        ],
      ),
    );
    if (shouldUpdate != true) return;

    try {
      await ApiClient.patch(endpoint, {'is_active': !isActive});
      if (!mounted) return;
      final recordTitle = recordName == 'karyawan' ? 'Karyawan' : 'Pelanggan';
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            isActive
                ? '$recordTitle dinonaktifkan.'
                : '$recordTitle berhasil diaktifkan.',
          ),
        ),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _recordAttendance(Map<String, dynamic> employee) async {
    final employeeId = employee['id'];
    if (employeeId == null) return;
    final existing = attendanceRows.cast<Map<String, dynamic>?>().firstWhere(
      (row) => row?['employee_id'].toString() == employeeId.toString(),
      orElse: () => null,
    );
    final now = DateTime.now();
    final date = now.toIso8601String().substring(0, 10);
    final hasCheckedIn = existing?['check_in_at'] != null;
    final hasCheckedOut = existing?['check_out_at'] != null;
    if (hasCheckedIn && hasCheckedOut) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Absensi hari ini sudah lengkap.')),
      );
      return;
    }
    final checkIn = hasCheckedIn
        ? existing!['check_in_at']
        : now.toIso8601String();
    final checkOut = hasCheckedIn ? now.toIso8601String() : null;
    try {
      await ApiClient.post('/outlets/$outletId/attendances', {
        'employee_id': employeeId,
        'attendance_date': date,
        'check_in_at': checkIn,
        'check_out_at': checkOut,
        'status': 'present',
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            hasCheckedIn ? 'Jam pulang dicatat.' : 'Jam masuk dicatat.',
          ),
        ),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _recordPurchasePayment(Map<String, dynamic> row) async {
    if (row['payment_status'] == 'paid') return;
    final amountController = TextEditingController(
      text: apiNumber(row['total_amount']).toStringAsFixed(
        apiNumber(row['total_amount']) % 1 == 0 ? 0 : 2,
      ),
    );
    final referenceController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Pembayaran supplier'),
        content: SizedBox(
          width: 420,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: amountController,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                decoration: const InputDecoration(labelText: 'Jumlah pembayaran'),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: referenceController,
                decoration: const InputDecoration(
                  labelText: 'Referensi (opsional)',
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Catat Pembayaran'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) {
      amountController.dispose();
      referenceController.dispose();
      return;
    }
    final amount = num.tryParse(amountController.text);
    amountController.dispose();
    if (amount == null || amount <= 0) {
      referenceController.dispose();
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Jumlah pembayaran tidak valid.')),
      );
      return;
    }
    try {
      await ApiClient.post('/purchases/${row['id']}/payment', {
        'amount': amount,
        'reference_number': referenceController.text.trim().isEmpty
            ? null
            : referenceController.text.trim(),
      });
      referenceController.dispose();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pembayaran pembelian berhasil dicatat.')),
      );
      await _load();
    } catch (exception) {
      referenceController.dispose();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.toString())),
      );
    }
  }

  Future<void> _receivePurchase(Map<String, dynamic> row) async {
    final purchaseId = row['id'];
    if (purchaseId == null ||
        const {'received', 'cancelled'}.contains(row['status'])) {
      return;
    }
    try {
      final response = await ApiClient.get('/purchases/$purchaseId');
      if (!mounted) return;
      final data = response['data'] as Map<String, dynamic>;
      final items = (data['items'] as List<dynamic>)
          .whereType<Map<String, dynamic>>()
          .where((item) {
            final ordered = apiNumber(item['quantity_ordered']).toDouble();
            final received = apiNumber(item['quantity_received']).toDouble();
            return ordered > received;
          })
          .map((item) {
            final ordered = apiNumber(item['quantity_ordered']).toDouble();
            final received = apiNumber(item['quantity_received']).toDouble();
            return {
              'purchase_item_id': item['id'],
              'quantity': ordered - received,
            };
          })
          .toList();
      if (items.isEmpty) return;
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Terima barang'),
          content: Text(
            'Terima seluruh sisa barang untuk ${row['purchase_number']}? '
            'Jumlah stok akan ditambahkan ke gudang pembelian.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Batal'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Terima'),
            ),
          ],
        ),
      );
      if (confirmed != true || !mounted) return;
      await ApiClient.post('/purchases/$purchaseId/receive', {'items': items});
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Barang diterima dan stok diperbarui.')),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _adjustStock(Map<String, dynamic> item) async {
    final variantId = item['variant_id'];
    if (variantId == null) return;
    final values = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) => _RecordDialog(
        title: 'Penyesuaian Stok',
        fields: [
          _FormField(
            'counted_quantity',
            'Stok hasil hitung',
            numeric: true,
            required: true,
            initialValue: '${item['quantity_on_hand'] ?? 0}',
          ),
          const _FormField('reason', 'Alasan', required: true),
          const _FormField('notes', 'Catatan'),
        ],
      ),
    );
    if (values == null) return;
    try {
      await ApiClient.post('/outlets/$outletId/inventory/adjustments', {
        'variant_id': variantId,
        'counted_quantity': num.parse(values['counted_quantity']!),
        'reason': values['reason'],
        if (values['notes']?.trim().isNotEmpty == true)
          'notes': values['notes'],
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Stok berhasil disesuaikan.')),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  Future<void> _updateSettings() async {
    final outlet = responseData['outlet'] as Map<String, dynamic>? ?? {};
    final values = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) => _RecordDialog(
        title: 'Ubah Pengaturan Outlet',
        fields: [
          _FormField(
            'name',
            'Nama outlet',
            required: true,
            initialValue: '${outlet['name'] ?? ''}',
          ),
          _FormField(
            'phone',
            'Telepon',
            initialValue: '${outlet['phone'] ?? ''}',
          ),
          _FormField(
            'email',
            'Email',
            initialValue: '${outlet['email'] ?? ''}',
          ),
          _FormField(
            'address',
            'Alamat',
            initialValue: '${outlet['address'] ?? ''}',
          ),
        ],
      ),
    );
    if (values == null) return;
    try {
      await ApiClient.patch('/outlets/$outletId/settings', values);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Pengaturan outlet berhasil disimpan.')),
      );
      await _load();
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    if (loading) return const Center(child: CircularProgressIndicator());
    if (error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              OutlinedButton(onPressed: _load, child: const Text('Coba Lagi')),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  title,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              if (canCreate)
                FilledButton.icon(
                  onPressed: _createRecord,
                  icon: const Icon(Icons.add),
                  label: const Text('Tambah'),
                ),
              if (widget.module == OperationsModule.reports)
                IconButton(
                  onPressed: _copyReportCsv,
                  tooltip: 'Salin CSV laporan untuk dibagikan',
                  icon: const Icon(Icons.copy_outlined),
                ),
              if (widget.module == OperationsModule.reports)
                IconButton(
                  onPressed: _selectReportPeriod,
                  tooltip: 'Pilih periode laporan',
                  icon: const Icon(Icons.date_range),
                ),
              if (widget.module == OperationsModule.settings)
                IconButton(
                  onPressed: _updateSettings,
                  tooltip: 'Ubah pengaturan',
                  icon: const Icon(Icons.edit_outlined),
                ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            '${widget.outlet['name'] ?? 'Outlet'} • data dari API',
            style: const TextStyle(color: Color(0xFF64748B)),
          ),
          if (widget.module == OperationsModule.inventory) ...[
            const SizedBox(height: 10),
            Text(
              responseData['tracking_enabled'] == true
                  ? 'Pelacakan stok aktif'
                  : 'Pelacakan stok tidak aktif atau gudang belum disetel',
              style: const TextStyle(color: Color(0xFF64748B)),
            ),
          ],
          if (widget.module == OperationsModule.reports) _reportSummary(),
          if (widget.module == OperationsModule.settings) _settingsSummary(),
          const SizedBox(height: 12),
          if (rows.isEmpty && widget.module != OperationsModule.settings)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Center(child: Text(_emptyMessage())),
              ),
            )
          else
            ...rows.map(_buildRow),
          if (widget.module == OperationsModule.employees) ...[
            const SizedBox(height: 12),
            const Text(
              'Absensi hari ini',
              style: TextStyle(fontWeight: FontWeight.w800),
            ),
            if (attendanceRows.isEmpty)
              const Card(
                child: Padding(
                  padding: EdgeInsets.all(18),
                  child: Text('Belum ada absensi hari ini.'),
                ),
              )
            else
              ...attendanceRows.map((row) => _buildSimpleCard(row)),
          ],
          if (widget.module == OperationsModule.inventory &&
              (responseData['movements'] as List<dynamic>? ?? [])
                  .isNotEmpty) ...[
            const SizedBox(height: 16),
            const Text(
              'Mutasi stok terakhir',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
            ...(responseData['movements'] as List<dynamic>)
                .whereType<Map<String, dynamic>>()
                .map((row) => _buildSimpleCard(row)),
          ],
        ],
      ),
    );
  }

  Widget _reportSummary() {
    final summary = reportSummary;
    final bestDay = summary.bestSalesDay;
    final maximumSales = summary.days.fold<int>(
      0,
      (maximum, day) => day.sales > maximum ? day.sales : maximum,
    );
    return Column(
      children: [
        Card(
          margin: const EdgeInsets.only(top: 14),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Wrap(
              spacing: 28,
              runSpacing: 12,
              children: [
                _summary('Penjualan', _money(summary.grossSales)),
                _summary('Transaksi', '${summary.transactionCount}'),
                _summary(
                  'Rata-rata transaksi',
                  _money(summary.averageTransaction),
                ),
                _summary('Diskon', _money(summary.discounts)),
                _summary(
                  'Hari tertinggi',
                  bestDay == null
                      ? '-'
                      : '${bestDay.date} • ${_money(bestDay.sales)}',
                ),
                _summary(
                  'Periode',
                  '${responseData['from'] ?? '-'} — ${responseData['to'] ?? '-'}',
                ),
              ],
            ),
          ),
        ),
        if (summary.days.isNotEmpty)
          Card(
            margin: const EdgeInsets.only(top: 10),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'Tren penjualan harian',
                    style: TextStyle(fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 12),
                  for (final day in summary.days) ...[
                    Row(
                      children: [
                        SizedBox(
                          width: 82,
                          child: Text(
                            day.date,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 11),
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${day.transactions} transaksi • rata-rata '
                                '${_money(day.averageTransaction)}',
                                style: const TextStyle(
                                  fontSize: 11,
                                  color: Color(0xFF64748B),
                                ),
                              ),
                              const SizedBox(height: 4),
                              LayoutBuilder(
                                builder: (context, constraints) {
                                  final ratio = maximumSales == 0
                                      ? 0.0
                                      : (day.sales / maximumSales).clamp(
                                          0.0,
                                          1.0,
                                        );
                                  return Container(
                                    width: constraints.maxWidth * ratio,
                                    height: 7,
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF6D45D8),
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                  );
                                },
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          _money(day.sales),
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                  ],
                ],
              ),
            ),
          ),
      ],
    );
  }

  Widget _settingsSummary() {
    final outlet = responseData['outlet'] as Map<String, dynamic>? ?? {};
    final settings = responseData['settings'] as Map<String, dynamic>? ?? {};
    return Card(
      margin: const EdgeInsets.only(top: 14),
      child: Column(
        children: [_buildSimpleCard(outlet), _buildSimpleCard(settings)],
      ),
    );
  }

  Widget _summary(String label, String value) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(color: Color(0xFF64748B), fontSize: 12),
        ),
        const SizedBox(height: 3),
        Text(value, style: const TextStyle(fontWeight: FontWeight.bold)),
      ],
    );
  }

  Widget _buildRow(Map<String, dynamic> row) {
    return Card(
      child: ListTile(
        title: Text(
          _rowTitle(row),
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        subtitle: Text(_rowDetails(row)),
        onTap: widget.module == OperationsModule.transactions
            ? () => _showTransactionDetails(row)
            : null,
        trailing: widget.module == OperationsModule.inventory
            ? IconButton(
                tooltip: 'Penyesuaian stok',
                onPressed: () => _adjustStock(row),
                icon: const Icon(Icons.tune),
              )
            : widget.module == OperationsModule.employees
            ? Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    tooltip: row['is_active'] == true
                        ? 'Nonaktifkan karyawan'
                        : 'Aktifkan karyawan',
                    onPressed: () => _toggleEmployeeStatus(row),
                    icon: Icon(
                      row['is_active'] == true
                          ? Icons.pause_circle_outline
                          : Icons.play_circle_outline,
                    ),
                  ),
                  IconButton(
                    tooltip: 'Catat masuk atau pulang',
                    onPressed: row['is_active'] == true
                        ? () => _recordAttendance(row)
                        : null,
                    icon: const Icon(Icons.access_time),
                  ),
                ],
              )
            : widget.module == OperationsModule.customers
            ? IconButton(
                tooltip: row['is_active'] == true
                    ? 'Nonaktifkan pelanggan'
                    : 'Aktifkan pelanggan',
                onPressed: () => _toggleCustomerStatus(row),
                icon: Icon(
                  row['is_active'] == true
                      ? Icons.pause_circle_outline
                      : Icons.play_circle_outline,
                ),
              )
            : widget.module == OperationsModule.purchases
            ? Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    tooltip: 'Catat pembayaran',
                    onPressed: row['payment_status'] == 'paid'
                        ? null
                        : () => _recordPurchasePayment(row),
                    icon: const Icon(Icons.payments_outlined),
                  ),
                  IconButton(
                    tooltip: 'Terima sisa barang',
                    onPressed:
                        row['payment_status'] != 'paid' ||
                        const {'received', 'cancelled'}.contains(row['status'])
                        ? null
                        : () => _receivePurchase(row),
                    icon: const Icon(Icons.inventory_rounded),
                  ),
                ],
              )
            : null,
      ),
    );
  }

  Future<void> _showTransactionDetails(Map<String, dynamic> row) async {
    final id = row['id'];
    if (id == null) return;
    try {
      final response = await ApiClient.get('/sales/$id');
      if (!mounted) return;
      final sale = response['data'] as Map<String, dynamic>;
      final items = (sale['items'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();
      final receipt = ReceiptData.fromApi(
        sale: sale,
        items: items,
        outletName: widget.outlet['name'] ?? '-',
      );
      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text('${sale['invoice_number'] ?? 'Detail Transaksi'}'),
          content: SizedBox(
            width: 520,
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    'Status: ${sale['status'] ?? sale['payment_status'] ?? '-'}',
                  ),
                  Text(
                    'Waktu: ${sale['sold_at'] ?? sale['created_at'] ?? '-'}',
                  ),
                  Text(
                    'Pembayaran: ${sale['payment_method'] ?? _paymentName(sale)}',
                  ),
                  const Divider(height: 24),
                  ...items.map(
                    (item) => Padding(
                      padding: const EdgeInsets.symmetric(vertical: 5),
                      child: Row(
                        children: [
                          Expanded(
                            child: Text(
                              '${item['product_name'] ?? '-'}'
                              '${item['variant_name'] == null ? '' : ' (${item['variant_name']})'}'
                              ' x${item['quantity'] ?? 0}',
                            ),
                          ),
                          Text(_money(item['total'] ?? item['subtotal'])),
                        ],
                      ),
                    ),
                  ),
                  const Divider(height: 24),
                  Text(
                    'Total: ${_money(sale['grand_total'] ?? sale['total'])}',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  Text('Dibayar: ${_money(sale['paid_amount'])}'),
                  Text('Kembalian: ${_money(sale['change_amount'])}'),
                ],
              ),
            ),
          ),
          actions: [
            TextButton.icon(
              onPressed: () =>
                  ReceiptPrintService.showOptions(context, receipt),
              icon: const Icon(Icons.print_outlined),
              label: const Text('Cetak struk'),
            ),
            TextButton.icon(
              onPressed: () => ReceiptPrintService.showKitchenTicketOptions(
                context,
                receipt,
              ),
              icon: const Icon(Icons.restaurant_outlined),
              label: const Text('Tiket dapur'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Tutup'),
            ),
          ],
        ),
      );
    } catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(exception.toString())));
    }
  }

  String _paymentName(Map<String, dynamic> sale) {
    final payments = sale['payments'];
    if (payments is List<dynamic> && payments.isNotEmpty) {
      final first = payments.first;
      if (first is Map<String, dynamic>) {
        return first['payment_method_name']?.toString() ?? '-';
      }
    }
    return '-';
  }

  Widget _buildSimpleCard(Map<String, dynamic> row) {
    final entries = row.entries
        .where(
          (entry) => !{'id', 'created_at', 'updated_at'}.contains(entry.key),
        )
        .map((entry) => '${_label(entry.key)}: ${entry.value ?? '-'}')
        .toList();
    if (entries.isEmpty) {
      return const Card(
        child: Padding(
          padding: EdgeInsets.all(14),
          child: Text('Belum ada pengaturan tersimpan.'),
        ),
      );
    }
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Text(entries.join('\n')),
      ),
    );
  }

  String _rowTitle(Map<String, dynamic> row) {
    for (final key in [
      'name',
      'code',
      'customer_name',
      'product_name',
      'employee_name',
      'purchase_number',
      'invoice_number',
      'date',
      'reservation_at',
      'category',
    ]) {
      final value = row[key];
      if (value != null && value.toString().isNotEmpty) return value.toString();
    }
    return 'Data #${row['id'] ?? ''}';
  }

  String _rowDetails(Map<String, dynamic> row) {
    final entries = row.entries
        .where(
          (entry) => !{
            'id',
            'name',
            'code',
            'customer_name',
            'product_name',
            'employee_name',
            'purchase_number',
            'invoice_number',
            'date',
            'reservation_at',
            'created_at',
            'updated_at',
            'is_active',
            'mobile_pin_enabled',
          }.contains(entry.key),
        )
        .where((entry) => entry.value != null)
        .map((entry) => '${_label(entry.key)}: ${entry.value}')
        .toList();
    if (widget.module == OperationsModule.employees) {
      entries
        ..add('Status: ${row['is_active'] == true ? 'Aktif' : 'Nonaktif'}')
        ..add(
          row['mobile_pin_enabled'] == true
              ? 'PIN mobile tersedia'
              : 'PIN mobile belum diatur',
        );
    } else if (widget.module == OperationsModule.customers) {
      entries.add('Status: ${row['is_active'] == true ? 'Aktif' : 'Nonaktif'}');
    }
    return entries.isEmpty
        ? 'Tidak ada informasi tambahan.'
        : entries.join(' • ');
  }

  String _label(String key) => key
      .replaceAll('_', ' ')
      .split(' ')
      .map(
        (word) => word.isEmpty
            ? word
            : '${word[0].toUpperCase()}${word.substring(1)}',
      )
      .join(' ');

  String _emptyMessage() => switch (widget.module) {
    OperationsModule.products =>
      'Belum ada produk aktif. Tambahkan atau aktifkan produk di website.',
    OperationsModule.inventory => 'Belum ada saldo stok yang tercatat.',
    OperationsModule.purchases => 'Belum ada transaksi pembelian.',
    OperationsModule.employees => 'Belum ada karyawan aktif.',
    OperationsModule.reports => 'Belum ada penjualan pada periode laporan.',
    OperationsModule.settings => 'Pengaturan belum tersedia.',
    OperationsModule.suppliers => 'Belum ada supplier.',
    OperationsModule.customers => 'Belum ada pelanggan.',
    OperationsModule.categories => 'Belum ada kategori.',
    OperationsModule.transactions => 'Belum ada transaksi.',
    OperationsModule.reservations => 'Belum ada reservasi untuk outlet ini.',
    OperationsModule.loyalty => 'Belum ada program loyalitas.',
    OperationsModule.giftCards => 'Belum ada gift card untuk outlet ini.',
    OperationsModule.foodcourt => 'Belum ada tenant foodcourt.',
  };

  String _money(dynamic raw) {
    final amount = apiNumber(raw).round().toString();
    final result = StringBuffer();
    for (var index = 0; index < amount.length; index++) {
      result.write(amount[index]);
      final remaining = amount.length - index - 1;
      if (remaining > 0 && remaining % 3 == 0) result.write('.');
    }
    return 'Rp $result';
  }

  String _dateOnly(DateTime value) =>
      '${value.year.toString().padLeft(4, '0')}-'
      '${value.month.toString().padLeft(2, '0')}-'
      '${value.day.toString().padLeft(2, '0')}';
}

class _FormField {
  final String key;
  final String label;
  final bool numeric;
  final bool required;
  final String? initialValue;

  const _FormField(
    this.key,
    this.label, {
    this.numeric = false,
    this.required = false,
    this.initialValue,
  });
}

class _RecordDialog extends StatefulWidget {
  final String title;
  final List<_FormField> fields;

  const _RecordDialog({required this.title, required this.fields});

  @override
  State<_RecordDialog> createState() => _RecordDialogState();
}

class _RecordDialogState extends State<_RecordDialog> {
  late final Map<String, TextEditingController> controllers = {
    for (final field in widget.fields)
      field.key: TextEditingController(text: field.initialValue ?? ''),
  };

  @override
  void dispose() {
    for (final controller in controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  void _save() {
    final missing = widget.fields.where(
      (field) => field.required && controllers[field.key]!.text.trim().isEmpty,
    );
    if (missing.isNotEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('${missing.first.label} wajib diisi.')),
      );
      return;
    }
    Navigator.pop(context, {
      for (final entry in controllers.entries) entry.key: entry.value.text,
    });
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(widget.title),
      content: SizedBox(
        width: 440,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              for (final field in widget.fields)
                Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: TextField(
                    controller: controllers[field.key],
                    keyboardType: field.numeric
                        ? const TextInputType.numberWithOptions(decimal: true)
                        : TextInputType.text,
                    obscureText: field.key == 'pin',
                    decoration: InputDecoration(
                      labelText: field.label,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        FilledButton(onPressed: _save, child: const Text('Simpan')),
      ],
    );
  }
}

class _PurchaseDialog extends StatefulWidget {
  final List<Map<String, dynamic>> suppliers;
  final List<Map<String, dynamic>> warehouses;
  final List<Map<String, dynamic>> products;
  final int outletId;

  const _PurchaseDialog({
    required this.suppliers,
    required this.warehouses,
    required this.products,
    required this.outletId,
  });

  @override
  State<_PurchaseDialog> createState() => _PurchaseDialogState();
}

class _PurchaseDialogState extends State<_PurchaseDialog> {
  final formKey = GlobalKey<FormState>();
  final quantityController = TextEditingController(text: '1');
  late final TextEditingController costController = TextEditingController(
    text: '${widget.products.first['cost_price'] ?? 0}',
  );
  late int? supplierId = int.tryParse(widget.suppliers.first['id'].toString());
  late int? warehouseId = int.tryParse(
    widget.warehouses.first['id'].toString(),
  );
  late int? variantId = int.tryParse(
    widget.products.first['variant_id'].toString(),
  );

  @override
  void dispose() {
    quantityController.dispose();
    costController.dispose();
    super.dispose();
  }

  void _save() {
    if (!(formKey.currentState?.validate() ?? false) ||
        supplierId == null ||
        warehouseId == null ||
        variantId == null) {
      return;
    }
    Navigator.pop(context, {
      'supplier_id': supplierId,
      'warehouse_id': warehouseId,
      'outlet_id': widget.outletId,
      'purchase_date': DateTime.now().toIso8601String().substring(0, 10),
      'items': [
        {
          'variant_id': variantId,
          'quantity': num.parse(quantityController.text),
          'unit_cost': num.parse(costController.text),
        },
      ],
    });
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Buat pembelian'),
      content: SizedBox(
        width: 460,
        child: Form(
          key: formKey,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<int>(
                  initialValue: supplierId,
                  decoration: const InputDecoration(labelText: 'Supplier'),
                  items: widget.suppliers.map((supplier) {
                    return DropdownMenuItem(
                      value: int.parse(supplier['id'].toString()),
                      child: Text(supplier['name'].toString()),
                    );
                  }).toList(),
                  onChanged: (value) => setState(() => supplierId = value),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: warehouseId,
                  decoration: const InputDecoration(labelText: 'Gudang tujuan'),
                  items: widget.warehouses.map((warehouse) {
                    return DropdownMenuItem(
                      value: int.parse(warehouse['id'].toString()),
                      child: Text(warehouse['name'].toString()),
                    );
                  }).toList(),
                  onChanged: (value) => setState(() => warehouseId = value),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<int>(
                  initialValue: variantId,
                  decoration: const InputDecoration(labelText: 'Produk'),
                  items: widget.products.map((product) {
                    return DropdownMenuItem(
                      value: int.parse(product['variant_id'].toString()),
                      child: Text(
                        '${product['name']} — ${product['variant_name'] ?? 'Reguler'}',
                        overflow: TextOverflow.ellipsis,
                      ),
                    );
                  }).toList(),
                  onChanged: (value) {
                    setState(() {
                      variantId = value;
                      final selected = widget.products.firstWhere(
                        (product) =>
                            product['variant_id'].toString() ==
                            value.toString(),
                      );
                      costController.text = '${selected['cost_price'] ?? 0}';
                    });
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: quantityController,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  decoration: const InputDecoration(labelText: 'Jumlah'),
                  validator: (value) => num.tryParse(value ?? '') == null
                      ? 'Jumlah tidak valid'
                      : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: costController,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  decoration: const InputDecoration(
                    labelText: 'Harga modal/unit',
                  ),
                  validator: (value) => num.tryParse(value ?? '') == null
                      ? 'Harga tidak valid'
                      : null,
                ),
              ],
            ),
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
        FilledButton(onPressed: _save, child: const Text('Simpan')),
      ],
    );
  }
}
