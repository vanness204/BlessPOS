import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:mobile_desktop/core/api/api_client.dart';

class DiningTablesPage extends StatefulWidget {
  final Map<String, String> outlet;
  final bool selectionMode;

  const DiningTablesPage({
    super.key,
    required this.outlet,
    this.selectionMode = false,
  });

  @override
  State<DiningTablesPage> createState() => _DiningTablesPageState();
}

class _DiningTablesPageState extends State<DiningTablesPage> {
  List<Map<String, dynamic>> tables = [];
  bool loading = true;
  String? error;
  bool submitting = false;

  int get outletId => int.parse(widget.outlet['id'] ?? '0');

  @override
  void initState() {
    super.initState();
    _loadTables();
  }

  Future<void> _loadTables() async {
    try {
      final response = await ApiClient.get('/outlets/$outletId/tables');
      final rows = response['data'];
      if (rows is! List<dynamic>) {
        throw const FormatException('Data meja dari API tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        tables = rows.whereType<Map<String, dynamic>>().toList();
        loading = false;
        error = null;
      });
    } catch (exception) {
      if (!mounted) return;
      setState(() {
        loading = false;
        error = exception.toString();
      });
    }
  }

  Future<int?> _askCustomerCount(int capacity) async {
    return showDialog<int>(
      context: context,
      builder: (_) => CustomerCountDialog(capacity: capacity),
    );
  }

  Future<void> _openTable(Map<String, dynamic> table) async {
    final count = await _askCustomerCount(
      int.parse(table['capacity'].toString()),
    );
    if (count == null || !mounted) return;

    await _runRequest(() async {
      final response = await ApiClient.post('/tables/${table['id']}/sessions', {
        'outlet_id': outletId,
        'customer_count': count,
      });
      final session = response['data'];
      if (session is! Map<String, dynamic>) {
        throw const FormatException('Data sesi meja dari API tidak valid.');
      }
      final selected = {
        ...session,
        'table_id': table['id'],
        'floor': table['floor'],
        'table_number': table['table_number'],
      };
      if (widget.selectionMode && mounted) {
        Navigator.pop(context, selected);
      } else {
        await _loadTables();
      }
    });
  }

  void _selectOccupiedTable(Map<String, dynamic> table) {
    final session = table['session'];
    if (session is! Map<String, dynamic>) return;
    Navigator.pop(context, {
      ...session,
      'table_id': table['id'],
      'floor': table['floor'],
      'table_number': table['table_number'],
    });
  }

  Future<void> _closeTable(Map<String, dynamic> table) async {
    final session = table['session'];
    if (session is! Map<String, dynamic>) return;
    await _runRequest(() async {
      await ApiClient.post('/table-sessions/${session['id']}/close', {});
      await _loadTables();
    });
  }

  Future<void> _moveTable(Map<String, dynamic> table) async {
    final session = table['session'];
    if (session is! Map<String, dynamic>) return;
    final targets = tables
        .where(
          (target) =>
              target['is_occupied'] != true &&
              target['id'].toString() != table['id'].toString(),
        )
        .toList();
    if (targets.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Belum ada meja kosong sebagai tujuan.')),
      );
      return;
    }
    final target = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (context) => SimpleDialog(
        title: const Text('Pindahkan ke meja'),
        children: [
          for (final item in targets)
            SimpleDialogOption(
              onPressed: () => Navigator.pop(context, item),
              child: Text('${item['floor']} · Meja ${item['table_number']}'),
            ),
        ],
      ),
    );
    if (target == null) return;

    await _runRequest(() async {
      await ApiClient.post('/table-sessions/${session['id']}/move', {
        'outlet_id': outletId,
        'table_id': target['id'],
      });
      await _loadTables();
    });
  }

  Future<void> _runRequest(Future<void> Function() action) async {
    setState(() => submitting = true);
    try {
      await action();
    } catch (exception) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(exception.toString()),
            backgroundColor: Colors.red,
          ),
        );
      }
      await _loadTables();
    } finally {
      if (mounted) setState(() => submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final floors = tables.map((table) => table['floor'].toString()).toSet();
    return Scaffold(
      appBar: widget.selectionMode
          ? AppBar(
              title: const Text('Pilih meja untuk transaksi'),
              backgroundColor: Colors.white,
              foregroundColor: const Color(0xFF142D4E),
            )
          : null,
      backgroundColor: const Color(0xFFF4F7FA),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : error != null
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(error!, textAlign: TextAlign.center),
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: _loadTables,
                      child: const Text('Coba lagi'),
                    ),
                  ],
                ),
              ),
            )
          : RefreshIndicator(
              onRefresh: _loadTables,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  if (!widget.selectionMode) ...[
                    const Text(
                      'Peta Meja',
                      style: TextStyle(
                        color: Color(0xFF142D4E),
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Kelola meja, sesi pelanggan, dan pesanan QR.',
                      style: TextStyle(color: Colors.black54),
                    ),
                    const SizedBox(height: 16),
                  ],
                  if (tables.isEmpty)
                    const Card(
                      child: Padding(
                        padding: EdgeInsets.all(24),
                        child: Text(
                          'Belum ada meja. Tambahkan meja dari menu admin di web.',
                          textAlign: TextAlign.center,
                        ),
                      ),
                    ),
                  for (final floor in floors) ...[
                    Padding(
                      padding: const EdgeInsets.fromLTRB(2, 14, 2, 8),
                      child: Text(
                        floor,
                        style: const TextStyle(
                          color: Color(0xFF142D4E),
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    ...tables
                        .where((table) => table['floor'] == floor)
                        .map((table) => _buildTableCard(table)),
                  ],
                  if (submitting)
                    const Padding(
                      padding: EdgeInsets.all(12),
                      child: Center(child: CircularProgressIndicator()),
                    ),
                ],
              ),
            ),
    );
  }

  Widget _buildTableCard(Map<String, dynamic> table) {
    final occupied = table['is_occupied'] == true;
    final session = table['session'] is Map<String, dynamic>
        ? table['session'] as Map<String, dynamic>
        : null;
    final activeOrders =
        int.tryParse(table['active_qr_orders'].toString()) ?? 0;
    final card = Card(
      color: occupied ? const Color(0xFFFFFBEB) : Colors.white,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(
                  occupied ? Icons.event_seat : Icons.table_restaurant,
                  color: occupied
                      ? const Color(0xFFD97706)
                      : const Color(0xFF0D9488),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    '${table['table_number']} · ${table['capacity']} orang',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
                Text(
                  occupied ? 'Terisi' : 'Kosong',
                  style: TextStyle(
                    color: occupied
                        ? const Color(0xFFB45309)
                        : const Color(0xFF0D766D),
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
            if (session != null) ...[
              const SizedBox(height: 7),
              Text(
                '${session['customer_count']} pelanggan · '
                'Rp ${session['total_amount']}',
                style: const TextStyle(fontSize: 12, color: Colors.black54),
              ),
            ],
            if (activeOrders > 0) ...[
              const SizedBox(height: 5),
              Text(
                '$activeOrders pesanan QR menunggu/diproses · '
                'Rp ${table['active_qr_total']}',
                style: const TextStyle(
                  color: Color(0xFF6D45D8),
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
            const SizedBox(height: 10),
            if (widget.selectionMode)
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: submitting
                      ? null
                      : occupied
                      ? () => _selectOccupiedTable(table)
                      : () => _openTable(table),
                  child: Text(
                    occupied ? 'Pilih meja ini' : 'Buka & pilih meja',
                  ),
                ),
              )
            else
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (!occupied)
                    OutlinedButton.icon(
                      onPressed: submitting ? null : () => _openTable(table),
                      icon: const Icon(Icons.login, size: 18),
                      label: const Text('Buka sesi'),
                    ),
                  if (occupied)
                    OutlinedButton.icon(
                      onPressed: submitting ? null : () => _moveTable(table),
                      icon: const Icon(Icons.swap_horiz, size: 18),
                      label: const Text('Pindahkan'),
                    ),
                  if (occupied)
                    TextButton.icon(
                      onPressed: submitting ? null : () => _closeTable(table),
                      icon: const Icon(Icons.check_circle_outline, size: 18),
                      label: const Text('Kosongkan'),
                    ),
                ],
              ),
          ],
        ),
      ),
    );
    if (!widget.selectionMode) return card;
    return InkWell(
      onTap: submitting
          ? null
          : occupied
          ? () => _selectOccupiedTable(table)
          : () => _openTable(table),
      child: card,
    );
  }
}

class CustomerCountDialog extends StatefulWidget {
  final int capacity;

  const CustomerCountDialog({super.key, required this.capacity});

  @override
  State<CustomerCountDialog> createState() => _CustomerCountDialogState();
}

class _CustomerCountDialogState extends State<CustomerCountDialog> {
  final TextEditingController _controller = TextEditingController(text: '1');
  String? _validationError;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _confirm() {
    final count = int.tryParse(_controller.text.trim());
    if (count == null || count < 1 || count > widget.capacity) {
      setState(() {
        _validationError =
            'Masukkan jumlah antara 1 dan ${widget.capacity} orang.';
      });
      return;
    }
    Navigator.of(context).pop(count);
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Jumlah pelanggan'),
      content: TextField(
        key: const ValueKey('customer-count-field'),
        controller: _controller,
        keyboardType: TextInputType.number,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        decoration: InputDecoration(
          labelText: 'Jumlah orang',
          helperText: 'Kapasitas meja: ${widget.capacity} orang',
          errorText: _validationError,
        ),
        onChanged: (_) {
          if (_validationError != null) {
            setState(() => _validationError = null);
          }
        },
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(onPressed: _confirm, child: const Text('Pilih')),
      ],
    );
  }
}
