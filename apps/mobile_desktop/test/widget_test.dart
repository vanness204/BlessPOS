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
import 'package:mobile_desktop/features/auth/presentation/pages/profile_page.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/main_navigation_page.dart';
import 'package:mobile_desktop/main.dart';

void main() {
  testWidgets('Bless POS menampilkan halaman login', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const BlessPosApp());

    expect(find.text('BLESS POS'), findsWidgets);
    expect(find.text('Selamat Datang!'), findsOneWidget);
    expect(find.text('Username atau Email'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);

    final obscuredPassword = find.byWidgetPredicate(
      (widget) => widget is TextField && widget.obscureText,
    );
    expect(obscuredPassword, findsOneWidget);

    final showPassword = find.byTooltip('Tampilkan password');
    await tester.ensureVisible(showPassword);
    await tester.tap(showPassword);
    await tester.pumpAndSettle();
    expect(obscuredPassword, findsNothing);

    final hidePassword = find.byTooltip('Sembunyikan password');
    await tester.ensureVisible(hidePassword);
    await tester.tap(hidePassword);
    await tester.pumpAndSettle();
    expect(obscuredPassword, findsOneWidget);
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

  testWidgets('Profil mobile menampilkan username akun dari API', (
    WidgetTester tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    final client = MockClient((request) async {
      expect(request.url.path, '/api/v1/user');
      return http.Response(
        jsonEncode({
          'data': {
            'name': 'Kasir Demo',
            'username': 'kasir-demo',
            'email': 'kasir@example.test',
            'phone': null,
            'avatar_url': null,
          },
        }),
        200,
        headers: {'content-type': 'application/json'},
      );
    });

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: ProfilePage()));
      await tester.pumpAndSettle();

      expect(find.text('Username'), findsOneWidget);
      final usernameEditor = tester.widget<EditableText>(
        find.byType(EditableText).first,
      );
      expect(usernameEditor.readOnly, isTrue);
      expect(usernameEditor.controller.text, 'kasir-demo');
    }, () => client);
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

  test('Data tiket dapur mempertahankan catatan tiap menu', () {
    final ticket = ReceiptData.fromLocal(
      outletName: 'Outlet Demo',
      cashierName: 'Kasir Demo',
      localId: 'ticket-1',
      items: const [
        {
          'name': 'Nasi Goreng',
          'quantity': 1,
          'price': 20000,
          'note': 'Tanpa bawang',
        },
      ],
      total: 20000,
      paid: 20000,
      change: 0,
      paymentMethod: 'Tunai',
      referenceNumber: null,
      pendingSync: false,
    );

    expect(ticket.items.single.note, 'Tanpa bawang');
    final historicalTicket = ReceiptData.fromApi(
      sale: const {
        'invoice_number': 'INV-KITCHEN-1',
        'grand_total': 20000,
        'paid_amount': 20000,
      },
      items: const [
        {
          'product_name': 'Nasi Goreng',
          'quantity': 1,
          'unit_price': 20000,
          'subtotal': 20000,
          'note': 'Tanpa bawang',
        },
      ],
      outletName: 'Outlet Demo',
    );
    expect(historicalTicket.items.single.note, 'Tanpa bawang');
  });

  testWidgets('Tiket dapur menyediakan cetak Android dan Bluetooth', (
    WidgetTester tester,
  ) async {
    const ticket = ReceiptData(
      outletName: 'Outlet Demo',
      cashierName: 'Kasir Demo',
      invoiceNumber: 'INV-KITCHEN-1',
      soldAt: '2026-12-22 15:00:00',
      items: [
        ReceiptLine(
          name: 'Nasi Goreng',
          quantity: 1,
          unitPrice: 20000,
          total: 20000,
          note: 'Tanpa bawang',
        ),
      ],
      total: 20000,
      paid: 20000,
      change: 0,
      paymentMethod: 'Tunai',
      referenceNumber: null,
    );

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Builder(
            builder: (context) => ElevatedButton(
              onPressed: () =>
                  ReceiptPrintService.showKitchenTicketOptions(context, ticket),
              child: const Text('Cetak Tiket Dapur'),
            ),
          ),
        ),
      ),
    );

    await tester.tap(find.text('Cetak Tiket Dapur'));
    await tester.pumpAndSettle();

    expect(find.text('Cetak Android / Simpan PDF'), findsOneWidget);
    expect(find.text('Printer Bluetooth ESC/POS'), findsOneWidget);
    expect(tester.takeException(), isNull);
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

  testWidgets('Pesanan QR dari server tampil dan status bisa diubah di HP', (
    WidgetTester tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    var orderStatus = 'accepted';
    final client = MockClient((request) async {
      if (request.method == 'PATCH') {
        expect(request.url.path, '/api/v1/outlets/1/qr-orders/8/status');
        final payload = jsonDecode(request.body) as Map<String, dynamic>;
        orderStatus = payload['status'] as String;
        return http.Response(
          jsonEncode({
            'data': {'status': orderStatus},
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      expect(request.url.path, '/api/v1/outlets/1/tables');
      return http.Response(
        jsonEncode({
          'data': [
            {
              'id': 1,
              'floor': 'Lantai 1',
              'table_number': 'B6',
              'capacity': 4,
              'is_occupied': true,
              'session': null,
              'active_qr_orders': 1,
              'active_qr_total': 7200000,
              'qr_orders': [
                {
                  'id': 8,
                  'order_number': 'QR-MOBILE-1',
                  'status': orderStatus,
                  'customer_name': 'Pelanggan QR',
                  'total_amount': 7200000,
                  'notes': 'Tidak pedas',
                  'items': [
                    {
                      'quantity': 2,
                      'product_name': 'Nasi Goreng',
                      'line_total': 7200000,
                      'note': 'Tanpa cabai',
                    },
                  ],
                },
              ],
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
          home: DiningTablesPage(outlet: {'id': '1', 'name': 'Outlet Demo'}),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.textContaining('QR-MOBILE-1'), findsOneWidget);
      expect(find.textContaining('Status: Diterima'), findsOneWidget);
      expect(find.textContaining('Nasi Goreng'), findsOneWidget);
      expect(find.textContaining('Tanpa cabai'), findsOneWidget);
      expect(find.textContaining('Tidak pedas'), findsOneWidget);
      expect(find.textContaining('Rp 7.200.000'), findsWidgets);
      expect(find.text('Mulai dibuat'), findsOneWidget);
      await tester.tap(find.text('Mulai dibuat'));
      await tester.pumpAndSettle();
      expect(orderStatus, 'preparing');
      expect(find.textContaining('Status: Sedang dibuat'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }, () => client);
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

  testWidgets('Kasir dapat mengelola pesanan QR dan mengunci layar', (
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
    String? submittedPin;
    var logoutRequested = false;
    var qrPaymentRequested = false;
    var qrStatusUpdateRequested = false;
    final client = MockClient((request) async {
      if (request.method == 'PATCH' &&
          request.url.path.endsWith('/qr-orders/9/status')) {
        final payload = jsonDecode(request.body) as Map<String, dynamic>;
        expect(payload['status'], 'preparing');
        qrStatusUpdateRequested = true;
        return http.Response(
          jsonEncode({
            'data': {'status': 'preparing'},
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.method == 'POST' && request.url.path.endsWith('/sales')) {
        final payload = jsonDecode(request.body) as Map<String, dynamic>;
        expect(payload['qr_order_id'], 9);
        expect(payload['items'][0]['product_id'], 1);
        qrPaymentRequested = true;
        return http.Response(
          jsonEncode({
            'data': {'invoice_number': 'INV-QR-CASHIER-1'},
          }),
          201,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/user')) {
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
      if (request.url.path.endsWith('/dashboard')) {
        return http.Response(
          jsonEncode({'data': {}}),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/tables')) {
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 1,
                'floor': 'Lantai 1',
                'table_number': 'B6',
                'qr_orders': [
                  {
                    'id': 9,
                    'order_number': 'QR-CASHIER-1',
                    'status': 'accepted',
                    'payment_status': qrPaymentRequested ? 'paid' : 'unpaid',
                    'customer_name': 'Pelanggan',
                    'total_amount': 72000,
                    'items': [
                      {
                        'product_id': 1,
                        'quantity': 8,
                        'product_name': 'Sake',
                        'unit_price': 9000,
                        'line_total': 72000,
                        'note': null,
                      },
                    ],
                  },
                ],
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }
      if (request.url.path.endsWith('/verify-pin')) {
        verifyPinRequested = true;
        submittedPin =
            (jsonDecode(request.body) as Map<String, dynamic>)['pin'] as String;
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
      expect(find.text('Meja & Pesanan QR'), findsOneWidget);
      expect(find.text('Inventory'), findsNothing);
      expect(find.text('Lainnya'), findsNothing);

      await tester.tap(find.text('Meja & Pesanan QR'));
      await tester.pumpAndSettle();
      expect(find.text('Mulai dibuat'), findsOneWidget);
      await tester.tap(find.text('Mulai dibuat'));
      await tester.pumpAndSettle();
      expect(qrStatusUpdateRequested, isTrue);
      expect(find.text('Meja & Pesanan QR'), findsOneWidget);

      await tester.tap(find.text('Dashboard'));
      await tester.pumpAndSettle();
      await tester.dragUntilVisible(
        find.textContaining('QR-CASHIER-1'),
        find.byType(ListView).first,
        const Offset(0, -300),
      );
      await tester.pumpAndSettle();
      expect(find.textContaining('QR-CASHIER-1'), findsOneWidget);
      expect(find.textContaining('8 × Sake'), findsOneWidget);
      expect(find.text('Bayar di POS'), findsOneWidget);
      await tester.tap(find.text('Bayar di POS'));
      await tester.pumpAndSettle();
      expect(find.text('Ringkasan Pesanan'), findsOneWidget);
      await tester.enterText(find.byType(TextField).first, '72000');
      await tester.pumpAndSettle();
      await tester.dragUntilVisible(
        find.text('Konfirmasi Pembayaran'),
        find.byType(ListView).last,
        const Offset(0, -300),
      );
      await tester.tap(find.text('Konfirmasi Pembayaran'));
      await tester.pumpAndSettle();
      expect(qrPaymentRequested, isTrue);
      expect(find.text('Pembayaran Berhasil Dicatat'), findsOneWidget);
      await tester.tap(find.text('Selesai'));
      await tester.pumpAndSettle();
      expect(find.textContaining('Sudah dibayar'), findsOneWidget);
      expect(find.text('Bayar di POS'), findsNothing);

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
      await tester.tap(find.byTooltip('Hapus digit terakhir'));
      await tester.pump();
      await tester.tap(find.text('7'));
      await tester.pump();
      await tester.tap(find.text('Buka Kunci'));
      await tester.pumpAndSettle();

      expect(verifyPinRequested, isTrue);
      expect(submittedPin, '123457');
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
