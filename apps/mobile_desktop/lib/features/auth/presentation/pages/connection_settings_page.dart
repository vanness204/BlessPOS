import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/api/api_config.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

class ConnectionSettingsPage extends StatefulWidget {
  const ConnectionSettingsPage({super.key});

  @override
  State<ConnectionSettingsPage> createState() => _ConnectionSettingsPageState();
}

class _ConnectionSettingsPageState extends State<ConnectionSettingsPage> {
  late final TextEditingController _serverController;
  bool _connecting = false;
  bool? _connectionSucceeded;
  String? _message;

  @override
  void initState() {
    super.initState();
    _serverController = TextEditingController(text: ApiClient.baseUrl);
  }

  @override
  void dispose() {
    _serverController.dispose();
    super.dispose();
  }

  Future<void> _connect() async {
    String target;
    try {
      target = ApiConfig.normalizeBaseUrl(_serverController.text);
    } on FormatException catch (error) {
      setState(() {
        _connectionSucceeded = false;
        _message = error.message;
      });
      return;
    }

    setState(() {
      _connecting = true;
      _connectionSucceeded = null;
      _message = 'Memeriksa server...';
    });

    try {
      final connected = await ApiClient.checkConnection(targetBaseUrl: target);
      if (!mounted) return;
      if (!connected) {
        setState(() {
          _connecting = false;
          _connectionSucceeded = false;
          _message = 'Server tidak merespons. Periksa IP, port, Wi-Fi, dan server API.';
        });
        return;
      }

      await ApiClient.saveBaseUrl(target);
      if (!mounted) return;
      setState(() {
        _connecting = false;
        _connectionSucceeded = true;
        _message = 'Terhubung. Alamat server tersimpan di perangkat ini.';
        _serverController.text = target;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _connecting = false;
        _connectionSucceeded = false;
        _message = 'Gagal menyimpan alamat server: $error';
      });
    }
  }

  Future<void> _resetAddress() async {
    try {
      await ApiClient.resetBaseUrl();
      if (!mounted) return;
      setState(() {
        _serverController.text = ApiClient.baseUrl;
        _connectionSucceeded = null;
        _message = 'Alamat bawaan dipulihkan. Tekan Hubungkan untuk menguji.';
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _connectionSucceeded = false;
        _message = 'Gagal memulihkan alamat bawaan: $error';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final messageColor = _connectionSucceeded == true
        ? const Color(0xFFB7F7CC)
        : _connectionSucceeded == false
        ? const Color(0xFFFFC5A1)
        : const Color(0xFFE7FFF3);

    return Scaffold(
      backgroundColor: brandPageSurface,
      appBar: AppBar(
        title: const Text('Koneksi Server'),
        backgroundColor: const Color(0xFF142D4E),
        foregroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
      ),
      body: BrandPageBackground(
        child: SafeArea(
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              const Icon(
                Icons.wifi_tethering_rounded,
                size: 52,
                color: brandCardSurface,
              ),
              const SizedBox(height: 16),
              const Text(
                'Hubungkan HP ke server Bless POS',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Masukkan IP komputer server. HP dan komputer harus memakai '
                'jaringan Wi-Fi yang sama.',
                textAlign: TextAlign.center,
                style: TextStyle(color: Color(0xFFE7FFF3), height: 1.5),
              ),
              const SizedBox(height: 28),
              TextField(
                key: const ValueKey('server-address-field'),
                controller: _serverController,
                keyboardType: TextInputType.url,
                autocorrect: false,
                textInputAction: TextInputAction.done,
                onSubmitted: (_) => _connecting ? null : _connect(),
                decoration: const InputDecoration(
                  labelText: 'IP atau alamat server',
                  hintText: '192.168.1.20',
                  prefixIcon: Icon(Icons.dns_outlined),
                  filled: true,
                  fillColor: brandCardSurface,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.all(Radius.circular(14)),
                  ),
                  helperText:
                      'Port default 8010. Bisa juga isi IP:port atau URL '
                      'lengkap HTTPS.',
                ),
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: _connecting ? null : _connect,
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF167F91),
                  foregroundColor: Colors.white,
                ),
                icon: _connecting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.link),
                label: Text(_connecting ? 'Memeriksa...' : 'Hubungkan'),
              ),
              if (_message != null) ...[
                const SizedBox(height: 14),
                Text(
                  _message!,
                  textAlign: TextAlign.center,
                  style: TextStyle(color: messageColor),
                ),
              ],
              const SizedBox(height: 8),
              TextButton(
                onPressed: _connecting ? null : _resetAddress,
                style: TextButton.styleFrom(
                  foregroundColor: const Color(0xFFE7FFF3),
                ),
                child: const Text('Pulihkan alamat bawaan'),
              ),
              const SizedBox(height: 12),
              const Text(
                'Untuk IP lokal, jalankan API di komputer dengan host 0.0.0.0 '
                'dan izinkan port API di firewall. HTTP hanya didukung pada '
                'build debug; gunakan HTTPS untuk aplikasi rilis.',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Color(0xFFE7FFF3),
                  fontSize: 12,
                  height: 1.5,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
