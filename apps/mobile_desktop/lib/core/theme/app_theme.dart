
import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

class AppTheme {
  static const Color primaryColor = Color(0xFF0D9488);

  static ThemeData get light {
    return ThemeData(
      useMaterial3: true,
      fontFamily: 'Roboto',
      scaffoldBackgroundColor: Colors.transparent,
      colorScheme: ColorScheme.fromSeed(
        seedColor: primaryColor,
      ),
      appBarTheme: const AppBarTheme(
        backgroundColor: brandCardSurface,
        foregroundColor: Color(0xFF142D4E),
        surfaceTintColor: Colors.transparent,
      ),
      navigationBarTheme: const NavigationBarThemeData(
        backgroundColor: brandCardSurface,
        indicatorColor: brandKeySurface,
      ),
    );
  }
}
