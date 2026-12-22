import 'package:material_ui/material_ui.dart';

const LinearGradient brandGradient = LinearGradient(
  colors: [Color(0xFF142D4E), Color(0xFF167F91), Color(0xFF0D9488)],
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
);

const Color brandCardSurface = Color(0xFFC2EFDD);
const Color brandKeySurface = Color(0xFFA8DFC9);
const Color brandPageSurface = Color(0xFF142D4E);
const Color brandPinCardSurface = Color(0xFF8FDEB5);

const LinearGradient brandPageGradient = brandGradient;

const LinearGradient brandAppGradient = LinearGradient(
  colors: [Color(0xFF8FD8BB), Color(0xFFB8E8D6), Color(0xFF9FD9E3)],
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
);

class BrandAppBackground extends StatelessWidget {
  final Widget child;

  const BrandAppBackground({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        const DecoratedBox(
          decoration: BoxDecoration(gradient: brandAppGradient),
        ),
        const Positioned.fill(child: BrandSparkleOverlay()),
        child,
      ],
    );
  }
}

class BrandPageBackground extends StatelessWidget {
  final Widget child;

  const BrandPageBackground({super.key, required this.child});

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        const DecoratedBox(
          decoration: BoxDecoration(gradient: brandPageGradient),
        ),
        const Positioned.fill(child: BrandSparkleOverlay()),
        child,
      ],
    );
  }
}

class BrandSparkleOverlay extends StatelessWidget {
  const BrandSparkleOverlay({super.key});

  @override
  Widget build(BuildContext context) {
    return const IgnorePointer(
      child: CustomPaint(painter: _BrandSparklePainter()),
    );
  }
}

class _BrandSparklePainter extends CustomPainter {
  const _BrandSparklePainter();

  static const _positions = [
    Offset(0.018, 0.08),
    Offset(0.982, 0.12),
    Offset(0.018, 0.31),
    Offset(0.982, 0.38),
    Offset(0.018, 0.66),
    Offset(0.982, 0.72),
    Offset(0.12, 0.985),
    Offset(0.88, 0.985),
  ];

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = Colors.white.withValues(alpha: 0.42)
      ..strokeWidth = 1.2
      ..strokeCap = StrokeCap.round;

    for (var index = 0; index < _positions.length; index++) {
      final position = _positions[index];
      final center = Offset(
        size.width * position.dx,
        size.height * position.dy,
      );
      final radius = index.isEven ? 3.2 : 2.2;
      canvas.drawLine(
        Offset(center.dx - radius, center.dy),
        Offset(center.dx + radius, center.dy),
        paint,
      );
      canvas.drawLine(
        Offset(center.dx, center.dy - radius),
        Offset(center.dx, center.dy + radius),
        paint,
      );
      canvas.drawCircle(center, 1.2, paint);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class BrandGradientHeader extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;

  const BrandGradientHeader({
    super.key,
    required this.icon,
    required this.title,
    required this.subtitle,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: brandGradient,
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF142D4E).withValues(alpha: 0.18),
            blurRadius: 22,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 54,
            height: 54,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(16),
            ),
            child: Icon(icon, color: Colors.white, size: 29),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 23,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  subtitle,
                  style: const TextStyle(
                    color: Color(0xFFE2F4F4),
                    fontSize: 13,
                    height: 1.35,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class BrandGradientButton extends StatelessWidget {
  final VoidCallback? onPressed;
  final Widget child;
  final double height;
  final double borderRadius;

  const BrandGradientButton({
    super.key,
    required this.onPressed,
    required this.child,
    this.height = 54,
    this.borderRadius = 14,
  });

  @override
  Widget build(BuildContext context) {
    final enabled = onPressed != null;
    return Container(
      height: height,
      decoration: BoxDecoration(
        gradient: enabled ? brandGradient : null,
        color: enabled ? null : const Color(0xFFE2E8F0),
        borderRadius: BorderRadius.circular(borderRadius),
        boxShadow: enabled
            ? [
                BoxShadow(
                  color: const Color(0xFF0D9488).withValues(alpha: 0.22),
                  blurRadius: 14,
                  offset: const Offset(0, 6),
                ),
              ]
            : null,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(borderRadius),
          child: Center(child: child),
        ),
      ),
    );
  }
}
