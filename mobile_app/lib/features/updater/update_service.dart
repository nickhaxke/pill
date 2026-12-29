import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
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

class UpdateService extends ChangeNotifier {
  UpdateService._();

  static final UpdateService instance = UpdateService._();

  bool _isDownloading = false;
  int _receivedBytes = 0;
  int _totalBytes = 0;
  int? _activeBuild;
  String? _readyFilePath;
  int? _readyBuild;
  String? _statusMessage;
  String? _errorMessage;
  CancelToken? _cancelToken;

  bool get isDownloading => _isDownloading;
  int get receivedBytes => _receivedBytes;
  int get totalBytes => _totalBytes;
  int? get activeBuild => _activeBuild;
  String? get statusMessage => _statusMessage;
  String? get errorMessage => _errorMessage;

  double get progress {
    if (_totalBytes <= 0) return 0;
    return (_receivedBytes / _totalBytes).clamp(0.0, 1.0);
  }

  String get progressLabel {
    final recMb = _receivedBytes / (1024 * 1024);
    if (_totalBytes > 0) {
      final totMb = _totalBytes / (1024 * 1024);
      return '${recMb.toStringAsFixed(1)} / ${totMb.toStringAsFixed(1)} MB';
    }
    return '${recMb.toStringAsFixed(1)} MB';
  }

  bool isReadyForBuild(int latestBuild) =>
      _readyBuild == latestBuild && _readyFilePath != null;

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

  Future<String> _finalApkPath(int buildNumber) async {
    final dir = await getTemporaryDirectory();
    return '${dir.path}/SHMS-Mobile-b$buildNumber.apk';
  }

  Future<void> checkCachedApk(AppUpdateInfo info) async {
    if (_isDownloading && _activeBuild == info.latestBuild) return;
    final path = await _finalApkPath(info.latestBuild);
    final file = File(path);
    if (await file.exists()) {
      final len = await file.length();
      final sizeMatches =
          info.apkSizeBytes <= 0 ? len > 1024 * 1024 : len >= info.apkSizeBytes;
      if (sizeMatches) {
        _readyFilePath = path;
        _readyBuild = info.latestBuild;
        _statusMessage = 'Update downloaded and ready to install.';
        _errorMessage = null;
        notifyListeners();
      }
    }
  }

  Future<void> startOrInstall(AppUpdateInfo info) async {
    // If already downloaded for this build, launch installer immediately
    if (isReadyForBuild(info.latestBuild)) {
      final file = File(_readyFilePath!);
      if (await file.exists()) {
        await _launchInstaller(_readyFilePath!);
        return;
      }
      _readyFilePath = null;
      _readyBuild = null;
    }

    // If already downloading this build, do not restart
    if (_isDownloading && _activeBuild == info.latestBuild) {
      return;
    }

    _isDownloading = true;
    _activeBuild = info.latestBuild;
    _receivedBytes = 0;
    _totalBytes = info.apkSizeBytes > 0 ? info.apkSizeBytes : 0;
    _statusMessage = 'Downloading SHMS-Mobile v${info.latestVersion}...';
    _errorMessage = null;
    _cancelToken = CancelToken();
    notifyListeners();

    final finalPath = await _finalApkPath(info.latestBuild);
    final partPath = '$finalPath.part';

    try {
      final partFile = File(partPath);
      if (await partFile.exists()) {
        await partFile.delete();
      }

      final dl = Dio();
      await dl.download(
        info.apkUrl,
        partPath,
        cancelToken: _cancelToken,
        deleteOnError: true,
        onReceiveProgress: (received, total) {
          _receivedBytes = received;
          if (total > 0) {
            _totalBytes = total;
          }
          notifyListeners();
        },
      );

      final finalFile = File(finalPath);
      if (await finalFile.exists()) {
        await finalFile.delete();
      }
      await File(partPath).rename(finalPath);

      _isDownloading = false;
      _readyFilePath = finalPath;
      _readyBuild = info.latestBuild;
      _statusMessage = 'Download complete. Opening Android Installer...';
      _errorMessage = null;
      notifyListeners();

      await _launchInstaller(finalPath);
    } on DioException catch (e) {
      _isDownloading = false;
      if (CancelToken.isCancel(e)) {
        _statusMessage = 'Download cancelled.';
        _errorMessage = null;
      } else {
        _statusMessage = null;
        _errorMessage = 'Download failed. Check internet connection and try again.';
      }
      notifyListeners();
    } catch (_) {
      _isDownloading = false;
      _statusMessage = null;
      _errorMessage = 'Download failed. Check internet connection and try again.';
      notifyListeners();
    } finally {
      _cancelToken = null;
    }
  }

  void cancelDownload() {
    if (_isDownloading && _cancelToken != null && !_cancelToken!.isCancelled) {
      _cancelToken!.cancel('User cancelled update download');
    }
  }

  Future<void> _launchInstaller(String apkPath) async {
    final result = await OpenFilex.open(
      apkPath,
      type: 'application/vnd.android.package-archive',
    );
    _statusMessage = result.message.isNotEmpty
        ? 'Installer: ${result.message}. Tap Install Now if it did not open.'
        : 'Opening Android Installer...';
    notifyListeners();
  }
}
