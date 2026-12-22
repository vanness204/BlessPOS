import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/main_navigation_page.dart';

const Color pinNavy = Color(0xFF142D4E);
const Color pinTeal = Color(0xFF0D9488);

class PinPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;

  const PinPage({super.key, required this.outlet, required this.employee});

  @override
  State<PinPage> createState() => _PinPageState();
}

class _PinPageState extends State<PinPage> {
  String pin = '';
  bool verifying = false;
  String? profileName;
  String? avatarUrl;
  String? profileLoadError;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    try {
      final response = await ApiClient.get('/user');
      final profile = response['data'];
      if (profile is! Map<String, dynamic>) {
        throw const FormatException('Data profil tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        profileName = profile['name']?.toString();
        avatarUrl = profile['avatar_url']?.toString();
        profileLoadError = null;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() => profileLoadError = error.toString());
    }
  }

  void addDigit(String digit) {
    if (verifying || pin.length >= 6) return;
    setState(() => pin += digit);
  }

  void removeDigit() {
    if (verifying || pin.isEmpty) return;
    setState(() => pin = pin.substring(0, pin.length - 1));
  }

  Future<void> verifyPin() async {
    if (pin.length != 6 || verifying) return;
    setState(() => verifying = true);
    try {
      final outletId = widget.outlet['id'] ?? '0';
      final employeeId = widget.employee['id'] ?? '0';
      await ApiClient.post(
        '/outlets/$outletId/employees/$employeeId/verify-pin',
        {'pin': pin},
      );
    } catch (error) {
      if (!mounted) return;
      setState(() {
        verifying = false;
        pin = '';
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.toString()), backgroundColor: Colors.red),
      );
      return;
    }

    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(
        builder: (context) => MainNavigationPage(
          outlet: widget.outlet,
          employee: widget.employee,
        ),
      ),
      (route) => false,
    );
  }

  String get _displayName {
    final name = profileName?.trim();
    if (name != null && name.isNotEmpty) return name;
    return widget.employee['name'] ?? 'Kasir';
  }

  Widget _avatarFallback() {
    final name = _displayName.trim();
    return Text(
      name.isEmpty ? 'K' : name.substring(0, 1).toUpperCase(),
      style: const TextStyle(
        color: pinNavy,
        fontWeight: FontWeight.w800,
        fontSize: 36,
      ),
    );
  }

  Widget _buildAvatar() {
    final imageUrl = avatarUrl?.trim();
    return Container(
      width: 104,
      height: 104,
      padding: const EdgeInsets.all(4),
      decoration: const BoxDecoration(
        shape: BoxShape.circle,
        gradient: brandGradient,
      ),
      child: ClipOval(
        child: ColoredBox(
          color: brandKeySurface,
          child: imageUrl == null || imageUrl.isEmpty
              ? Center(child: _avatarFallback())
              : Image.network(
                  imageUrl,
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => Center(child: _avatarFallback()),
                ),
        ),
      ),
    );
  }

  Widget _buildPinKey(String value) {
    if (value.isEmpty) return const SizedBox.shrink();
    final isBackspace = value == 'backspace';
    return Material(
      color: brandKeySurface,
      shape: const CircleBorder(),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: verifying
            ? null
            : isBackspace
            ? removeDigit
            : () => addDigit(value),
        child: Center(
          child: isBackspace
              ? const Icon(Icons.backspace_outlined, color: pinNavy, size: 22)
              : Text(
                  value,
                  style: const TextStyle(
                    color: pinNavy,
                    fontSize: 23,
                    fontWeight: FontWeight.w700,
                  ),
                ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    const keys = [
      '1',
      '2',
      '3',
      '4',
      '5',
      '6',
      '7',
      '8',
      '9',
      '',
      '0',
      'backspace',
    ];

    return Scaffold(
      body: Container(
        width: double.infinity,
        height: double.infinity,
        decoration: const BoxDecoration(gradient: brandGradient),
        child: Stack(
          children: [
            const Positioned.fill(child: BrandSparkleOverlay()),
            Positioned(top: -90, right: -70, child: _backgroundOrb(230)),
            Positioned(bottom: -100, left: -60, child: _backgroundOrb(260)),
            Positioned(
              top: 0,
              left: 0,
              child: SafeArea(
                child: IconButton(
                  tooltip: 'Kembali',
                  onPressed: () => Navigator.of(context).maybePop(),
                  icon: const Icon(Icons.arrow_back_rounded),
                  color: Colors.white,
                ),
              ),
            ),
            SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(20),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 390),
                    child: Container(
                      padding: const EdgeInsets.fromLTRB(26, 28, 26, 24),
                      decoration: BoxDecoration(
                        color: brandPinCardSurface,
                        borderRadius: BorderRadius.circular(30),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(0xFF0B1E36)
                                .withValues(alpha: 0.22),
                            blurRadius: 38,
                            offset: const Offset(0, 20),
                          ),
                        ],
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          _buildAvatar(),
                          const SizedBox(height: 14),
                          Text(
                            _displayName,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              color: pinNavy,
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            '${widget.employee['position'] ?? 'Karyawan'} · '
                            '${widget.outlet['name'] ?? 'Outlet'}',
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              color: Color(0xFF365B53),
                              fontSize: 13,
                            ),
                          ),
                          if (profileLoadError != null) ...[
                            const SizedBox(height: 8),
                            Text(
                              'Profil tidak dapat dimuat: $profileLoadError',
                              textAlign: TextAlign.center,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                color: pinNavy,
                                fontSize: 11,
                              ),
                            ),
                          ],
                          const SizedBox(height: 26),
                          const Text(
                            'Masukkan PIN 6 Digit',
                            style: TextStyle(
                              color: pinNavy,
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                          const SizedBox(height: 22),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: List.generate(6, (index) {
                              final filled = index < pin.length;
                              return Container(
                                width: 17,
                                height: 17,
                                margin: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                ),
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: filled ? pinTeal : Colors.transparent,
                                  border: Border.all(
                                    color: filled
                                        ? pinTeal
                                        : const Color(0xFF52776B),
                                    width: 1.5,
                                  ),
                                ),
                              );
                            }),
                          ),
                          const SizedBox(height: 24),
                          GridView.builder(
                            itemCount: keys.length,
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            gridDelegate:
                                const SliverGridDelegateWithFixedCrossAxisCount(
                                  crossAxisCount: 3,
                                  mainAxisSpacing: 12,
                                  crossAxisSpacing: 22,
                                  childAspectRatio: 1.45,
                                ),
                            itemBuilder: (context, index) =>
                                _buildPinKey(keys[index]),
                          ),
                          const SizedBox(height: 18),
                          SizedBox(
                            width: double.infinity,
                            child: BrandGradientButton(
                              height: 52,
                              onPressed: pin.length == 6 && !verifying
                                  ? verifyPin
                                  : null,
                              child: verifying
                                  ? const SizedBox(
                                      height: 20,
                                      width: 20,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : Text(
                                      'Konfirmasi PIN',
                                      style: TextStyle(
                                        color: pin.length == 6
                                            ? Colors.white
                                            : Colors.blueGrey,
                                        fontSize: 15,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

Widget _backgroundOrb(double size) => Container(
  width: size,
  height: size,
  decoration: BoxDecoration(
    shape: BoxShape.circle,
    color: Colors.white.withValues(alpha: 0.10),
  ),
);
