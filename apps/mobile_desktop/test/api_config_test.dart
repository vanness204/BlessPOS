import 'package:flutter_test/flutter_test.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/api/api_config.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  test('normalizes a phone-entered IP and port to the API base path', () {
    expect(
      ApiConfig.normalizeBaseUrl(' 192.168.1.20:8010/ '),
      'http://192.168.1.20:8010/api/v1',
    );
  });

  test('uses the local API port when only an IP is entered', () {
    expect(
      ApiConfig.normalizeBaseUrl('192.168.1.20'),
      'http://192.168.1.20:8010/api/v1',
    );
  });

  test('keeps a full HTTPS API address', () {
    expect(
      ApiConfig.normalizeBaseUrl('https://pos.example.com/api/v1/'),
      'https://pos.example.com/api/v1',
    );
  });

  test('rejects unsupported schemes and query parameters', () {
    expect(
      () => ApiConfig.normalizeBaseUrl('ftp://192.168.1.20:8010'),
      throwsFormatException,
    );
    expect(
      () => ApiConfig.normalizeBaseUrl('192.168.1.20:8010?token=secret'),
      throwsFormatException,
    );
  });

  test('persists and restores the selected server address', () async {
    SharedPreferences.setMockInitialValues({});
    await ApiClient.initialize();
    await ApiClient.saveBaseUrl('192.168.1.25:8010');

    await ApiClient.initialize();
    expect(ApiClient.baseUrl, 'http://192.168.1.25:8010/api/v1');

    await ApiClient.resetBaseUrl();
    expect(ApiClient.baseUrl, ApiConfig.defaultBaseUrl);
  });
}
