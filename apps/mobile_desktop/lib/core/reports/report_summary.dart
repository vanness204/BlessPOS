class ReportSummary {
  final int grossSales;
  final int transactionCount;
  final int discounts;
  final List<DailyReport> days;

  const ReportSummary({
    required this.grossSales,
    required this.transactionCount,
    required this.discounts,
    required this.days,
  });

  int get averageTransaction =>
      transactionCount == 0 ? 0 : (grossSales / transactionCount).round();

  DailyReport? get bestSalesDay {
    if (days.isEmpty) return null;
    return days.reduce((best, row) => row.sales > best.sales ? row : best);
  }

  String toCsv({Object? from, Object? to}) {
    final csv = StringBuffer()
      ..writeln('Kategori,Nilai')
      ..writeln('Mulai,${_csvValue(from)}')
      ..writeln('Sampai,${_csvValue(to)}')
      ..writeln('Total Penjualan,${_csvValue(grossSales)}')
      ..writeln('Jumlah Transaksi,${_csvValue(transactionCount)}')
      ..writeln('Rata-rata per Transaksi,${_csvValue(averageTransaction)}')
      ..writeln('Diskon,${_csvValue(discounts)}')
      ..writeln()
      ..writeln(
        'Tanggal,Jumlah Transaksi,Penjualan,Rata-rata per Transaksi',
      );
    for (final day in days) {
      csv.writeln(
        '${_csvValue(day.date)},'
        '${_csvValue(day.transactions)},'
        '${_csvValue(day.sales)},'
        '${_csvValue(day.averageTransaction)}',
      );
    }
    return csv.toString();
  }

  static String _csvValue(Object? value) =>
      '"${(value?.toString() ?? '').replaceAll('"', '""')}"';

  factory ReportSummary.fromApi(
    Map<String, dynamic> data,
    List<Map<String, dynamic>> dailyRows,
  ) {
    final days = dailyRows
        .map(
          (row) => DailyReport(
            date: row['date']?.toString() ?? '-',
            transactions: (row['transactions'] as num? ?? 0).round(),
            sales: (row['sales'] as num? ?? 0).round(),
          ),
        )
        .toList();
    final salesFromDays = days.fold<int>(0, (total, row) => total + row.sales);
    final transactionsFromDays = days.fold<int>(
      0,
      (total, row) => total + row.transactions,
    );
    return ReportSummary(
      grossSales: (data['gross_sales'] as num?)?.round() ?? salesFromDays,
      transactionCount:
          (data['transaction_count'] as num?)?.round() ?? transactionsFromDays,
      discounts: (data['discounts'] as num? ?? 0).round(),
      days: days,
    );
  }
}

class DailyReport {
  final String date;
  final int transactions;
  final int sales;

  const DailyReport({
    required this.date,
    required this.transactions,
    required this.sales,
  });

  int get averageTransaction =>
      transactions == 0 ? 0 : (sales / transactions).round();
}
