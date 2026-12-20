import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/printing/receipt_data.dart';
import 'package:mobile_desktop/core/printing/receipt_print_service.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/dining_tables_page.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/payment_page.dart';
import 'package:mobile_desktop/main.dart';

void main() {
  testWidgets('Bless POS menampilkan halaman login', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const BlessPosApp());

    expect(find.text('BLESS POS'), findsWidgets);
    expect(find.text('Selamat Datang!'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
  });

  testWidgets('Halaman login dapat membuka pengaturan koneksi server', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const BlessPosApp());
    await tester.tap(find.text('Atur koneksi server'));
    await tester.pumpAndSettle();

    expect(find.text('Hubungkan HP ke server Bless POS'), findsOneWidget);
    expect(find.byKey(const ValueKey('server-address-field')), findsOneWidget);
    expect(find.text('Hubungkan'), findsOneWidget);
  });

  testWidgets('QRIS tersedia terpisah dari transfer bank di pembayaran POS', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(
      MaterialApp(
        home: PaymentPage(
          outlet: const {'id': '1', 'name': 'Outlet Demo'},
          employee: const {'id': '1', 'name': 'Kasir Demo'},
          items: const [
            {
              'id': 1,
              'variant_id': 1,
              'name': 'Nasi Goreng',
              'price': 20000,
              'quantity': 1,
            },
          ],
          total: 20000,
          onSaleCompleted: () async {},
        ),
      ),
    );

    await tester.ensureVisible(find.text('QRIS'));
    await tester.pumpAndSettle();
    expect(find.text('Transfer Bank'), findsOneWidget);
    await tester.tap(find.text('QRIS'));
    await tester.pumpAndSettle();

    expect(find.text('QRIS'), findsOneWidget);
    expect(
      find.textContaining('Pembayaran QRIS dicatat manual.'),
      findsOneWidget,
    );
    expect(find.byType(TextField), findsOneWidget);
  });

  testWidgets('Jumlah tamu dapat diketik dan dikonfirmasi', (
    WidgetTester tester,
  ) async {
    int? selectedCount;
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: FilledButton(
              onPressed: () async {
                selectedCount = await showDialog<int>(
                  context: context,
                  builder: (_) => const CustomerCountDialog(capacity: 4),
                );
              },
              child: const Text('Buka sesi'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Buka sesi'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byKey(const ValueKey('customer-count-field')),
      '3',
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Pilih'));
    await tester.pumpAndSettle();

    expect(selectedCount, 3);
  });

  testWidgets('Tombol cetak membuka pilihan dan menampilkan kegagalan', (
    WidgetTester tester,
  ) async {
    const printingChannel = MethodChannel('net.nfet.printing');
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(printingChannel, (call) async {
          throw PlatformException(
            code: 'print_unavailable',
            message: 'Printing is unavailable.',
          );
        });
    addTearDown(
      () => TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
          .setMockMethodCallHandler(printingChannel, null),
    );
    const receipt = ReceiptData(
      outletName: 'Outlet Demo',
      cashierName: 'Kasir Demo',
      invoiceNumber: 'INV-TEST',
      soldAt: '2026-12-18 17:00:00',
      items: [],
      total: 0,
      paid: 0,
      change: 0,
      paymentMethod: 'Tunai',
      referenceNumber: null,
    );
    await tester.pumpWidget(
      MaterialApp(
        home: Builder(
          builder: (context) => Scaffold(
            body: FilledButton(
              onPressed: () =>
                  ReceiptPrintService.showOptions(context, receipt),
              child: const Text('Cetak struk'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Cetak struk'));
    await tester.pumpAndSettle();
    expect(find.text('Cetak Android / Simpan PDF'), findsOneWidget);
    await tester.tap(find.text('Cetak Android / Simpan PDF'));
    await tester.pumpAndSettle();

    expect(find.textContaining('Struk tidak dapat dicetak:'), findsOneWidget);
  });
}
