import 'package:material_ui/material_ui.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

class CashierLockPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;
  final String? profileName;
  final String? avatarUrl;

  const CashierLockPage({
    super.key,
    required this.outlet,
    required this.employee,
    required this.profileName,
    required this.avatarUrl,
  });

  @override
  State<CashierLockPage> createState() => _CashierLockPageState();
}

class _CashierLockPageState extends State<CashierLockPage> {
  String _pin = '';
  String? _error;
  bool _verifying = false;
  bool _unlocked = false;

  void _addDigit(String digit) {
    if (_verifying || _pin.length == 6) return;
    setState(() {
      _pin += digit;
      _error = null;
    });
  }

  void _removeDigit() {
    if (_verifying || _pin.isEmpty) return;
    setState(() {
      _pin = _pin.substring(0, _pin.length - 1);
      _error = null;
    });
  }

  Future<void> _unlock() async {
    if (_pin.length != 6 || _verifying) return;
    setState(() {
      _verifying = true;
      _error = null;
    });
    try {
      final outletId = widget.outlet['id'] ?? '0';
      final employeeId = widget.employee['id'] ?? '0';
      await ApiClient.post(
        '/outlets/$outletId/employees/$employeeId/verify-pin',
        {'pin': _pin},
      );
      if (!mounted) return;
      setState(() => _unlocked = true);
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) Navigator.of(context).pop();
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _pin = '';
        _verifying = false;
        _error = error.toString();
      });
    }
  }

  String get _displayName {
    final name = widget.profileName?.trim();
    if (name != null && name.isNotEmpty) return name;
    return widget.employee['name'] ?? 'Kasir';
  }

  Widget _buildAvatarFallback() {
    final name = _displayName.trim();
    return Text(
      name.isEmpty ? 'K' : name.substring(0, 1).toUpperCase(),
      style: const TextStyle(
        color: Color(0xFF142D4E),
        fontWeight: FontWeight.w800,
        fontSize: 36,
      ),
    );
  }

  Widget _buildKey(String value) {
    if (value.isEmpty) return const SizedBox.shrink();
    final isBackspace = value == 'backspace';
    final key = Material(
      color: brandKeySurface,
      shape: const CircleBorder(),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: isBackspace ? _removeDigit : () => _addDigit(value),
        child: Center(
          child: isBackspace
              ? const Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      Icons.backspace_outlined,
                      color: Color(0xFF142D4E),
                      size: 20,
                    ),
                    SizedBox(height: 2),
                    Text(
                      'Hapus',
                      style: TextStyle(
                        color: Color(0xFF142D4E),
                        fontSize: 10,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                )
              : Text(
                  value,
                  style: const TextStyle(
                    color: Color(0xFF142D4E),
                    fontSize: 23,
                    fontWeight: FontWeight.w700,
                  ),
                ),
        ),
      ),
    );
    return isBackspace
        ? Tooltip(message: 'Hapus digit terakhir', child: key)
        : key;
  }

  @override
  Widget build(BuildContext context) {
    final keys = [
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
    final enteredName = widget.employee['name'] ?? 'Kasir';

    return PopScope(
      canPop: _unlocked,
      child: Scaffold(
        body: Container(
          width: double.infinity,
          height: double.infinity,
          decoration: const BoxDecoration(gradient: brandGradient),
          child: Stack(
            children: [
              const Positioned.fill(child: BrandSparkleOverlay()),
              Positioned(top: -90, right: -70, child: _backgroundOrb(230)),
              Positioned(bottom: -100, left: -60, child: _backgroundOrb(260)),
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
                            Stack(
                              clipBehavior: Clip.none,
                              children: [
                                Container(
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
                                      child:
                                          widget.avatarUrl == null ||
                                              widget.avatarUrl!.isEmpty
                                          ? Center(
                                              child: _buildAvatarFallback(),
                                            )
                                          : Image.network(
                                              widget.avatarUrl!,
                                              fit: BoxFit.cover,
                                              errorBuilder: (_, _, _) => Center(
                                                child: _buildAvatarFallback(),
                                              ),
                                            ),
                                    ),
                                  ),
                                ),
                                Positioned(
                                  right: -2,
                                  bottom: -2,
                                  child: Container(
                                    width: 34,
                                    height: 34,
                                    decoration: BoxDecoration(
                                      color: const Color(0xFF142D4E),
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: Colors.white,
                                        width: 3,
                                      ),
                                    ),
                                    child: const Icon(
                                      Icons.lock_rounded,
                                      color: Colors.white,
                                      size: 16,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 17),
                            const Text(
                              'Layar Terkunci',
                              style: TextStyle(
                                color: Color(0xFF142D4E),
                                fontWeight: FontWeight.w900,
                                fontSize: 23,
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              '$enteredName • ${widget.outlet['name'] ?? 'Outlet'}',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 13,
                              ),
                            ),
                            const SizedBox(height: 18),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: List.generate(6, (index) {
                                final filled = index < _pin.length;
                                return Container(
                                  width: 12,
                                  height: 12,
                                  margin: const EdgeInsets.symmetric(
                                    horizontal: 8,
                                  ),
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    color: filled
                                        ? const Color(0xFF0D9488)
                                        : Colors.transparent,
                                    border: Border.all(
                                      color: filled
                                          ? const Color(0xFF0D9488)
                                          : const Color(0xFF52776B),
                                      width: 1.5,
                                    ),
                                  ),
                                );
                              }),
                            ),
                            const SizedBox(height: 12),
                            SizedBox(
                              height: 220,
                              child: GridView.builder(
                                itemCount: keys.length,
                                physics: const NeverScrollableScrollPhysics(),
                                gridDelegate:
                                    const SliverGridDelegateWithFixedCrossAxisCount(
                                      crossAxisCount: 3,
                                      mainAxisSpacing: 8,
                                      crossAxisSpacing: 22,
                                      childAspectRatio: 1.3,
                                    ),
                                itemBuilder: (_, index) =>
                                    _buildKey(keys[index]),
                              ),
                            ),
                            if (_error != null) ...[
                              const SizedBox(height: 4),
                              Text(
                                _error!,
                                textAlign: TextAlign.center,
                                style: const TextStyle(
                                  color: Color(0xFFB91C1C),
                                  fontSize: 12,
                                ),
                              ),
                            ],
                            const SizedBox(height: 14),
                            SizedBox(
                              width: double.infinity,
                              height: 50,
                              child: FilledButton.icon(
                                onPressed: _pin.length == 6 && !_verifying
                                    ? _unlock
                                    : null,
                                icon: _verifying
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Icon(Icons.lock_open_rounded),
                                label: Text(
                                  _verifying
                                      ? 'Memeriksa PIN...'
                                      : 'Buka Kunci',
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: const Color(0xFF142D4E),
                                  foregroundColor: Colors.white,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(15),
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
      ),
    );
  }

  Widget _backgroundOrb(double size) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.08),
        shape: BoxShape.circle,
      ),
    );
  }
}
