import 'dart:io';

import 'package:esc_pos_utils_plus/esc_pos_utils_plus.dart';
import 'package:flutter/material.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:printing/printing.dart';

import 'receipt_data.dart';

class ReceiptPrintService {
  static Future<void> showOptions(
    BuildContext context,
    ReceiptData receipt,
  ) async {
    await _showPrintOptions(context, receipt, kitchenTicket: false);
  }

  static Future<void> showKitchenTicketOptions(
    BuildContext context,
    ReceiptData ticket,
  ) async {
    await _showPrintOptions(context, ticket, kitchenTicket: true);
  }

  static Future<void> _showPrintOptions(
    BuildContext context,
    ReceiptData receipt, {
    required bool kitchenTicket,
  }) async {
    final documentLabel = kitchenTicket ? 'tiket dapur' : 'struk';
    try {
      final method = await showModalBottomSheet<String>(
        context: context,
        builder: (context) => SafeArea(
          child: Wrap(
            children: [
              ListTile(
                leading: const Icon(Icons.picture_as_pdf_outlined),
                title: const Text('Cetak Android / Simpan PDF'),
                onTap: () => Navigator.pop(context, 'pdf'),
              ),
              ListTile(
                leading: const Icon(Icons.bluetooth),
                title: const Text('Printer Bluetooth ESC/POS'),
                onTap: () => Navigator.pop(context, 'bluetooth'),
              ),
            ],
          ),
        ),
      );
      if (method == null || !context.mounted) return;

      final printed = method == 'pdf'
          ? await _printPdf(receipt, kitchenTicket: kitchenTicket)
          : await _printBluetooth(
              context,
              receipt,
              kitchenTicket: kitchenTicket,
            );
      if (!context.mounted) return;
      if (!printed) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Pemilihan printer dibatalkan atau tidak tersedia.'),
          ),
        );
        return;
      }

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            method == 'pdf'
                ? 'Dialog cetak $documentLabel dibuka.'
                : '${_capitalize(documentLabel)} berhasil dikirim ke printer.',
          ),
        ),
      );
    } catch (error) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            '${_capitalize(documentLabel)} tidak dapat dicetak: $error',
          ),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  static String _capitalize(String value) =>
      '${value[0].toUpperCase()}${value.substring(1)}';

  static Future<bool> _printPdf(
    ReceiptData receipt, {
    required bool kitchenTicket,
  }) async {
    final document = pw.Document();
    document.addPage(
      pw.MultiPage(
        pageFormat: PdfPageFormat.a4,
        margin: const pw.EdgeInsets.all(32),
        build: (context) {
          if (kitchenTicket) return _kitchenPdfContent(receipt);
          return [
            pw.Center(
              child: pw.Text(
                receipt.outletName,
                style: pw.TextStyle(
                  fontSize: 20,
                  fontWeight: pw.FontWeight.bold,
                ),
              ),
            ),
            pw.SizedBox(height: 8),
            pw.Center(child: pw.Text('STRUK TRANSAKSI')),
            pw.SizedBox(height: 16),
            pw.Text('No. transaksi: ${receipt.invoiceNumber}'),
            pw.Text('Waktu: ${receipt.soldAt}'),
            pw.Text('Kasir: ${receipt.cashierName}'),
            if (receipt.pendingSync) pw.Text('Status: Menunggu sinkronisasi'),
            pw.Divider(),
            ...receipt.items.map(
              (item) => pw.Padding(
                padding: const pw.EdgeInsets.symmetric(vertical: 4),
                child: pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    pw.Text('${item.name} x${item.quantity}'),
                    pw.Row(
                      mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                      children: [
                        pw.Text(formatReceiptMoney(item.unitPrice)),
                        pw.Text(formatReceiptMoney(item.total)),
                      ],
                    ),
                  ],
                ),
              ),
            ),
            pw.Divider(),
            _pdfAmount('Total', receipt.total, bold: true),
            _pdfAmount(
              'Metode pembayaran',
              null,
              textValue: receipt.paymentMethod,
            ),
            if (receipt.referenceNumber != null)
              _pdfAmount(
                'Referensi',
                null,
                textValue: receipt.referenceNumber!,
              ),
            _pdfAmount('Dibayar', receipt.paid),
            _pdfAmount('Kembalian', receipt.change),
            pw.SizedBox(height: 24),
            pw.Center(child: pw.Text('Terima kasih')),
          ];
        },
      ),
    );
    return Printing.layoutPdf(
      onLayout: (_) async => document.save(),
      name:
          '${kitchenTicket ? 'Tiket-Dapur' : 'Struk'}-${receipt.invoiceNumber}.pdf',
    );
  }

  static List<pw.Widget> _kitchenPdfContent(ReceiptData ticket) => [
    pw.Center(
      child: pw.Text(
        ticket.outletName,
        style: pw.TextStyle(fontSize: 20, fontWeight: pw.FontWeight.bold),
      ),
    ),
    pw.SizedBox(height: 8),
    pw.Center(
      child: pw.Text(
        'TIKET DAPUR',
        style: pw.TextStyle(fontSize: 16, fontWeight: pw.FontWeight.bold),
      ),
    ),
    pw.SizedBox(height: 16),
    pw.Text(
      'No. transaksi: ${ticket.invoiceNumber}',
      style: pw.TextStyle(fontSize: 14, fontWeight: pw.FontWeight.bold),
    ),
    pw.Text('Waktu: ${ticket.soldAt}'),
    pw.Text('Kasir: ${ticket.cashierName}'),
    if (ticket.pendingSync) pw.Text('Status: Menunggu sinkronisasi'),
    pw.Divider(),
    ...ticket.items.map(
      (item) => pw.Padding(
        padding: const pw.EdgeInsets.symmetric(vertical: 7),
        child: pw.Column(
          crossAxisAlignment: pw.CrossAxisAlignment.start,
          children: [
            pw.Text(
              '${item.name} x${item.quantity}',
              style: pw.TextStyle(fontSize: 15, fontWeight: pw.FontWeight.bold),
            ),
            if (item.note?.trim().isNotEmpty == true)
              pw.Padding(
                padding: const pw.EdgeInsets.only(left: 12, top: 3),
                child: pw.Text('Catatan: ${item.note}'),
              ),
          ],
        ),
      ),
    ),
    pw.Divider(),
  ];

  static pw.Widget _pdfAmount(
    String label,
    int? value, {
    String? textValue,
    bool bold = false,
  }) {
    return pw.Padding(
      padding: const pw.EdgeInsets.symmetric(vertical: 3),
      child: pw.Row(
        mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
        children: [
          pw.Text(label),
          pw.Text(
            textValue ?? formatReceiptMoney(value ?? 0),
            style: bold ? pw.TextStyle(fontWeight: pw.FontWeight.bold) : null,
          ),
        ],
      ),
    );
  }

  static Future<bool> _printBluetooth(
    BuildContext context,
    ReceiptData receipt, {
    required bool kitchenTicket,
  }) async {
    if (Platform.isAndroid) {
      final permission = await Permission.bluetoothConnect.request();
      if (!permission.isGranted) {
        throw StateError('Izin Bluetooth tidak diberikan.');
      }
      if (!await PrintBluetoothThermal.isPermissionBluetoothGranted) {
        throw StateError('Izin Bluetooth belum aktif pada perangkat.');
      }
    }
    if (!await PrintBluetoothThermal.bluetoothEnabled) {
      throw StateError('Aktifkan Bluetooth pada perangkat terlebih dahulu.');
    }

    final devices = await PrintBluetoothThermal.pairedBluetooths;
    if (devices.isEmpty) {
      throw StateError(
        'Tidak ada printer yang dipasangkan. Pasangkan printer di pengaturan Bluetooth Android.',
      );
    }
    if (!context.mounted) return false;
    final selection = await showDialog<_PrinterSelection>(
      context: context,
      builder: (context) => _PrinterPicker(devices: devices),
    );
    if (selection == null) return false;

    final connected = await PrintBluetoothThermal.connect(
      macPrinterAddress: selection.device.macAdress,
    );
    if (!connected) {
      throw StateError('Tidak dapat terhubung ke printer yang dipilih.');
    }
    try {
      final bytes = await _escPosBytes(
        receipt,
        selection.paperSize,
        kitchenTicket: kitchenTicket,
      );
      final printed = await PrintBluetoothThermal.writeBytes(bytes);
      if (!printed) throw StateError('Printer menolak data cetak.');
      return true;
    } finally {
      await PrintBluetoothThermal.disconnect;
    }
  }

  static Future<List<int>> _escPosBytes(
    ReceiptData receipt,
    PaperSize paperSize, {
    required bool kitchenTicket,
  }) async {
    final profile = await CapabilityProfile.load();
    final generator = Generator(paperSize, profile);
    final bytes = <int>[];
    bytes.addAll(generator.reset());
    if (kitchenTicket) {
      bytes.addAll(
        generator.text(
          'TIKET DAPUR',
          styles: const PosStyles(
            align: PosAlign.center,
            bold: true,
            height: PosTextSize.size2,
            width: PosTextSize.size2,
          ),
        ),
      );
      bytes.addAll(
        generator.text(
          receipt.outletName,
          styles: const PosStyles(align: PosAlign.center, bold: true),
        ),
      );
      bytes.addAll(
        generator.text(
          receipt.invoiceNumber,
          styles: const PosStyles(bold: true),
        ),
      );
      bytes.addAll(generator.text('Waktu: ${receipt.soldAt}'));
      bytes.addAll(generator.text('Kasir: ${receipt.cashierName}'));
      if (receipt.pendingSync) {
        bytes.addAll(generator.text('Status: Menunggu sinkronisasi'));
      }
      bytes.addAll(generator.hr());
      for (final item in receipt.items) {
        bytes.addAll(
          generator.text(
            '${item.name} x${item.quantity}',
            styles: const PosStyles(bold: true, height: PosTextSize.size2),
          ),
        );
        if (item.note?.trim().isNotEmpty == true) {
          bytes.addAll(generator.text('Catatan: ${item.note}'));
        }
      }
      bytes.addAll(generator.hr());
      bytes.addAll(generator.feed(3));
      bytes.addAll(generator.cut());
      return bytes;
    }

    bytes.addAll(
      generator.text(
        receipt.outletName,
        styles: const PosStyles(
          align: PosAlign.center,
          bold: true,
          height: PosTextSize.size2,
          width: PosTextSize.size2,
        ),
      ),
    );
    bytes.addAll(
      generator.text(
        'STRUK TRANSAKSI',
        styles: const PosStyles(align: PosAlign.center),
      ),
    );
    bytes.addAll(generator.text('No: ${receipt.invoiceNumber}'));
    bytes.addAll(generator.text('Waktu: ${receipt.soldAt}'));
    bytes.addAll(generator.text('Kasir: ${receipt.cashierName}'));
    if (receipt.pendingSync) {
      bytes.addAll(generator.text('Status: Menunggu sinkronisasi'));
    }
    bytes.addAll(generator.hr());
    for (final item in receipt.items) {
      bytes.addAll(generator.text('${item.name} x${item.quantity}'));
      bytes.addAll(
        generator.row([
          PosColumn(text: formatReceiptMoney(item.unitPrice), width: 6),
          PosColumn(
            text: formatReceiptMoney(item.total),
            width: 6,
            styles: const PosStyles(align: PosAlign.right),
          ),
        ]),
      );
    }
    bytes.addAll(generator.hr());
    bytes.addAll(
      generator.row([
        PosColumn(text: 'Total', width: 6),
        PosColumn(
          text: formatReceiptMoney(receipt.total),
          width: 6,
          styles: const PosStyles(align: PosAlign.right, bold: true),
        ),
      ]),
    );
    bytes.addAll(generator.text('Pembayaran: ${receipt.paymentMethod}'));
    if (receipt.referenceNumber != null) {
      bytes.addAll(generator.text('Referensi: ${receipt.referenceNumber}'));
    }
    bytes.addAll(
      generator.text('Dibayar: ${formatReceiptMoney(receipt.paid)}'),
    );
    bytes.addAll(
      generator.text('Kembalian: ${formatReceiptMoney(receipt.change)}'),
    );
    bytes.addAll(
      generator.text(
        'Terima kasih',
        styles: const PosStyles(align: PosAlign.center),
      ),
    );
    bytes.addAll(generator.feed(3));
    bytes.addAll(generator.cut());
    return bytes;
  }
}

class _PrinterSelection {
  final BluetoothInfo device;
  final PaperSize paperSize;

  const _PrinterSelection(this.device, this.paperSize);
}

class _PrinterPicker extends StatefulWidget {
  final List<BluetoothInfo> devices;

  const _PrinterPicker({required this.devices});

  @override
  State<_PrinterPicker> createState() => _PrinterPickerState();
}

class _PrinterPickerState extends State<_PrinterPicker> {
  PaperSize paperSize = PaperSize.mm58;

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Pilih printer Bluetooth'),
      content: SizedBox(
        width: 420,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            DropdownButtonFormField<PaperSize>(
              initialValue: paperSize,
              decoration: const InputDecoration(labelText: 'Lebar kertas'),
              items: const [
                DropdownMenuItem(value: PaperSize.mm58, child: Text('58 mm')),
                DropdownMenuItem(value: PaperSize.mm80, child: Text('80 mm')),
              ],
              onChanged: (value) {
                if (value != null) setState(() => paperSize = value);
              },
            ),
            const SizedBox(height: 12),
            SizedBox(
              height: 240,
              child: ListView(
                shrinkWrap: true,
                children: [
                  for (final device in widget.devices)
                    ListTile(
                      leading: const Icon(Icons.print_outlined),
                      title: Text(device.name),
                      subtitle: Text(device.macAdress),
                      onTap: () => Navigator.pop(
                        context,
                        _PrinterSelection(device, paperSize),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Batal'),
        ),
      ],
    );
  }
}
