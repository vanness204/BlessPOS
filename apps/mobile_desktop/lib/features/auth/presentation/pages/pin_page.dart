import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';
import 'package:mobile_desktop/features/dashboard/presentation/pages/main_navigation_page.dart';

const Color pinNavy = Color(0xFF142D4E);
const Color pinTeal = Color(0xFF0D9488);
const Color pinBg = Color(0xFFF4F7FA);

class PinPage extends StatefulWidget {
  final Map<String, String> outlet;
  final Map<String, String> employee;

  const PinPage({
    super.key,
    required this.outlet,
    required this.employee,
  });

  @override
  State<PinPage> createState() => _PinPageState();
}

class _PinPageState extends State<PinPage> {
  String pin = '';
  bool verifying = false;

  void addDigit(String digit) {
    if (pin.length >= 6) return;

    setState(() {
      pin += digit;
    });
  }

  void removeDigit() {
    if (pin.isEmpty) return;

    setState(() {
      pin = pin.substring(0, pin.length - 1);
    });
  }

  Future<void> verifyPin() async {
    if (pin.length != 6) return;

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

  Widget buildPinKey(String value) {
    if (value.isEmpty) return const SizedBox.shrink();

    final isBackspace = value == 'backspace';

    return InkWell(
      onTap: isBackspace ? removeDigit : () => addDigit(value),
      borderRadius: BorderRadius.circular(50),
      child: Container(
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            colors: [Colors.white, Color(0xFFF0F7F8)],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          shape: BoxShape.circle,
          border: Border.all(color: const Color(0xFFDCE8EC)),
          boxShadow: [
            BoxShadow(
              color: pinNavy.withValues(alpha: 0.06),
              blurRadius: 12,
              offset: const Offset(0, 5),
            ),
          ],
        ),
        child: Center(
          child: isBackspace
              ? const Icon(Icons.backspace_outlined, color: pinNavy)
              : Text(
                  value,
                  style: const TextStyle(
                    fontSize: 25,
                    fontWeight: FontWeight.w600,
                    color: pinNavy,
                  ),
                ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final keys = [
      '1', '2', '3',
      '4', '5', '6',
      '7', '8', '9',
      '', '0', 'backspace',
    ];

    return Scaffold(
      backgroundColor: pinBg,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        flexibleSpace: Container(
          decoration: const BoxDecoration(gradient: brandGradient),
        ),
        foregroundColor: Colors.white,
        elevation: 0,
        title: const Text(
          'PIN Karyawan',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 28),
              child: Column(
                children: [
                  const SizedBox(height: 16),
                  BrandGradientHeader(
                    icon: Icons.person_rounded,
                    title: widget.employee['name'] ?? '',
                    subtitle:
                        '${widget.employee['position']} • ${widget.outlet['name']}',
                  ),
                  const SizedBox(height: 24),
                  const Text(
                    'Masukkan PIN 6 Digit',
                    style: TextStyle(
                      color: pinNavy,
                      fontSize: 16,
                      fontWeight: FontWeight.w600,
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
                        margin: const EdgeInsets.symmetric(horizontal: 10),
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: filled ? pinTeal : Colors.transparent,
                          border: Border.all(
                            color: filled ? pinTeal : Colors.grey.shade400,
                            width: 1.5,
                          ),
                        ),
                      );
                    }),
                  ),
                  const SizedBox(height: 28),
                  Expanded(
                    child: GridView.builder(
                      itemCount: keys.length,
                      physics: const NeverScrollableScrollPhysics(),
                      gridDelegate:
                          const SliverGridDelegateWithFixedCrossAxisCount(
                        crossAxisCount: 3,
                        mainAxisSpacing: 12,
                        crossAxisSpacing: 22,
                        childAspectRatio: 1.45,
                      ),
                      itemBuilder: (context, index) {
                        return buildPinKey(keys[index]);
                      },
                    ),
                  ),
                  const SizedBox(height: 12),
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
                  const SizedBox(height: 20),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

