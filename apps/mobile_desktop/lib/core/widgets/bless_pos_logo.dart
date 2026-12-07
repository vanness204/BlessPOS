import 'package:flutter/widgets.dart';

class BlessPosLogo extends StatelessWidget {
  final double size;
  final BoxFit fit;

  const BlessPosLogo({
    super.key,
    this.size = 55,
    this.fit = BoxFit.contain,
  });

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      'assets/blesspos-logo.png',
      width: size,
      height: size,
      fit: fit,
    );
  }
}
