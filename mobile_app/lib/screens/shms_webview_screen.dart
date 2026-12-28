import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

import '../services/alert_service.dart';
import '../services/config_service.dart';
import 'server_setup_screen.dart';

class ShmsWebViewScreen extends StatefulWidget {
  const ShmsWebViewScreen({super.key, required this.baseUrl});

  final String baseUrl;

  @override
  State<ShmsWebViewScreen> createState() => _ShmsWebViewScreenState();
}

class _ShmsWebViewScreenState extends State<ShmsWebViewScreen> {
  late final WebViewController _controller;
  StreamSubscription<List<ConnectivityResult>>? _connSub;
  Timer? _alertTimer;

  bool _isLoading = true;
  bool _isOffline = false;
  double _progress = 0;
  int _lastAlertId = 0;
  DateTime? _lastBackPressed;

  @override
  void initState() {
    super.initState();
    _initServices();
    _initWebView();
  }

  Future<void> _initServices() async {
    _lastAlertId = await ConfigService.getLastAlertId();
    await MobileAlertService.instance.init(
      onTap: (actionUrl) {
        final fullUrl = actionUrl.startsWith('http')
            ? actionUrl
            : '${widget.baseUrl}${actionUrl.startsWith('/') ? '' : '/'}$actionUrl';
        _controller.loadRequest(Uri.parse(fullUrl));
      },
    );

    final initialConn = await Connectivity().checkConnectivity();
    _updateConnectivity(initialConn);
    _connSub = Connectivity().onConnectivityChanged.listen(_updateConnectivity);

    // Poll unread Approvals, Dharura & Handover alerts every 45 seconds using active session
    _alertTimer = Timer.periodic(const Duration(seconds: 45), (_) {
      if (!_isOffline) {
        _triggerWebAlertPoll();
      }
    });
  }

  void _updateConnectivity(List<ConnectivityResult> results) {
    final offline = results.every((r) => r == ConnectivityResult.none);
    if (!mounted) return;
    final wasOffline = _isOffline;
    setState(() => _isOffline = offline);

    if (wasOffline && !offline) {
      // Automatically trigger SHMS offline IndexedDB queue sync on reconnect
      _controller.runJavaScript(
        'if (window.ShmsOfflineSync) { window.ShmsOfflineSync.syncQueue(); }',
      );
      _triggerWebAlertPoll();
    }
  }

  void _initWebView() {
    final controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setBackgroundColor(const Color(0xFF0F172A))
      ..addJavaScriptChannel(
        'ShmsNativeBridge',
        onMessageReceived: (message) => _handleNativeBridgeMessage(message.message),
      )
      ..setNavigationDelegate(
        NavigationDelegate(
          onProgress: (p) {
            if (mounted) setState(() => _progress = p / 100.0);
          },
          onPageStarted: (_) {
            if (mounted) setState(() => _isLoading = true);
          },
          onPageFinished: (_) {
            if (mounted) setState(() => _isLoading = false);
            _triggerWebAlertPoll();
          },
          onNavigationRequest: (request) async {
            final url = request.url;
            final lower = url.toLowerCase();

            // Open PDF downloads, phone calls, WhatsApp, and emails natively
            if (lower.startsWith('tel:') ||
                lower.startsWith('mailto:') ||
                lower.contains('wa.me/') ||
                lower.contains('/pdf') ||
                lower.endsWith('.pdf') ||
                lower.contains('/download')) {
              final uri = Uri.tryParse(url);
              if (uri != null) {
                await launchUrl(uri, mode: LaunchMode.externalApplication);
                return NavigationDecision.prevent;
              }
            }
            return NavigationDecision.navigate;
          },
        ),
      );

    // Enable native Android camera / gallery / PDF file chooser for <input type="file">
    final platformController = controller.platform;
    if (platformController is AndroidWebViewController) {
      AndroidWebViewController.enableDebugging(false);
      platformController.setMediaPlaybackRequiresUserGesture(false);
      platformController.setOnShowFileSelector((params) async {
        final result = await FilePicker.platform.pickFiles(
          allowMultiple: params.mode == FileSelectorMode.openMultiple,
          type: FileType.any,
        );
        if (result == null) return [];
        return result.paths
            .whereType<String>()
            .map((p) => Uri.file(File(p).path).toString())
            .toList();
      });
    }

    _controller = controller;
    _controller.loadRequest(Uri.parse('${widget.baseUrl}/dashboard'));
  }

  void _triggerWebAlertPoll() {
    final js = '''
      (function() {
        fetch('/mobile/notifications/poll?since_id=$_lastAlertId', {
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json' }
        })
        .then(function(r) { return r.ok ? r.json() : null; })
        .then(function(data) {
          if (data && data.ok && window.ShmsNativeBridge) {
            window.ShmsNativeBridge.postMessage(JSON.stringify({
              event: 'alerts_polled',
              latest_id: data.latest_id || 0,
              notifications: data.notifications || []
            }));
          }
        })
        .catch(function() {});
      })();
    ''';
    _controller.runJavaScript(js);
  }

  Future<void> _handleNativeBridgeMessage(String raw) async {
    try {
      final decoded = jsonDecode(raw);
      if (decoded is! Map<String, dynamic>) return;
      if (decoded['event'] != 'alerts_polled') return;

      final notifications = decoded['notifications'];
      final latestId = (decoded['latest_id'] is int)
          ? decoded['latest_id'] as int
          : int.tryParse('${decoded['latest_id']}') ?? _lastAlertId;

      if (notifications is List && notifications.isNotEmpty) {
        for (final item in notifications) {
          if (item is! Map) continue;
          final id = (item['id'] is int)
              ? item['id'] as int
              : int.tryParse('${item['id']}') ?? 0;
          if (id <= _lastAlertId) continue;

          await MobileAlertService.instance.showShmsAlert(
            id: id,
            title: '${item['title'] ?? 'SHMS Alert'}',
            body: '${item['message'] ?? ''}',
            severity: '${item['severity'] ?? 'info'}',
            actionUrl: '${item['action_url'] ?? '/dashboard'}',
          );
        }
      }

      if (latestId > _lastAlertId) {
        _lastAlertId = latestId;
        await ConfigService.saveLastAlertId(_lastAlertId);
      }
    } catch (_) {}
  }

  Future<bool> _handleBackNavigation() async {
    if (await _controller.canGoBack()) {
      await _controller.goBack();
      return false;
    }
    final now = DateTime.now();
    if (_lastBackPressed == null ||
        now.difference(_lastBackPressed!) > const Duration(seconds: 2)) {
      _lastBackPressed = now;
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Bonyeza Back tena kufunga SHMS Mobile'),
            duration: Duration(seconds: 2),
          ),
        );
      }
      return false;
    }
    return true;
  }

  void _openServerSettings() {
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(
        builder: (_) => ServerSetupScreen(initialUrl: widget.baseUrl),
      ),
    );
  }

  @override
  void dispose() {
    _connSub?.cancel();
    _alertTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) return;
        final shouldExit = await _handleBackNavigation();
        if (shouldExit && context.mounted) {
          Navigator.of(context).maybePop();
        }
      },
      child: Scaffold(
        backgroundColor: const Color(0xFF0F172A),
        body: SafeArea(
          child: Column(
            children: [
              // Slim native status & utility bar
              Container(
                height: 36,
                padding: const EdgeInsets.symmetric(horizontal: 10),
                color: const Color(0xFF09101F),
                child: Row(
                  children: [
                    Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: _isOffline
                            ? const Color(0xFFF59E0B)
                            : const Color(0xFF14B8A6),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        _isOffline
                            ? 'Offline — Roll Call & Vitals zitahifadhiwa'
                            : 'SHMS Mobile Connected',
                        style: const TextStyle(
                          color: Colors.white70,
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      onPressed: () => _controller.reload(),
                      icon: const Icon(Icons.refresh,
                          size: 16, color: Colors.white70),
                      padding: EdgeInsets.zero,
                      constraints:
                          const BoxConstraints(minWidth: 32, minHeight: 32),
                      tooltip: 'Refresh',
                    ),
                    IconButton(
                      onPressed: _openServerSettings,
                      icon: const Icon(Icons.settings_ethernet,
                          size: 16, color: Colors.white70),
                      padding: EdgeInsets.zero,
                      constraints:
                          const BoxConstraints(minWidth: 32, minHeight: 32),
                      tooltip: 'Server URL',
                    ),
                  ],
                ),
              ),
              if (_isLoading)
                LinearProgressIndicator(
                  value: _progress > 0 && _progress < 1 ? _progress : null,
                  minHeight: 2.5,
                  color: const Color(0xFF0D9488),
                  backgroundColor: const Color(0xFF1E293B),
                ),
              Expanded(
                child: WebViewWidget(controller: _controller),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
