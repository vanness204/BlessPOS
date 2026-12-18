import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/reports/report_summary.dart';

void main() {
  test('report summary derives average, peak day and daily trends', () {
    final summary = ReportSummary.fromApi(
      {'gross_sales': 90000, 'transaction_count': 3, 'discounts': 5000},
      [
        {'date': '2026-12-01', 'transactions': 1, 'sales': 20000},
        {'date': '2026-12-02', 'transactions': 2, 'sales': 70000},
      ],
    );

    expect(summary.averageTransaction, 30000);
    expect(summary.discounts, 5000);
    expect(summary.bestSalesDay?.date, '2026-12-02');
    expect(summary.days.last.averageTransaction, 35000);
    final csv = summary.toCsv(from: '2026-12-01', to: '2026 "12"');
    expect(csv, contains('Sampai,"2026 ""12"""'));
    expect(csv, contains('Rata-rata per Transaksi,"30000"'));
    expect(
      csv,
      contains('Tanggal,Jumlah Transaksi,Penjualan,Rata-rata per Transaksi'),
    );
  });

  test('report falls back to daily totals when summary totals are absent', () {
    final summary = ReportSummary.fromApi({}, [
      {'date': '2026-12-01', 'transactions': 2, 'sales': 40000},
    ]);

    expect(summary.grossSales, 40000);
    expect(summary.transactionCount, 2);
    expect(summary.averageTransaction, 20000);
  });

  test('report parses numeric values serialized as database strings', () {
    final summary = ReportSummary.fromApi(
      {
        'gross_sales': '90000.00',
        'transaction_count': '3',
        'discounts': '5000.00',
      },
      [
        {'date': '2026-12-01', 'transactions': '1', 'sales': '20000.00'},
        {'date': '2026-12-02', 'transactions': '2', 'sales': '70000.00'},
      ],
    );

    expect(summary.grossSales, 90000);
    expect(summary.transactionCount, 3);
    expect(summary.discounts, 5000);
    expect(summary.days.last.sales, 70000);
  });
}
