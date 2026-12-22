import 'package:flutter/material.dart';

import 'core/api/api_client.dart';
import 'core/theme/app_theme.dart';
import 'core/widgets/brand_gradient.dart';
import 'features/auth/presentation/pages/login_page.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await ApiClient.initialize();
  runApp(const BlessPosApp());
}

class BlessPosApp extends StatelessWidget {
  const BlessPosApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'Bless POS',
      theme: AppTheme.light,
      builder: (context, child) => BrandAppBackground(
        child: child ?? const SizedBox.shrink(),
      ),
      home: const LoginPage(),
    );
  }
}
