class ApiConfig {
  static const String serverHost = '192.168.105.17';
  static const int serverPort = 8010;

  static const String overrideBaseUrl = String.fromEnvironment('API_BASE_URL');
  static const String defaultBaseUrl = 'http://$serverHost:$serverPort/api/v1';

  static String normalizeBaseUrl(String value) {
    final trimmed = value.trim();
    if (trimmed.isEmpty) {
      throw const FormatException('Alamat server wajib diisi.');
    }

    final hasScheme = trimmed.contains('://');
    final withScheme = hasScheme ? trimmed : 'http://$trimmed';
    final uri = Uri.tryParse(withScheme);
    if (uri == null ||
        !uri.hasAuthority ||
        uri.host.isEmpty ||
        !{'http', 'https'}.contains(uri.scheme) ||
        uri.userInfo.isNotEmpty ||
        uri.hasQuery ||
        uri.hasFragment) {
      throw const FormatException(
        'Masukkan IP atau URL server yang valid, tanpa query.',
      );
    }

    final address = hasScheme || RegExp(r':\d+(?:/|$)').hasMatch(trimmed)
        ? uri
        : uri.replace(port: serverPort);
    final path = address.path.replaceFirst(RegExp(r'/+$'), '');
    return address.replace(path: path.isEmpty ? '/api/v1' : path).toString();
  }
}
