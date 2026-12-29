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
      isDismissible: false,
      enableDrag: false,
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
  final _service = UpdateService.instance;

  @override
  void initState() {
    super.initState();
    _service.addListener(_onServiceChanged);
    _service.checkCachedApk(widget.info);
  }

  @override
  void dispose() {
    _service.removeListener(_onServiceChanged);
    super.dispose();
  }

  void _onServiceChanged() {
    if (mounted) setState(() {});
  }

  @override
  Widget build(BuildContext context) {
    final downloading = _service.isDownloading;
    final ready = _service.isReadyForBuild(widget.info.latestBuild);
    final pct = (_service.progress * 100).round();

    return PopScope(
      canPop: !downloading,
      child: SafeArea(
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
                      color: ready ? ShmsColors.success : ShmsColors.navy,
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Icon(
                      ready
                          ? Icons.download_done_rounded
                          : Icons.system_update_rounded,
                      color: Colors.white,
                      size: 26,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          ready ? 'Update Ready to Install' : 'App Update Available',
                          style: const TextStyle(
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
              if (downloading ||
                  _service.statusMessage != null ||
                  _service.errorMessage != null) ...[
                const SizedBox(height: 16),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        _service.errorMessage ??
                            _service.statusMessage ??
                            'Downloading...',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: _service.errorMessage != null
                              ? ShmsColors.danger
                              : (ready ? ShmsColors.success : ShmsColors.pimifoBlue),
                        ),
                      ),
                    ),
                    if (downloading) ...[
                      const SizedBox(width: 8),
                      Text(
                        '$pct%',
                        style: ShmsTheme.mono(
                          size: 12.5,
                          color: ShmsColors.pimifoBlue,
                          weight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ],
                ),
                if (downloading) ...[
                  const SizedBox(height: 8),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: LinearProgressIndicator(
                      value: _service.progress > 0 ? _service.progress : null,
                      minHeight: 8,
                      backgroundColor: ShmsColors.border,
                      color: ShmsColors.pimifoBlue,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Please keep this screen open while downloading.',
                        style: TextStyle(
                          fontSize: 11,
                          color: ShmsColors.textMuted,
                        ),
                      ),
                      Text(
                        _service.progressLabel,
                        style: ShmsTheme.mono(
                          size: 11,
                          color: ShmsColors.textMuted,
                        ),
                      ),
                    ],
                  ),
                ],
              ],
              const SizedBox(height: 18),
              if (downloading)
                OutlinedButton(
                  onPressed: _service.cancelDownload,
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 13),
                    side: const BorderSide(color: ShmsColors.border),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  child: const Text(
                    'Cancel Download',
                    style: TextStyle(
                      fontWeight: FontWeight.w700,
                      color: ShmsColors.danger,
                    ),
                  ),
                )
              else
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
                        onPressed: () => _service.startOrInstall(widget.info),
                        style: ready
                            ? ElevatedButton.styleFrom(
                                backgroundColor: ShmsColors.success,
                                foregroundColor: Colors.white,
                              )
                            : null,
                        child: Text(ready ? 'Install Now' : 'Update Now'),
                      ),
                    ),
                  ],
                ),
            ],
          ),
        ),
      ),
    );
  }
}
