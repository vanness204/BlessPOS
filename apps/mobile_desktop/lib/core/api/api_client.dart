import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:mobile_desktop/core/api/api_config.dart';
import 'package:mobile_desktop/core/offline/pending_sale_store.dart';
import 'package:mobile_desktop/core/offline/pending_sale_synchronizer.dart';
import 'package:mobile_desktop/core/utils/api_number.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiException implements Exception {
  final String message;
  final int statusCode;

  const ApiException(this.message, this.statusCode);

  @override
  String toString() => message;
}

class ApiClient {
  static const String _tokenKey = 'blesspos_token';
  static const String _tenantIdKey = 'blesspos_tenant_id';
  static const String _baseUrlKey = 'blesspos_api_base_url';
  static const Duration _requestTimeout = Duration(seconds: 20);
  static const Duration _connectionTimeout = Duration(seconds: 6);
  static final PendingSaleStore _pendingSales = PendingSaleStore();
  static Future<PendingSalesSyncResult>? _syncInProgress;
  static String _baseUrl = ApiConfig.defaultBaseUrl;

  static String get baseUrl => _baseUrl;

  static Future<void> initialize() async {
    final preferences = await SharedPreferences.getInstance();
    final savedBaseUrl = preferences.getString(_baseUrlKey);
    final configured = ApiConfig.overrideBaseUrl.trim();
    _baseUrl = savedBaseUrl != null && savedBaseUrl.isNotEmpty
        ? ApiConfig.normalizeBaseUrl(savedBaseUrl)
        : configured.isNotEmpty
        ? ApiConfig.normalizeBaseUrl(configured)
        : ApiConfig.defaultBaseUrl;
  }

  static Future<void> saveBaseUrl(String value) async {
    final normalized = ApiConfig.normalizeBaseUrl(value);
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_baseUrlKey, normalized);
    _baseUrl = normalized;
  }

  static Future<void> resetBaseUrl() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_baseUrlKey);
    final configured = ApiConfig.overrideBaseUrl.trim();
    _baseUrl = configured.isNotEmpty
        ? ApiConfig.normalizeBaseUrl(configured)
        : ApiConfig.defaultBaseUrl;
  }

  static Future<String?> token() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getString(_tokenKey);
  }

  static Future<void> saveToken(String token, {String? tenantId}) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_tokenKey, token);
    if (tenantId == null || tenantId.isEmpty) {
      await preferences.remove(_tenantIdKey);
    } else {
      await preferences.setString(_tenantIdKey, tenantId);
    }
  }

  static Future<void> saveSelectedTenant(String tenantId) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_tenantIdKey, tenantId);
  }

  static Future<void> clearSession() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.remove(_tokenKey);
    await preferences.remove(_tenantIdKey);
  }

  static Future<Map<String, dynamic>> login({
    required String identifier,
    required String password,
  }) async {
    return post('/login', {
      'identifier': identifier,
      'password': password,
    }, authenticated: false);
  }

  static Future<Map<String, dynamic>> get(String path) async {
    final tenantId = await _storedTenantId();
    try {
      final response = await http
          .get(Uri.parse('$baseUrl$path'), headers: await _headers())
          .timeout(_requestTimeout);
      final body = await _decode(response);
      if (tenantId != null && _isCacheableGet(path)) {
        final preferences = await SharedPreferences.getInstance();
        await preferences.setString(
          _cacheKey(tenantId, path),
          jsonEncode(body),
        );
      }
      return body;
    } on SocketException catch (error, stackTrace) {
      return _cachedOrRethrow(path, tenantId, error, stackTrace);
    } on TimeoutException catch (error, stackTrace) {
      return _cachedOrRethrow(path, tenantId, error, stackTrace);
    } on http.ClientException catch (error, stackTrace) {
      return _cachedOrRethrow(path, tenantId, error, stackTrace);
    }
  }

  static Future<bool> checkConnection({String? targetBaseUrl}) async {
    try {
      final response = await http
          .get(
            Uri.parse('${targetBaseUrl ?? baseUrl}/health'),
            headers: const {'Accept': 'application/json'},
          )
          .timeout(_connectionTimeout);
      return response.statusCode >= 200 && response.statusCode < 300;
    } on SocketException {
      return false;
    } on TimeoutException {
      return false;
    } on http.ClientException {
      return false;
    }
  }

  static Future<Map<String, dynamic>> post(
    String path,
    Map<String, dynamic> body, {
    bool authenticated = true,
  }) async {
    final response = await http
        .post(
          Uri.parse('$baseUrl$path'),
          headers: await _headers(authenticated: authenticated),
          body: jsonEncode(body),
        )
        .timeout(_requestTimeout);
    return _decode(response);
  }

  static Future<Map<String, dynamic>> updateProfile({
    required String name,
    required String email,
    required String phone,
    String? avatarPath,
    bool removeAvatar = false,
  }) async {
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('$baseUrl/user/profile'),
    );
    final requestHeaders = await _headers();
    requestHeaders.remove('Content-Type');
    request.headers.addAll(requestHeaders);
    request.fields.addAll({
      'name': name,
      'email': email,
      'phone': phone,
      'remove_avatar': removeAvatar ? '1' : '0',
    });
    if (avatarPath != null) {
      request.files.add(
        await http.MultipartFile.fromPath('avatar', avatarPath),
      );
    }

    final streamedResponse = await request.send().timeout(_requestTimeout);
    final response = await http.Response.fromStream(streamedResponse)
        .timeout(_requestTimeout);
    return _decode(response);
  }

  static Future<bool> submitSale(Map<String, dynamic> payload) async {
    return await submitSaleWithResponse(payload) != null;
  }

  static Future<Map<String, dynamic>?> submitSaleWithResponse(
    Map<String, dynamic> payload,
  ) async {
    try {
      return await post('/sales', payload);
    } on SocketException {
      await _enqueueAfterConnectionFailure(payload);
      return null;
    } on TimeoutException {
      await _enqueueAfterConnectionFailure(payload);
      return null;
    } on http.ClientException {
      await _enqueueAfterConnectionFailure(payload);
      return null;
    }
  }

  static Future<bool> _enqueueAfterConnectionFailure(
    Map<String, dynamic> payload,
  ) async {
    final tenantId = await _storedTenantId();
    if (tenantId == null) {
      throw const ApiException(
        'Sesi tenant tidak ditemukan; transaksi tidak dapat disimpan offline.',
        0,
      );
    }
    await _pendingSales.enqueue(payload, tenantId: tenantId);
    return false;
  }

  static Future<PendingSalesSyncResult> syncPendingSales() {
    final activeSync = _syncInProgress;
    if (activeSync != null) return activeSync;
    final sync = _syncPendingSales();
    _syncInProgress = sync;
    return sync.whenComplete(() {
      _syncInProgress = null;
    });
  }

  static Future<PendingSalesSyncResult> _syncPendingSales() async {
    final tenantId = await _storedTenantId();
    if (tenantId == null) {
      return const PendingSalesSyncResult(syncedCount: 0, pendingCount: 0);
    }
    return PendingSaleSynchronizer(
      store: _pendingSales,
      submit: (payload) async {
        await post('/sales', payload);
      },
    ).synchronize(tenantId: tenantId);
  }

  static Future<Map<int, int>> pendingSaleQuantitiesForOutlet(
    int outletId,
  ) async {
    final tenantId = await _storedTenantId();
    if (tenantId == null) return {};
    return _pendingSales.pendingQuantitiesByProductForOutlet(
      tenantId: tenantId,
      outletId: outletId,
    );
  }

  static Future<int> pendingSalesCount() async {
    final tenantId = await _storedTenantId();
    if (tenantId == null) return 0;
    return _pendingSales.count(tenantId: tenantId);
  }

  static Future<Map<String, dynamic>> patch(
    String path,
    Map<String, dynamic> body,
  ) async {
    final response = await http
        .patch(
          Uri.parse('$baseUrl$path'),
          headers: await _headers(),
          body: jsonEncode(body),
        )
        .timeout(_requestTimeout);
    return _decode(response);
  }

  static String _cacheKey(String tenantId, String path) =>
      'blesspos_api_cache_${tenantId}_${Uri.encodeComponent(path)}';

  static bool _isCacheableGet(String path) {
    final normalizedPath = path.split('?').first;
    return normalizedPath == '/dashboard' ||
        normalizedPath == '/products' ||
        RegExp(r'^/outlets/\d+/products$').hasMatch(normalizedPath);
  }

  static Future<Map<String, dynamic>> _cachedOrRethrow(
    String path,
    String? tenantId,
    Object error,
    StackTrace stackTrace,
  ) async {
    if (tenantId == null || !_isCacheableGet(path)) {
      Error.throwWithStackTrace(error, stackTrace);
    }
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString(_cacheKey(tenantId, path));
    if (raw == null) Error.throwWithStackTrace(error, stackTrace);

    final decoded = jsonDecode(raw);
    if (decoded is! Map<String, dynamic>) {
      throw const FormatException('Cache API tidak valid.');
    }
    final cached = Map<String, dynamic>.from(decoded)
      ..['_offline_cache'] = true;
    if (_isProductList(path) && cached['data'] is List<dynamic>) {
      final outletId = _outletIdFromPath(path);
      final quantities = outletId == null
          ? await _pendingSales.pendingQuantitiesByProduct(tenantId: tenantId)
          : await _pendingSales.pendingQuantitiesByProductForOutlet(
              tenantId: tenantId,
              outletId: outletId,
            );
      cached['data'] = (cached['data'] as List<dynamic>).map((row) {
        if (row is! Map<String, dynamic>) return row;
        final product = Map<String, dynamic>.from(row);
        final productId = int.tryParse(
          product['variant_id']?.toString() ?? product['id']?.toString() ?? '',
        );
        final reserved = productId == null ? 0 : quantities[productId] ?? 0;
        if (reserved > 0) {
          final stock = apiNumber(product['stock']).floor();
          product['stock'] = (stock - reserved).clamp(0, stock);
        }
        return product;
      }).toList();
    }
    return cached;
  }

  static Future<String?> _storedTenantId() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getString(_tenantIdKey);
  }

  static bool _isProductList(String path) {
    final normalizedPath = path.split('?').first;
    return normalizedPath == '/products' ||
        RegExp(r'^/outlets/\d+/products$').hasMatch(normalizedPath);
  }

  static int? _outletIdFromPath(String path) {
    final match = RegExp(r'^/outlets/(\d+)/products(?:\?|$)').firstMatch(path);
    return match == null ? null : int.tryParse(match.group(1)!);
  }

  static Future<Map<String, String>> _headers({
    bool authenticated = true,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };
    if (authenticated) {
      final currentToken = await token();
      if (currentToken != null && currentToken.isNotEmpty) {
        headers['Authorization'] = 'Bearer $currentToken';
      }
      final tenantId = await _storedTenantId();
      if (tenantId != null && tenantId.isNotEmpty) {
        headers['X-Tenant-ID'] = tenantId;
      }
    }
    return headers;
  }

  static Future<Map<String, dynamic>> _decode(http.Response response) async {
    final decoded = jsonDecode(response.body);
    final body = decoded is Map<String, dynamic>
        ? decoded
        : <String, dynamic>{'data': decoded};

    if (response.statusCode < 200 || response.statusCode >= 300) {
      final errors = body['errors'];
      final errorValues = errors is Map<String, dynamic>
          ? errors.values
          : const [];
      final firstError = errorValues.isEmpty ? null : errorValues.first;
      final message =
          body['message']?.toString() ??
          firstError?.toString() ??
          'Permintaan gagal.';
      throw ApiException(message, response.statusCode);
    }
    return body;
  }
}
