import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/utils/api_number.dart';

class DashboardPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;

  const DashboardPage({
    super.key,
    required this.outlet,
    required this.employee,
  });

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  Map<String, dynamic> data = {};
  bool loading = true;
  String? error;
  bool usingCachedData = false;
  int pendingSales = 0;
  String? syncError;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final syncResult = await ApiClient.syncPendingSales();
      final response = await ApiClient.get('/dashboard');
      final pendingCount = await ApiClient.pendingSalesCount();
      if (!mounted) return;
      setState(() {
        data = response['data'] as Map<String, dynamic>;
        usingCachedData = response['_offline_cache'] == true;
        pendingSales = pendingCount;
        syncError = syncResult.error;
        loading = false;
        error = null;
      });
    } catch (exception) {
      if (!mounted) return;
      setState(() {
        error = exception.toString();
        loading = false;
      });
    }
  }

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

    final recent = (data['recent_sales'] as List<dynamic>? ?? []);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(18),
        children: [
          Text(
            'Selamat datang, ${widget.employee['name'] ?? 'Pengguna'}',
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w900,
              color: Color(0xFF1E293B),
            ),
          ),
          const SizedBox(height: 5),
          Text(
            widget.outlet['name'] ?? 'Outlet',
            style: const TextStyle(color: Color(0xFF64748B)),
          ),
          if (usingCachedData || pendingSales > 0 || syncError != null) ...[
            const SizedBox(height: 12),
            Card(
              color: const Color(0xFFFFF7ED),
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(Icons.cloud_off, color: Color(0xFFC2410C)),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        syncError != null
                            ? 'Sinkronisasi gagal: $syncError'
                            : pendingSales > 0
                            ? '$pendingSales transaksi menunggu koneksi '
                                  'untuk disinkronkan.'
                            : 'Menampilkan data terakhir yang tersimpan di '
                                  'perangkat. Tarik layar ke bawah untuk mencoba lagi.',
                        style: const TextStyle(color: Color(0xFF9A3412)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
          const SizedBox(height: 18),
          Wrap(
            spacing: 12,
            runSpacing: 12,
            children: [
              _buildSummaryCard(
                title: 'Penjualan Hari Ini',
                value: _money(data['sales_today']),
                icon: Icons.point_of_sale_rounded,
                color: const Color(0xFF6D45D8),
              ),
              _buildSummaryCard(
                title: 'Transaksi Hari Ini',
                value: '${data['transactions_today'] ?? 0}',
                icon: Icons.receipt_long_rounded,
                color: const Color(0xFF168A66),
              ),
              _buildSummaryCard(
                title: 'Produk Terdaftar',
                value: '${data['product_count'] ?? 0}',
                icon: Icons.inventory_2_rounded,
                color: const Color(0xFFD99016),
              ),
              _buildSummaryCard(
                title: 'Karyawan',
                value: '${data['employee_count'] ?? 0}',
                icon: Icons.people_alt_rounded,
                color: const Color(0xFF2563EB),
              ),
            ],
          ),
          const SizedBox(height: 22),
          const Text(
            'Transaksi Terbaru',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 10),
          if (recent.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(22),
                child: Center(
                  child: Text(
                    'Belum ada transaksi.',
                    style: TextStyle(color: Color(0xFF64748B)),
                  ),
                ),
              ),
            )
          else
            ...recent.map((row) {
              final sale = row as Map<String, dynamic>;
              return Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFF0EBFF),
                    child: Icon(Icons.receipt_long, color: Color(0xFF6D45D8)),
                  ),
                  title: Text(
                    sale['invoice_number']?.toString() ?? '-',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                  subtitle: Text(sale['payment_status']?.toString() ?? '-'),
                  trailing: Text(
                    _money(sale['grand_total']),
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildSummaryCard({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    final width = (MediaQuery.sizeOf(context).width - 54) / 2;
    return SizedBox(
      width: width.clamp(145, 300),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: const Color(0xFFE7EAF0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icon, color: color),
            const SizedBox(height: 12),
            Text(
              title,
              style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
            ),
            const SizedBox(height: 5),
            Text(
              value,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900),
            ),
          ],
        ),
      ),
    );
  }
}
