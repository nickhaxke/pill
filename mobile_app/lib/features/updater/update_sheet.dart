import 'package:flutter/material.dart';

import '../../core/theme.dart';
import 'update_service.dart';

class UpdateBottomSheet extends StatefulWidget {
  const UpdateBottomSheet({super.key, required this.info});

  final AppUpdateInfo info;

  static Future<void> show(BuildContext context, AppUpdateInfo info) {
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (_) => UpdateBottomSheet(info: info),
    );
  }

  @override
  State<UpdateBottomSheet> createState() => _UpdateBottomSheetState();
}

class _UpdateBottomSheetState extends State<UpdateBottomSheet> {
  bool _downloading = false;
  double _progress = 0;
  String? _statusMessage;

  Future<void> _startUpdate() async {
    setState(() {
      _downloading = true;
      _progress = 0;
      _statusMessage = 'Downloading SHMS-Mobile.apk...';
    });

    try {
      final msg = await UpdateService.downloadAndInstall(
        widget.info.apkUrl,
        onProgress: (p) {
          if (mounted) setState(() => _progress = p.clamp(0.0, 1.0));
        },
      );
      if (mounted) {
        setState(() {
          _progress = 1.0;
          _statusMessage = msg.isNotEmpty
              ? 'Installer status: $msg'
              : 'Opening Android Installer...';
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _downloading = false;
          _statusMessage = 'Download failed. Check internet and try again.';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final pct = (_progress * 100).round();
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: ShmsColors.border,
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
            ),
            const SizedBox(height: 18),
            Row(
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    color: ShmsColors.navy,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: const Icon(
                    Icons.system_update_rounded,
                    color: Colors.white,
                    size: 26,
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'App Update Available',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: ShmsColors.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'v${widget.info.currentVersion} -> v${widget.info.latestVersion}  •  ${widget.info.sizeLabel}',
                        style: ShmsTheme.mono(
                          size: 11.5,
                          color: ShmsColors.textMuted,
                          weight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: ShmsColors.canvas,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: ShmsColors.border),
              ),
              child: Text(
                widget.info.releaseNotes.isNotEmpty
                    ? widget.info.releaseNotes
                    : 'Includes performance improvements, new native screens, and security updates.',
                style: const TextStyle(
                  fontSize: 12.5,
                  height: 1.45,
                  color: ShmsColors.textPrimary,
                ),
              ),
            ),
            if (_downloading || _statusMessage != null) ...[
              const SizedBox(height: 16),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      _statusMessage ?? 'Downloading...',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: ShmsColors.pimifoBlue,
                      ),
                    ),
                  ),
                  if (_downloading)
                    Text(
                      '$pct%',
                      style: ShmsTheme.mono(
                        size: 12,
                        color: ShmsColors.pimifoBlue,
                      ),
                    ),
                ],
              ),
              if (_downloading) ...[
                const SizedBox(height: 8),
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: LinearProgressIndicator(
                    value: _progress > 0 ? _progress : null,
                    minHeight: 8,
                    backgroundColor: ShmsColors.border,
                    color: ShmsColors.pimifoBlue,
                  ),
                ),
              ],
            ],
            const SizedBox(height: 18),
            if (!_downloading)
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => Navigator.of(context).pop(),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 14),
                        side: const BorderSide(color: ShmsColors.border),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      child: const Text(
                        'Later',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          color: ShmsColors.textPrimary,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: _startUpdate,
                      child: const Text('Update Now'),
                    ),
                  ),
                ],
              ),
          ],
        ),
      ),
    );
  }
}
