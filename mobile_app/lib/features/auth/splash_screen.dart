import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/security_lock_service.dart';
import '../../core/theme.dart';
import '../shell/main_shell.dart';
import 'login_screen.dart';
import 'security_lock_screen.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _pulseCtrl;
  late final Animation<double> _scaleAnim;

  @override
  void initState() {
    super.initState();
    _pulseCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    )..repeat(reverse: true);
    _scaleAnim = Tween<double>(begin: 0.96, end: 1.04).animate(
      CurvedAnimation(parent: _pulseCtrl, curve: Curves.easeInOut),
    );
    _bootstrap();
  }

  Future<void> _bootstrap() async {
    await ShmsApiClient.instance.init();
    await Future<void>.delayed(const Duration(milliseconds: 900));

    if (ShmsApiClient.instance.hasToken) {
      try {
        final resp = await ShmsApiClient.instance.dio.get('/auth/me');
        final data = resp.data;
        if (data is Map<String, dynamic> && data['ok'] == true && mounted) {
          final user = Map<String, dynamic>.from(data['user'] as Map);
          final lockEnabled = await SecurityLockService.instance.isLockEnabled();
          if (!mounted) return;
          Navigator.of(context).pushReplacement(
            PageRouteBuilder<void>(
              transitionDuration: const Duration(milliseconds: 300),
              pageBuilder: (_, __, ___) => lockEnabled
                  ? SecurityLockScreen(user: user)
                  : MainShell(user: user),
              transitionsBuilder: (_, anim, __, child) =>
                  FadeTransition(opacity: anim, child: child),
            ),
          );
          return;
        }
      } catch (_) {
        await ShmsApiClient.instance.setToken(null);
      }
    }

    if (!mounted) return;
    Navigator.of(context).pushReplacement(
      PageRouteBuilder<void>(
        transitionDuration: const Duration(milliseconds: 340),
        pageBuilder: (_, __, ___) => const LoginScreen(),
        transitionsBuilder: (_, anim, __, child) =>
            FadeTransition(opacity: anim, child: child),
      ),
    );
  }

  @override
  void dispose() {
    _pulseCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: ShmsColors.navy,
      body: SafeArea(
        child: Center(
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              ScaleTransition(
                scale: _scaleAnim,
                child: Hero(
                  tag: 'pimifo-crest',
                  child: Container(
                    width: 112,
                    height: 112,
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: ShmsColors.pimifoBlue,
                        width: 3,
                      ),
                    ),
                    child: ClipOval(
                      child: Image.asset(
                        'assets/images/pimifo-logo.png',
                        fit: BoxFit.contain,
                      ),
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 22),
              const Text(
                'PIMIFO SHMS',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  letterSpacing: -0.3,
                ),
              ),
              const SizedBox(height: 4),
              const Text(
                'PILLIMISSANAH FOUNDATION',
                style: TextStyle(
                  color: Color(0xFF93C5FD),
                  fontSize: 11.5,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 1.2,
                ),
              ),
              const SizedBox(height: 36),
              const SizedBox(
                width: 24,
                height: 24,
                child: CircularProgressIndicator(
                  strokeWidth: 2.4,
                  color: ShmsColors.pimifoBlue,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
