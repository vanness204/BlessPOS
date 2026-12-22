import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:mobile_desktop/core/printing/receipt_data.dart';
import 'package:mobile_desktop/core/printing/receipt_print_service.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/dining_tables_page.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/payment_page.dart';
import 'package:mobile_desktop/features/pos/presentation/pages/pos_page.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/main_navigation_page.dart';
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

  testWidgets('Catatan item POS dapat disimpan atau dibatalkan', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(800, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });
    SharedPreferences.setMockInitialValues({});
    final client = MockClient((request) async {
      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 1,
              'variant_id': 1,
              'name': 'Nasi Goreng',
              'category': 'Makanan',
              'selling_price': 20000,
              'stock': 10,
            },
          ],
        }),
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(
        const MaterialApp(
          home: PosPage(
            outlet: {'id': '1', 'name': 'Outlet Demo'},
            employee: {'id': '1', 'name': 'Kasir Demo'},
          ),
        ),
      );
      await tester.pumpAndSettle();
      final addProductButton = find.byTooltip('Tambah Nasi Goreng');
      await tester.ensureVisible(addProductButton);
      await tester.tap(addProductButton);
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('Keranjang (1)'));
      await tester.pumpAndSettle();

      await tester.tap(find.byTooltip('Tambah catatan'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'Tanpa bawang');
      await tester.tap(find.text('Simpan'));
      await tester.pumpAndSettle();
      expect(find.text('Catatan: Tanpa bawang'), findsOneWidget);

      await tester.tap(find.byTooltip('Tambah catatan'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'Catatan dibatalkan');
      await tester.tap(find.text('Batal'));
      await tester.pumpAndSettle();

      expect(find.text('Catatan: Tanpa bawang'), findsOneWidget);
      expect(find.text('Catatan: Catatan dibatalkan'), findsNothing);
      expect(tester.takeException(), isNull);
    }, () => client);
  });

  testWidgets('Kasir hanya melihat menu kasir dan dapat mengunci layar', (
    WidgetTester tester,
  ) async {
    tester.view.physicalSize = const Size(320, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });
    SharedPreferences.setMockInitialValues({});
    var verifyPinRequested = false;
    var logoutRequested = false;
    final client = MockClient((request) async {
      if (request.url.path == '/user') {
        return http.Response(
          jsonEncode({
            'data': {
              'name': 'Admin Demo',
              'account_type': 'tenant',
              'avatar_url': null,
            },
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path == '/dashboard') {
        return http.Response(
          jsonEncode({'data': {}}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/verify-pin')) {
        verifyPinRequested = true;
        return http.Response(
          jsonEncode({'message': 'PIN benar'}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/logout')) {
        logoutRequested = true;
        return http.Response(
          jsonEncode({'message': 'Logout berhasil'}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      return http.Response(
        jsonEncode({'data': []}),
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(
        const MaterialApp(
          home: MainNavigationPage(
            outlet: {'id': '1', 'name': 'Outlet Demo'},
            employee: {'id': '7', 'name': 'Kasir Demo', 'position': 'Kasir'},
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Dashboard'), findsOneWidget);
      expect(find.text('Transaksi POS'), findsOneWidget);
      expect(find.text('Riwayat Transaksi'), findsOneWidget);
      expect(find.text('Profil'), findsOneWidget);
      expect(find.text('Inventory'), findsNothing);
      expect(find.text('Lainnya'), findsNothing);
      expect(find.byTooltip('Kunci layar kasir'), findsOneWidget);
      expect(find.byTooltip('Keluar'), findsOneWidget);

      await tester.tap(find.byTooltip('Kunci layar kasir'));
      await tester.pumpAndSettle();
      expect(find.text('Layar Terkunci'), findsOneWidget);
      expect(find.text('Kasir Demo • Outlet Demo'), findsOneWidget);

      for (final digit in ['1', '2', '3', '4', '5', '6']) {
        await tester.tap(find.text(digit));
        await tester.pump();
      }
      await tester.tap(find.text('Buka Kunci'));
      await tester.pumpAndSettle();

      expect(verifyPinRequested, isTrue);
      expect(find.text('Layar Terkunci'), findsNothing);
      expect(find.byTooltip('Kunci layar kasir'), findsOneWidget);
      await tester.tap(find.byTooltip('Keluar'));
      await tester.pumpAndSettle();

      expect(logoutRequested, isTrue);
      expect(find.text('Selamat Datang!'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }, () => client);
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
