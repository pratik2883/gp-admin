import 'dart:async';

import 'package:dio/dio.dart';
import 'package:firebase_crashlytics/firebase_crashlytics.dart';
import 'package:flutter/foundation.dart';
import 'package:gp_app/core/config.dart';
import 'package:gp_app/core/storage/secure_storage.dart';
import 'package:gp_app/features/auth/models/user.dart';

class CrashReportingService {
  static final AppSecureStorage _storage = AppSecureStorage();
  static final Dio _dio = Dio(
    BaseOptions(
      baseUrl: baseUrl,
      connectTimeout: const Duration(seconds: 6),
      receiveTimeout: const Duration(seconds: 6),
      headers: {'Accept': 'application/json'},
    ),
  );

  static User? _currentUser;
  static bool _isReporting = false;

  static Future<void> initialize() async {
    if (!kIsWeb) {
      await FirebaseCrashlytics.instance
          .setCrashlyticsCollectionEnabled(true);
    }

    FlutterError.onError = (FlutterErrorDetails details) {
      FlutterError.presentError(details);
      debugPrint('FLUTTER ERROR: ${details.exception}');
      if (!kIsWeb) {
        unawaited(FirebaseCrashlytics.instance.recordFlutterFatalError(details));
      }
      unawaited(
        reportToBackend(
          error: details.exception,
          stack: details.stack,
          errorType: 'fatal',
          screen: details.context?.toDescription(),
        ),
      );
    };

    PlatformDispatcher.instance.onError = (Object error, StackTrace stack) {
      debugPrint('UNCAUGHT ASYNC ERROR: $error');
      if (!kIsWeb) {
        unawaited(
          FirebaseCrashlytics.instance.recordError(error, stack, fatal: true),
        );
      }
      unawaited(
        reportToBackend(
          error: error,
          stack: stack,
          errorType: 'fatal',
        ),
      );
      return true;
    };
  }

  static Future<void> setUserContext(User? user) async {
    _currentUser = user;
    if (kIsWeb) return;
    try {
      final crashlytics = FirebaseCrashlytics.instance;
      if (user == null) {
        await crashlytics.setUserIdentifier('');
        await crashlytics.setCustomKey('role', '');
        return;
      }
      await crashlytics.setUserIdentifier('${user.id}');
      await crashlytics.setCustomKey('role', user.role);
      await crashlytics.setCustomKey('name', user.name);
    } catch (_) {}
  }

  static Future<void> recordError(
    Object error,
    StackTrace? stack, {
    String? screen,
    String errorType = 'non_fatal',
    bool fatal = false,
  }) async {
    if (!kIsWeb) {
      try {
        await FirebaseCrashlytics.instance.recordError(
          error,
          stack,
          reason: screen,
          fatal: fatal,
        );
      } catch (_) {}
    }
    await reportToBackend(
      error: error,
      stack: stack,
      screen: screen,
      errorType: fatal ? 'fatal' : errorType,
    );
  }

  static Future<void> reportToBackend({
    required Object error,
    StackTrace? stack,
    String? screen,
    String errorType = 'non_fatal',
  }) async {
    if (_isReporting) return;
    _isReporting = true;
    try {
      final token = await _storage.readToken();
      final platform = kIsWeb
          ? 'web'
          : switch (defaultTargetPlatform) {
              TargetPlatform.iOS => 'ios',
              TargetPlatform.android => 'android',
              _ => defaultTargetPlatform.name,
            };

      final msg = error.toString();
      final trace = stack?.toString();

      await _dio.post(
        '/api/app-errors',
        options: Options(
          headers: token != null && token.isNotEmpty
              ? {'Authorization': 'Bearer $token'}
              : null,
        ),
        data: {
          'app_name': 'gp_app',
          'role': _currentUser?.role,
          'platform': platform,
          'screen': screen != null && screen.length > 150
              ? screen.substring(0, 150)
              : screen,
          'error_type': errorType,
          'error_message': msg.length > 4900 ? msg.substring(0, 4900) : msg,
          if (trace != null && trace.isNotEmpty)
            'stack_trace':
                trace.length > 19000 ? trace.substring(0, 19000) : trace,
        },
      );
    } catch (_) {
      // Never throw from error reporter.
    } finally {
      _isReporting = false;
    }
  }
}
