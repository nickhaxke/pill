import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class ShmsColors {
  // Official PIMIFO Flat Solid Brand System (Zero Gradients)
  static const Color navy = Color(0xFF0F172A);
  static const Color pimifoBlue = Color(0xFF2B5BA8);
  static const Color pimifoBlueDark = Color(0xFF1E4483);
  static const Color canvas = Color(0xFFF5F7FA);
  static const Color surface = Color(0xFFFFFFFF);
  static const Color border = Color(0xFFE2E8F0);
  static const Color textPrimary = Color(0xFF0F172A);
  static const Color textMuted = Color(0xFF64748B);

  // Strict Functional Status Colors
  static const Color success = Color(0xFF15803D);
  static const Color successBg = Color(0xFFDCFCE7);
  static const Color warning = Color(0xFFD97706);
  static const Color warningBg = Color(0xFFFEF3C7);
  static const Color danger = Color(0xFFDC2626);
  static const Color dangerBg = Color(0xFFFEE2E2);
}

class ShmsTheme {
  static ThemeData build() {
    final baseText = GoogleFonts.plusJakartaSansTextTheme();
    return ThemeData(
      useMaterial3: true,
      scaffoldBackgroundColor: ShmsColors.canvas,
      colorScheme: const ColorScheme.light(
        primary: ShmsColors.pimifoBlue,
        onPrimary: Colors.white,
        secondary: ShmsColors.navy,
        onSecondary: Colors.white,
        surface: ShmsColors.surface,
        onSurface: ShmsColors.textPrimary,
        error: ShmsColors.danger,
        onError: Colors.white,
      ),
      textTheme: baseText.apply(
        bodyColor: ShmsColors.textPrimary,
        displayColor: ShmsColors.textPrimary,
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: ShmsColors.surface,
        foregroundColor: ShmsColors.textPrimary,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        centerTitle: false,
        titleTextStyle: GoogleFonts.plusJakartaSans(
          fontSize: 17,
          fontWeight: FontWeight.w800,
          color: ShmsColors.textPrimary,
        ),
      ),
      cardTheme: CardThemeData(
        color: ShmsColors.surface,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: ShmsColors.border, width: 1),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: ShmsColors.canvas,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: ShmsColors.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: ShmsColors.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: ShmsColors.pimifoBlue, width: 1.6),
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: ShmsColors.pimifoBlue,
          foregroundColor: Colors.white,
          elevation: 0,
          padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 20),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: GoogleFonts.plusJakartaSans(
            fontSize: 13.5,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
    );
  }

  static TextStyle mono({
    double size = 13,
    FontWeight weight = FontWeight.w700,
    Color color = ShmsColors.textPrimary,
  }) {
    return GoogleFonts.jetBrainsMono(
      fontSize: size,
      fontWeight: weight,
      color: color,
    );
  }
}
