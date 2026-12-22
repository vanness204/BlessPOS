import 'dart:math';

import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/offline/stock_conflict.dart';
import 'package:mobile_desktop/core/printing/receipt_data.dart';
import 'package:mobile_desktop/core/printing/receipt_print_service.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

class PaymentPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;
  final List<Map<String, dynamic>> items;
  final int total;
  final int? tableSessionId;
  final int? qrOrderId;
  final Future<void> Function() onSaleCompleted;

  const PaymentPage({
    super.key,
    required this.outlet,
    required this.employee,
    required this.items,
    required this.total,
    this.tableSessionId,
    this.qrOrderId,
    required this.onSaleCompleted,
  });

  @override
  State<PaymentPage> createState() => _PaymentPageState();
}

class _PaymentPageState extends State<PaymentPage> {
  String paymentMethod = 'Tunai';
  final TextEditingController cashController = TextEditingController();
  final TextEditingController referenceController = TextEditingController();
  bool paymentCompleted = false;
  bool pendingSync = false;
  bool submitting = false;
  String? cartClearError;
  String? invoiceNumber;
  late final String localId = _newLocalId();

  int get cashReceived {
    final digits = cashController.text.replaceAll(RegExp(r'[^0-9]'), '');
    return int.tryParse(digits) ?? 0;
  }

  int get change => cashReceived - widget.total;

  String _newLocalId() {
    final random = Random.secure();
    final bytes = List<int>.generate(16, (_) => random.nextInt(256));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    final hex = bytes
        .map((byte) => byte.toRadixString(16).padLeft(2, '0'))
        .join();
    return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-'
        '${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
  }

  String formatRupiah(int value) {
    final digits = value.toString();
    final result = StringBuffer();

    for (int i = 0; i < digits.length; i++) {
      result.write(digits[i]);
      final remaining = digits.length - i - 1;
      if (remaining > 0 && remaining % 3 == 0) {
        result.write('.');
      }
    }

    return 'Rp ${result.toString()}';
  }

  ReceiptData get receiptData => ReceiptData.fromLocal(
    outletName: widget.outlet['name'] ?? '-',
    cashierName: widget.employee['name'] ?? '-',
    localId: localId,
    invoiceNumber: invoiceNumber,
    items: widget.items,
    total: widget.total,
    paid: paymentMethod == 'Tunai' ? cashReceived : widget.total,
    change: paymentMethod == 'Tunai' ? change : 0,
    paymentMethod: paymentMethod,
    referenceNumber: paymentMethod == 'Tunai'
        ? null
        : referenceController.text.trim(),
    pendingSync: pendingSync,
  );

  Future<void> confirmPayment() async {
    if (submitting) return;
    if (paymentMethod == 'Tunai' && cashReceived < widget.total) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Uang yang diterima masih kurang.')),
      );
      return;
    }
    if (paymentMethod != 'Tunai' && referenceController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Nomor referensi pembayaran wajib diisi.'),
        ),
      );
      return;
    }

    setState(() => submitting = true);
    try {
      final outletId = int.parse(widget.outlet['id'] ?? '0');
      if (widget.qrOrderId == null) {
        final inventory = await ApiClient.get('/outlets/$outletId/products');
        if (inventory['_offline_cache'] != true) {
          final rows = inventory['data'];
          if (rows is! List<dynamic>) {
            throw const FormatException('Data stok outlet tidak valid.');
          }
          final conflicts = findStockConflicts(
            saleItems: widget.items,
            products: rows.whereType<Map<String, dynamic>>().toList(),
            reservedQuantities: await ApiClient.pendingSaleQuantitiesForOutlet(
              outletId,
            ),
          );
          if (conflicts.isNotEmpty) {
            final details = conflicts
                .map(
                  (conflict) =>
                      '${conflict.productName} (tersedia ${conflict.available}, '
                      'diminta ${conflict.requested})',
                )
                .join(', ');
            throw ApiException(
              'Stok berubah dan tidak mencukupi: $details.',
              409,
            );
          }
        }
      }

      final payload = {
        'outlet_id': outletId,
        'employee_id': int.parse(widget.employee['id'] ?? '0'),
        'items': widget.items
            .map(
              (item) => {
                'product_id': item['id'],
                'variant_id': item['variant_id'],
                'quantity': item['quantity'],
                if (item['note']?.toString().trim().isNotEmpty == true)
                  'note': item['note'].toString().trim(),
              },
            )
            .toList(),
        'payment_method': paymentMethod,
        'paid_amount': paymentMethod == 'Tunai' ? cashReceived : widget.total,
        if (paymentMethod != 'Tunai')
          'reference_number': referenceController.text.trim(),
        'discount_amount': 0,
        'local_id': localId,
        'device_identifier': 'flutter-pos',
        if (widget.tableSessionId != null)
          'table_session_id': widget.tableSessionId,
        if (widget.qrOrderId != null) 'qr_order_id': widget.qrOrderId,
      };
      final response = widget.qrOrderId == null
          ? await ApiClient.submitSaleWithResponse(payload)
          : await ApiClient.post('/sales', payload);
      if (!mounted) return;
      setState(() {
        paymentCompleted = true;
        pendingSync = response == null;
        final data = response?['data'];
        invoiceNumber = data is Map<String, dynamic>
            ? data['invoice_number']?.toString()
            : null;
      });
      try {
        await widget.onSaleCompleted();
      } catch (error) {
        if (mounted) setState(() => cartClearError = error.toString());
      }
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.toString()), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => submitting = false);
    }
  }

  @override
  void dispose() {
    cashController.dispose();
    referenceController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.transparent,
      appBar: AppBar(
        title: Text(
          paymentCompleted
              ? pendingSync
                    ? 'Menunggu Sinkronisasi'
                    : 'Transaksi Berhasil'
              : 'Pembayaran',
        ),
        backgroundColor: brandCardSurface,
        foregroundColor: const Color(0xFF142D4E),
        elevation: 0,
        automaticallyImplyLeading: !paymentCompleted,
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 650),
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              if (paymentCompleted) ...[
                Icon(
                  pendingSync ? Icons.cloud_off : Icons.check_circle,
                  color: pendingSync
                      ? const Color(0xFFD97706)
                      : const Color(0xFF0D9488),
                  size: 76,
                ),
                const SizedBox(height: 12),
                Text(
                  pendingSync
                      ? 'Transaksi Disimpan Offline'
                      : 'Pembayaran Berhasil Dicatat',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 23, fontWeight: FontWeight.bold),
                ),
                if (pendingSync) ...[
                  const SizedBox(height: 8),
                  const Text(
                    'Transaksi tersimpan di perangkat dan akan dikirim '
                    'ketika koneksi kembali.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: Color(0xFF92400E)),
                  ),
                  if (paymentMethod != 'Tunai')
                    const Padding(
                      padding: EdgeInsets.only(top: 6),
                      child: Text(
                        'Pastikan pembayaran non-tunai telah diverifikasi '
                        'secara manual sebelum transaksi dikonfirmasi.',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: Color(0xFF92400E),
                          fontSize: 12,
                        ),
                      ),
                    ),
                ],
                const SizedBox(height: 20),
              ],
              _section(
                title: paymentCompleted
                    ? 'Struk Transaksi'
                    : 'Ringkasan Pesanan',
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Outlet: ${widget.outlet['name'] ?? '-'}'),
                    Text('Kasir: ${widget.employee['name'] ?? '-'}'),
                    const Divider(height: 24),
                    ...widget.items.map((item) {
                      final name = item['name'] as String;
                      final quantity = item['quantity'] as int;
                      final price = item['price'] as int;

                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 6),
                        child: Row(
                          children: [
                            Expanded(child: Text('$name x$quantity')),
                            Text(formatRupiah(price * quantity)),
                          ],
                        ),
                      );
                    }),
                    const Divider(height: 24),
                    _amountRow('Total Pembayaran', widget.total, bold: true),
                    if (paymentCompleted) ...[
                      if (cartClearError != null) ...[
                        const SizedBox(height: 12),
                        Card(
                          color: const Color(0xFFFFF7ED),
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Text(
                              'Transaksi tercatat, tetapi keranjang belum dapat '
                              'dihapus dari penyimpanan perangkat: $cartClearError',
                              style: const TextStyle(color: Color(0xFF9A3412)),
                            ),
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),
                      _amountRow(
                        'Metode Pembayaran',
                        0,
                        customValue: paymentMethod,
                      ),
                      if (paymentMethod != 'Tunai')
                        _amountRow(
                          'Nomor Referensi',
                          0,
                          customValue: referenceController.text.trim(),
                        ),
                      if (paymentMethod == 'Tunai') ...[
                        _amountRow('Uang Diterima', cashReceived),
                        _amountRow('Kembalian', change, bold: true),
                      ],
                    ],
                  ],
                ),
              ),
              if (paymentCompleted) ...[
                const SizedBox(height: 12),
                SizedBox(
                  height: 48,
                  child: OutlinedButton.icon(
                    onPressed: () =>
                        ReceiptPrintService.showOptions(context, receiptData),
                    icon: const Icon(Icons.print_outlined),
                    label: const Text('Cetak / Simpan Struk'),
                  ),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  height: 48,
                  child: OutlinedButton.icon(
                    onPressed: () =>
                        ReceiptPrintService.showKitchenTicketOptions(
                          context,
                          receiptData,
                        ),
                    icon: const Icon(Icons.restaurant_outlined),
                    label: const Text('Cetak Tiket Dapur'),
                  ),
                ),
              ],
              if (!paymentCompleted) ...[
                const SizedBox(height: 20),
                _section(
                  title: 'Metode Pembayaran',
                  child: Column(
                    children: [
                      _methodTile('Tunai', Icons.payments),
                      const SizedBox(height: 8),
                      _methodTile('Transfer Bank', Icons.account_balance),
                      const SizedBox(height: 8),
                      _methodTile('QRIS', Icons.qr_code),
                      if (paymentMethod != 'Tunai') ...[
                        const SizedBox(height: 12),
                        TextField(
                          controller: referenceController,
                          decoration: const InputDecoration(
                            labelText: 'Nomor referensi pembayaran',
                            border: OutlineInputBorder(),
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          paymentMethod == 'QRIS'
                              ? 'Pembayaran QRIS dicatat manual. Pastikan QRIS merchant telah dibayar dan dana masuk sebelum konfirmasi; aplikasi belum terhubung ke payment gateway.'
                              : 'Transfer bank dicatat manual. Pastikan dana masuk sebelum konfirmasi.',
                          style: TextStyle(
                            color: Color(0xFF92400E),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                if (paymentMethod == 'Tunai') ...[
                  const SizedBox(height: 20),
                  _section(
                    title: 'Uang Diterima',
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        TextField(
                          controller: cashController,
                          keyboardType: TextInputType.number,
                          onChanged: (_) => setState(() {}),
                          decoration: const InputDecoration(
                            prefixText: 'Rp ',
                            hintText: 'Masukkan nominal uang',
                            border: OutlineInputBorder(),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'Kembalian: ${formatRupiah(change < 0 ? 0 : change)}',
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0D9488),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 24),
                SizedBox(
                  height: 52,
                  child: ElevatedButton(
                    onPressed: submitting ? null : confirmPayment,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D9488),
                      foregroundColor: Colors.white,
                    ),
                    child: submitting
                        ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Text(
                            'Konfirmasi Pembayaran',
                            style: TextStyle(fontWeight: FontWeight.bold),
                          ),
                  ),
                ),
              ] else ...[
                const SizedBox(height: 24),
                SizedBox(
                  height: 52,
                  child: ElevatedButton(
                    onPressed: () => Navigator.pop(
                      context,
                      pendingSync ? 'pending' : 'synced',
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF0D9488),
                      foregroundColor: Colors.white,
                    ),
                    child: const Text('Selesai'),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _section({required String title, required Widget child}) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: brandCardSurface,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 16),
          child,
        ],
      ),
    );
  }

  Widget _methodTile(String method, IconData icon) {
    final selected = paymentMethod == method;

    return InkWell(
      onTap: () {
        setState(() {
          paymentMethod = method;
        });
      },
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          border: Border.all(
            color: selected ? const Color(0xFF0D9488) : Colors.grey.shade300,
            width: selected ? 2 : 1,
          ),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          children: [
            Icon(icon, color: const Color(0xFF0D9488)),
            const SizedBox(width: 12),
            Expanded(child: Text(method)),
            if (selected)
              const Icon(Icons.check_circle, color: Color(0xFF0D9488)),
          ],
        ),
      ),
    );
  }

  Widget _amountRow(
    String label,
    int amount, {
    bool bold = false,
    String? customValue,
  }) {
    final style = TextStyle(
      fontWeight: bold ? FontWeight.bold : FontWeight.normal,
      fontSize: bold ? 17 : 14,
    );

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(customValue ?? formatRupiah(amount), style: style),
        ],
      ),
    );
  }
}
