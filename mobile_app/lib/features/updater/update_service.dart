import 'dart:io';

import 'package:dio/dio.dart';
import 'package:open_filex/open_filex.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:path_provider/path_provider.dart';

import '../../core/api_client.dart';

class AppUpdateInfo {
  const AppUpdateInfo({
    required this.currentVersion,
    required this.currentBuild,
    required this.latestVersion,
    required this.latestBuild,
    required this.apkUrl,
    required this.releaseNotes,
    required this.apkSizeBytes,
  });

  final String currentVersion;
  final int currentBuild;
  final String latestVersion;
  final int latestBuild;
  final String apkUrl;
  final String releaseNotes;
  final int apkSizeBytes;

  bool get hasUpdate => latestBuild > currentBuild && apkUrl.isNotEmpty;

  String get sizeLabel {
    if (apkSizeBytes <= 0) return 'APK Release';
    final mb = apkSizeBytes / (1024 * 1024);
    return '${mb.toStringAsFixed(1)} MB';
  }
}

class UpdateService {
  static Future<AppUpdateInfo?> checkForUpdate() async {
    try {
      final pkg = await PackageInfo.fromPlatform();
      final currentBuild = int.tryParse(pkg.buildNumber) ?? 10000;
      final resp = await ShmsApiClient.instance.dio.get('/app/version');
      final data = resp.data;
      if (data is! Map<String, dynamic> || data['ok'] != true) return null;

      return AppUpdateInfo(
        currentVersion: pkg.version,
        currentBuild: currentBuild,
        latestVersion: '${data['latest_version'] ?? pkg.version}',
        latestBuild: (data['latest_build'] is int)
            ? data['latest_build'] as int
            : int.tryParse('${data['latest_build']}') ?? currentBuild,
        apkUrl: '${data['apk_url'] ?? ''}',
        releaseNotes: '${data['release_notes'] ?? ''}',
        apkSizeBytes: (data['apk_size_bytes'] is int)
            ? data['apk_size_bytes'] as int
            : int.tryParse('${data['apk_size_bytes']}') ?? 0,
      );
    } catch (_) {
      return null;
    }
  }

  static Future<String> downloadAndInstall(
    String apkUrl, {
    required void Function(double progress) onProgress,
  }) async {
    final dir = await getTemporaryDirectory();
    final savePath = '${dir.path}/SHMS-Mobile-update.apk';
    final file = File(savePath);
    if (await file.exists()) {
      await file.delete();
    }

    final dl = Dio();
    await dl.download(
      apkUrl,
      savePath,
      onReceiveProgress: (received, total) {
        if (total > 0) {
          onProgress(received / total);
        }
      },
    );

    final result = await OpenFilex.open(
      savePath,
      type: 'application/vnd.android.package-archive',
    );
    return result.message;
  }
}
