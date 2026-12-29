import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'core/theme.dart';
import 'features/auth/splash_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(
    const SystemUiOverlayStyle(
      statusBarColor: ShmsColors.navy,
      statusBarIconBrightness: Brightness.light,
    ),
  );
  runApp(const PimifoShmsApp());
}

class PimifoShmsApp extends StatelessWidget {
  const PimifoShmsApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'PIMIFO SHMS',
      debugShowCheckedModeBanner: false,
      theme: ShmsTheme.build(),
      home: const SplashScreen(),
    );
  }
}
