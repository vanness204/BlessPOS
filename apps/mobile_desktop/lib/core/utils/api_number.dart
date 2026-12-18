num apiNumber(Object? value, {num fallback = 0}) {
  if (value == null) return fallback;
  if (value is num) return value;
  if (value is String) {
    final parsed = num.tryParse(value.trim());
    if (parsed != null) return parsed;
  }
  throw FormatException('Nilai angka dari API tidak valid.');
}
