import 'package:mobile_desktop/core/utils/api_number.dart';

class ReceiptLine {
  final String name;
  final int quantity;
  final int unitPrice;
  final int total;
  final String? note;

  const ReceiptLine({
    required this.name,
    required this.quantity,
    required this.unitPrice,
    required this.total,
    this.note,
  });

  factory ReceiptLine.fromApi(Map<String, dynamic> item) {
    final quantity = apiNumber(item['quantity']).round();
    final unitPrice = apiNumber(item['unit_price'] ?? item['price']).round();
    return ReceiptLine(
      name: item['product_name']?.toString() ?? item['name']?.toString() ?? '-',
      quantity: quantity,
      unitPrice: unitPrice,
      total: apiNumber(
        item['total'] ?? item['subtotal'],
        fallback: quantity * unitPrice,
      ).round(),
      note: item['note']?.toString(),
    );
  }
}

class ReceiptData {
  final String outletName;
  final String cashierName;
  final String invoiceNumber;
  final String soldAt;
  final List<ReceiptLine> items;
  final int total;
  final int paid;
  final int change;
  final String paymentMethod;
  final String? referenceNumber;
  final bool pendingSync;

  const ReceiptData({
    required this.outletName,
    required this.cashierName,
    required this.invoiceNumber,
    required this.soldAt,
    required this.items,
    required this.total,
    required this.paid,
    required this.change,
    required this.paymentMethod,
    required this.referenceNumber,
    this.pendingSync = false,
  });

  factory ReceiptData.fromApi({
    required Map<String, dynamic> sale,
    required List<Map<String, dynamic>> items,
    required String outletName,
  }) {
    final payments = sale['payments'];
    final firstPayment = payments is List<dynamic> && payments.isNotEmpty
        ? payments.first
        : null;
    final payment = firstPayment is Map<String, dynamic>
        ? firstPayment
        : <String, dynamic>{};
    final total = apiNumber(sale['grand_total'] ?? sale['total']).round();
    final paid = apiNumber(sale['paid_amount'], fallback: total).round();
    final change = apiNumber(
      sale['change_amount'],
      fallback: paid - total,
    ).round();

    return ReceiptData(
      outletName: outletName,
      cashierName:
          sale['employee_name']?.toString() ??
          sale['cashier_name']?.toString() ??
          '-',
      invoiceNumber:
          sale['invoice_number']?.toString() ?? sale['id']?.toString() ?? '-',
      soldAt:
          sale['sold_at']?.toString() ?? sale['created_at']?.toString() ?? '-',
      items: items.map(ReceiptLine.fromApi).toList(),
      total: total,
      paid: paid,
      change: change,
      paymentMethod:
          sale['payment_method']?.toString() ??
          payment['payment_method_name']?.toString() ??
          '-',
      referenceNumber:
          sale['reference_number']?.toString() ??
          payment['reference_number']?.toString(),
    );
  }

  factory ReceiptData.fromLocal({
    required String outletName,
    required String cashierName,
    required String localId,
    required List<Map<String, dynamic>> items,
    required int total,
    required int paid,
    required int change,
    required String paymentMethod,
    required String? referenceNumber,
    required bool pendingSync,
    String? invoiceNumber,
  }) {
    return ReceiptData(
      outletName: outletName,
      cashierName: cashierName,
      invoiceNumber: invoiceNumber ?? localId,
      soldAt: DateTime.now().toLocal().toString(),
      items: items.map((item) {
        final quantity = apiNumber(item['quantity']).round();
        final price = apiNumber(item['price']).round();
        return ReceiptLine(
          name: item['name']?.toString() ?? '-',
          quantity: quantity,
          unitPrice: price,
          total: price * quantity,
          note: item['note']?.toString(),
        );
      }).toList(),
      total: total,
      paid: paid,
      change: change,
      paymentMethod: paymentMethod,
      referenceNumber: referenceNumber,
      pendingSync: pendingSync,
    );
  }
}

String formatReceiptMoney(int amount) {
  final digits = amount.toString();
  final formatted = StringBuffer();
  for (var index = 0; index < digits.length; index++) {
    formatted.write(digits[index]);
    final remaining = digits.length - index - 1;
    if (remaining > 0 && remaining % 3 == 0) formatted.write('.');
  }
  return 'Rp $formatted';
}
