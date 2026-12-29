import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api_client.dart';
import '../../core/security_lock_service.dart';
import '../../core/theme.dart';
import '../shell/main_shell.dart';
import 'login_screen.dart';

class SecurityLockScreen extends StatefulWidget {
  const SecurityLockScreen({super.key, required this.user});

  final Map<String, dynamic> user;

  @override
  State<SecurityLockScreen> createState() => _SecurityLockScreenState();
}

class _SecurityLockScreenState extends State<SecurityLockScreen> {
  String _pin = '';
  String? _error;
  bool _hasPin = false;
  bool _bioEnabled = false;

  @override
  void initState() {
    super.initState();
    _init();
  }

  Future<void> _init() async {
    final hasPin = await SecurityLockService.instance.hasPin();
    final bio = await SecurityLockService.instance.isBiometricEnabled();
    if (!mounted) return;
    setState(() {
      _hasPin = hasPin;
      _bioEnabled = bio;
    });
    if (bio) {
      _tryBiometric();
    }
  }

  Future<void> _tryBiometric() async {
    final ok = await SecurityLockService.instance.authenticateBiometric();
    if (ok && mounted) {
      _unlock();
    }
  }

  void _unlock() {
    HapticFeedback.mediumImpact();
    Navigator.of(context).pushReplacement(
      MaterialPageRoute<void>(builder: (_) => MainShell(user: widget.user)),
    );
  }

  Future<void> _onDigit(String d) async {
    if (_pin.length >= 4) return;
    HapticFeedback.selectionClick();
    setState(() {
      _pin += d;
      _error = null;
    });
    if (_pin.length == 4) {
      final ok = await SecurityLockService.instance.verifyPin(_pin);
      if (ok) {
        _unlock();
      } else if (mounted) {
        HapticFeedback.heavyImpact();
        setState(() {
          _pin = '';
          _error = 'Incorrect PIN. Please try again.';
        });
      }
    }
  }

  void _onBackspace() {
    if (_pin.isEmpty) return;
    setState(() => _pin = _pin.substring(0, _pin.length - 1));
  }

  Future<void> _switchAccount() async {
    await ShmsApiClient.instance.setToken(null);
    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute<void>(builder: (_) => const LoginScreen()),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: ShmsColors.navy,
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 20),
          child: Column(
            children: [
              const Spacer(),
              Container(
                width: 72,
                height: 72,
                padding: const EdgeInsets.all(6),
                decoration: const BoxDecoration(color: Colors.white, shape: BoxShape.circle),
                child: ClipOval(
                  child: Image.asset('assets/images/pimifo-logo.png', fit: BoxFit.contain),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                'Welcome back, ${widget.user['name'] ?? 'Staff'}',
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                '${widget.user['role_label'] ?? ''}',
                style: const TextStyle(color: Color(0xFF93C5FD), fontSize: 13, fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 22),

              if (_hasPin) ...[
                const Text('Enter your 4-digit PIN', style: TextStyle(color: Colors.white70, fontSize: 13)),
                const SizedBox(height: 14),
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: List.generate(
                    4,
                    (i) => Container(
                      width: 18,
                      height: 18,
                      margin: const EdgeInsets.symmetric(horizontal: 10),
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: i < _pin.length ? Colors.white : Colors.white24,
                      ),
                    ),
                  ),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 12),
                  Text(_error!, style: const TextStyle(color: Color(0xFFFCA5A5), fontSize: 12.5, fontWeight: FontWeight.w700)),
                ],
                const SizedBox(height: 24),
                // Clean large keypad
                for (final row in const [
                  ['1', '2', '3'],
                  ['4', '5', '6'],
                  ['7', '8', '9'],
                ])
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                      children: row.map((d) => _PinKey(label: d, onTap: () => _onDigit(d))).toList(),
                    ),
                  ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                  children: [
                    _bioEnabled
                        ? _PinKey(icon: Icons.fingerprint_rounded, onTap: _tryBiometric)
                        : const SizedBox(width: 68, height: 68),
                    _PinKey(label: '0', onTap: () => _onDigit('0')),
                    _PinKey(icon: Icons.backspace_outlined, onTap: _onBackspace),
                  ],
                ),
              ] else if (_bioEnabled) ...[
                ElevatedButton.icon(
                  onPressed: _tryBiometric,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: ShmsColors.pimifoBlue,
                    padding: const EdgeInsets.symmetric(horizontal: 28, vertical: 16),
                  ),
                  icon: const Icon(Icons.fingerprint_rounded, size: 26),
                  label: const Text('Unlock with Fingerprint / Face', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                ),
              ],

              const Spacer(),
              TextButton(
                onPressed: _switchAccount,
                child: const Text(
                  'Sign In with Password / Switch Account',
                  style: TextStyle(color: Colors.white70, fontSize: 13, fontWeight: FontWeight.w600),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _PinKey extends StatelessWidget {
  const _PinKey({this.label, this.icon, required this.onTap});

  final String? label;
  final IconData? icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(36),
      child: Container(
        width: 68,
        height: 68,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.1),
          shape: BoxShape.circle,
        ),
        child: icon != null
            ? Icon(icon, color: Colors.white, size: 26)
            : Text(
                label ?? '',
                style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w700),
              ),
      ),
    );
  }
}

class SecuritySettingsScreen extends StatefulWidget {
  const SecuritySettingsScreen({super.key});

  @override
  State<SecuritySettingsScreen> createState() => _SecuritySettingsScreenState();
}

class _SecuritySettingsScreenState extends State<SecuritySettingsScreen> {
  bool _hasPin = false;
  bool _bioEnabled = false;
  bool _bioSupported = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final hasPin = await SecurityLockService.instance.hasPin();
    final bio = await SecurityLockService.instance.isBiometricEnabled();
    final sup = await SecurityLockService.instance.canUseBiometrics();
    if (mounted) {
      setState(() {
        _hasPin = hasPin;
        _bioEnabled = bio;
        _bioSupported = sup;
      });
    }
  }

  Future<void> _setPinDialog() async {
    final ctrl = TextEditingController();
    final pin = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Set 4-Digit Quick PIN', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
        content: TextField(
          controller: ctrl,
          keyboardType: TextInputType.number,
          obscureText: true,
          maxLength: 4,
          autofocus: true,
          decoration: const InputDecoration(labelText: 'Enter 4 digits'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Cancel')),
          ElevatedButton(
            onPressed: () {
              final v = ctrl.text.trim();
              if (v.length == 4 && int.tryParse(v) != null) Navigator.of(ctx).pop(v);
            },
            child: const Text('Save PIN'),
          ),
        ],
      ),
    );
    if (pin != null) {
      await SecurityLockService.instance.setPin(pin);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(backgroundColor: ShmsColors.success, content: Text('4-Digit Quick PIN enabled!')),
        );
      }
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('App Security & Quick Login')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: ListTile(
              leading: const Icon(Icons.pin_outlined, color: ShmsColors.pimifoBlue),
              title: const Text('4-Digit Quick PIN', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              subtitle: Text(_hasPin ? 'Enabled — unlocks app in 1 second' : 'Not set yet'),
              trailing: TextButton(
                onPressed: _setPinDialog,
                child: Text(_hasPin ? 'Change' : 'Set PIN', style: const TextStyle(fontWeight: FontWeight.w800)),
              ),
            ),
          ),
          if (_hasPin)
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: () async {
                  await SecurityLockService.instance.setPin(null);
                  _load();
                },
                child: const Text('Remove PIN', style: TextStyle(color: ShmsColors.danger)),
              ),
            ),
          const SizedBox(height: 8),
          Card(
            child: SwitchListTile.adaptive(
              secondary: const Icon(Icons.fingerprint_rounded, color: ShmsColors.success),
              title: const Text('Fingerprint / Face Unlock', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
              subtitle: Text(
                _bioSupported
                    ? 'Unlock PIMIFO SHMS instantly with your fingerprint'
                    : 'Not supported or not enrolled on this device',
              ),
              value: _bioEnabled,
              onChanged: _bioSupported
                  ? (v) async {
                      if (v) {
                        final ok = await SecurityLockService.instance.authenticateBiometric();
                        if (!ok) return;
                      }
                      await SecurityLockService.instance.setBiometricEnabled(v);
                      _load();
                    }
                  : null,
            ),
          ),
        ],
      ),
    );
  }
}
