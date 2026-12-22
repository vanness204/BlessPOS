import 'package:flutter/material.dart';
import 'package:mobile_desktop/features/outlets/presentation/pages/outlet_selection_page.dart';
import 'package:mobile_desktop/features/employees/presentation/pages/employee_selection_page.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';
import 'package:mobile_desktop/core/widgets/bless_pos_logo.dart';
import 'package:mobile_desktop/features/auth/presentation/pages/connection_settings_page.dart';

const navy = Color(0xFF142D4E);
const teal = Color(0xFF0D9488);

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final usernameController = TextEditingController();
  final passwordController = TextEditingController();

  bool obscurePassword = true;

  @override
  void dispose() {
    usernameController.dispose();
    passwordController.dispose();
    super.dispose();
  }

  Future<void> login() async {
    final username = usernameController.text.trim();
    final password = passwordController.text;

    if (username.isEmpty || password.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Username/email dan password wajib diisi.'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );

    try {
      final result = await ApiClient.login(
        identifier: username,
        password: password,
      );
      final data = result['data'] as Map<String, dynamic>;
      final user = data['user'] as Map<String, dynamic>;
      final tenant = user['tenant'];
      await ApiClient.saveToken(
        data['token'] as String,
        tenantId: tenant is Map<String, dynamic>
            ? tenant['id']?.toString()
            : null,
      );
    } catch (error) {
      if (mounted) Navigator.pop(context);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error.toString()), backgroundColor: Colors.red),
      );
      return;
    }

    if (!mounted) return;
    Navigator.pop(context);

    final outlet = await Navigator.push<Map<String, String>>(
      context,
      MaterialPageRoute(builder: (context) => const OutletSelectionPage()),
    );

    if (!mounted || outlet == null) return;

    await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => EmployeeSelectionPage(outlet: outlet),
      ),
    );
  }

  Future<void> _openConnectionSettings() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(builder: (_) => const ConnectionSettingsPage()),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: brandCardSurface,
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            final isDesktop = constraints.maxWidth >= 850;

            if (isDesktop) {
              return Row(
                children: [
                  Expanded(flex: 5, child: _buildBrandPanel()),
                  Expanded(flex: 4, child: _buildLoginPanel()),
                ],
              );
            }

            return BrandPageBackground(
              child: Container(
                width: double.infinity,
                constraints: BoxConstraints(minHeight: constraints.maxHeight),
                child: SingleChildScrollView(
                  padding: const EdgeInsets.only(bottom: 24),
                  child: Column(
                    children: [
                      _buildMobileBrand(),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                        child: _buildLoginPanel(isMobile: true),
                      ),
                    ],
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }

  // PANEL BRANDING DESKTOP
  Widget _buildBrandPanel() {
    return Container(
      width: double.infinity,
      height: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 55, vertical: 45),
      decoration: const BoxDecoration(gradient: brandGradient),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _buildLogo(light: true),
          const Spacer(),
          const Text(
            'Kelola Bisnis\nLebih Mudah',
            style: TextStyle(
              color: Colors.white,
              fontSize: 42,
              height: 1.2,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 20),
          const Text(
            'Kasir cepat, laporan akurat,\nbisnis makin berkembang.',
            style: TextStyle(
              color: Color(0xFFDCE7F2),
              fontSize: 18,
              height: 1.6,
            ),
          ),
          const SizedBox(height: 45),
          _benefit(Icons.bolt_rounded, 'Transaksi Cepat'),
          _benefit(Icons.bar_chart_rounded, 'Laporan Lengkap'),
          _benefit(Icons.verified_user_outlined, 'Aman & Terpercaya'),
          const Spacer(),
          const Text(
            'Solusi kasir dan manajemen bisnis modern.',
            style: TextStyle(color: Color(0xFFB9CADB), fontSize: 12),
          ),
        ],
      ),
    );
  }

  // BRANDING MOBILE
  Widget _buildMobileBrand() {
    final isCompact = MediaQuery.sizeOf(context).width < 360;
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 26),
      decoration: const BoxDecoration(
        gradient: brandGradient,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
      ),
      child: Column(
        children: [
          _buildLogo(
            light: true,
            logoSize: isCompact ? 40 : 48,
            spacing: 11,
            titleFontSize: isCompact ? 19 : 22,
            subtitleFontSize: isCompact ? 10 : 11,
          ),
          const SizedBox(height: 21),
          const Text(
            'Kelola Bisnis Lebih Mudah',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: Colors.white,
              fontSize: 23,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 8),
          const Text(
            'Kasir cepat, laporan akurat, bisnis makin berkembang.',
            textAlign: TextAlign.center,
            style: TextStyle(color: Color(0xFFDCE7F2), fontSize: 13),
          ),
        ],
      ),
    );
  }

  // LOGO BLESS POS
  Widget _buildLogo({
    required bool light,
    double logoSize = 55,
    double spacing = 15,
    double titleFontSize = 24,
    double subtitleFontSize = 12,
  }) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        BlessPosLogo(size: logoSize),
        SizedBox(width: spacing),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'BLESS POS',
              style: TextStyle(
                color: light ? Colors.white : navy,
                fontSize: titleFontSize,
                fontWeight: FontWeight.bold,
                letterSpacing: 1,
              ),
            ),
            Text(
              'Modern Point of Sale',
              style: TextStyle(
                color: light ? const Color(0xFFDCE7F2) : Colors.blueGrey,
                fontSize: subtitleFontSize,
              ),
            ),
          ],
        ),
      ],
    );
  }

  // DAFTAR KEUNGGULAN
  Widget _benefit(IconData icon, String label) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 17),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: teal,
              borderRadius: BorderRadius.circular(50),
            ),
            child: Icon(icon, color: Colors.white, size: 23),
          ),
          const SizedBox(width: 16),
          Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 16,
              fontWeight: FontWeight.w500,
            ),
          ),
        ],
      ),
    );
  }

  // PANEL LOGIN
  Widget _buildLoginPanel({bool isMobile = false}) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: isMobile ? brandCardSurface : Colors.white,
        borderRadius: isMobile ? BorderRadius.circular(24) : BorderRadius.zero,
        border: isMobile ? Border.all(color: const Color(0xFFD5E7E4)) : null,
        boxShadow: isMobile
            ? [
                BoxShadow(
                  color: navy.withValues(alpha: 0.08),
                  blurRadius: 28,
                  offset: const Offset(0, 12),
                ),
              ]
            : null,
      ),
      padding: EdgeInsets.symmetric(
        horizontal: isMobile ? 22 : 35,
        vertical: isMobile ? 25 : 35,
      ),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 430),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (!isMobile) ...[
                const Center(child: BlessPosLogo(size: 75)),
                const SizedBox(height: 18),
                const Text(
                  'BLESS POS',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: navy,
                    fontSize: 29,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 5),
                const Text(
                  'Sistem Kasir dan Manajemen Bisnis',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Color(0xFF64748B), fontSize: 13),
                ),
                const SizedBox(height: 42),
              ],
              const Text(
                'Selamat Datang!',
                style: TextStyle(
                  color: navy,
                  fontSize: 27,
                  fontWeight: FontWeight.bold,
                ),
              ),
              SizedBox(height: isMobile ? 6 : 8),
              const Text(
                'Silakan masuk ke akun Bless POS Anda.',
                style: TextStyle(color: Color(0xFF64748B), fontSize: 14),
              ),
              Align(
                alignment: Alignment.centerLeft,
                child: TextButton.icon(
                  onPressed: _openConnectionSettings,
                  icon: const Icon(Icons.wifi_tethering_outlined, size: 18),
                  label: const Text('Atur koneksi server'),
                ),
              ),
              SizedBox(height: isMobile ? 16 : 30),

              _fieldLabel('Username atau Email'),
              const SizedBox(height: 9),
              TextField(
                controller: usernameController,
                keyboardType: TextInputType.text,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.username],
                autocorrect: false,
                enableSuggestions: false,
                decoration: _inputDecoration(
                  'Masukkan username atau email',
                  Icons.person_outline,
                ),
              ),

              SizedBox(height: isMobile ? 18 : 22),

              _fieldLabel('Password'),
              const SizedBox(height: 9),
              TextField(
                controller: passwordController,
                obscureText: obscurePassword,
                autofillHints: const [AutofillHints.password],
                onSubmitted: (_) => login(),
                decoration:
                    _inputDecoration(
                      'Masukkan password',
                      Icons.lock_outline,
                    ).copyWith(
                      suffixIcon: IconButton(
                        tooltip: obscurePassword
                            ? 'Tampilkan password'
                            : 'Sembunyikan password',
                        onPressed: () {
                          setState(() {
                            obscurePassword = !obscurePassword;
                          });
                        },
                        icon: _PasswordBuddyIcon(isVisible: !obscurePassword),
                      ),
                    ),
              ),

              SizedBox(height: isMobile ? 23 : 30),

              BrandGradientButton(
                height: 55,
                borderRadius: 13,
                onPressed: login,
                child: const Text(
                  'Masuk',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 17,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),

              SizedBox(height: isMobile ? 20 : 35),

              const Text(
                'BLESS POS | 2026',
                textAlign: TextAlign.center,
                style: TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _fieldLabel(String label) {
    return Text(
      label,
      style: const TextStyle(
        color: Color(0xFF243B53),
        fontWeight: FontWeight.w600,
        fontSize: 14,
      ),
    );
  }

  InputDecoration _inputDecoration(String hint, IconData icon) {
    return InputDecoration(
      hintText: hint,
      prefixIcon: Icon(icon, color: navy),
      filled: true,
      fillColor: const Color(0xFFB6E7D5),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 17),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD8E0EA)),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD8E0EA)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: teal, width: 1.5),
      ),
    );
  }
}

class _PasswordBuddyIcon extends StatelessWidget {
  const _PasswordBuddyIcon({required this.isVisible});

  final bool isVisible;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 36,
      height: 36,
      child: AnimatedRotation(
        turns: isVisible ? -0.035 : 0.035,
        duration: const Duration(milliseconds: 260),
        curve: Curves.easeOutBack,
        child: Stack(
          alignment: Alignment.center,
          children: [
            Positioned(
              top: 3,
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 240),
                transform: Matrix4.translationValues(0, isVisible ? -2 : 0, 0),
                width: 18,
                height: 19,
                decoration: BoxDecoration(
                  border: Border.all(color: navy, width: 2.4),
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
            ),
            Positioned(
              top: 14,
              child: Container(
                width: 29,
                height: 20,
                decoration: BoxDecoration(
                  color: const Color(0xFF8B5CF6),
                  borderRadius: BorderRadius.circular(7),
                  border: Border.all(color: const Color(0xFF6D48C7), width: 1),
                ),
              ),
            ),
            Positioned(
              top: 19,
              left: 10,
              right: 10,
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [_eye(), _eye()],
              ),
            ),
            Positioned(
              top: 29,
              child: Container(
                width: 6,
                height: 2,
                decoration: BoxDecoration(
                  color: const Color(0xFF312E81),
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _eye() {
    return Container(
      width: 7,
      height: 7,
      decoration: const BoxDecoration(
        color: Colors.white,
        shape: BoxShape.circle,
      ),
      child: AnimatedAlign(
        alignment: isVisible ? Alignment.centerLeft : Alignment.centerRight,
        duration: const Duration(milliseconds: 240),
        curve: Curves.easeInOut,
        child: Container(
          width: 3,
          height: 3,
          decoration: const BoxDecoration(
            color: Color(0xFF312E81),
            shape: BoxShape.circle,
          ),
        ),
      ),
    );
  }
}
