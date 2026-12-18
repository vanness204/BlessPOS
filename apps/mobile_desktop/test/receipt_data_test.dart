import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/printing/receipt_data.dart';

void main() {
  test('receipt parses database decimal strings in sale details', () {
    final receipt = ReceiptData.fromApi(
      sale: {
        'invoice_number': 'INV-100',
        'sold_at': '2026-12-18 10:00:00',
        'grand_total': '45000.00',
        'paid_amount': '50000.00',
        'change_amount': '5000.00',
        'payment_method': 'Tunai',
      },
      items: [
        {
          'product_name': 'Kopi',
          'quantity': '2.00',
          'unit_price': '22500.00',
          'subtotal': '45000.00',
        },
      ],
      outletName: 'Bless Cafe',
    );

    expect(receipt.invoiceNumber, 'INV-100');
    expect(receipt.items.single.quantity, 2);
    expect(receipt.items.single.total, 45000);
    expect(receipt.total, 45000);
    expect(receipt.change, 5000);
  });
}
