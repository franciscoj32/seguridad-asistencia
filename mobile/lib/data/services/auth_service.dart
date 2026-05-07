import 'dart:async';
import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../../core/network/api_client.dart';
import '../models/auth_session.dart';
import '../models/auth_user.dart';

class AuthService {
  AuthService(this._apiClient, {FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'auth_token';
  static const _userKey = 'auth_user';

  final ApiClient _apiClient;
  final FlutterSecureStorage _storage;

  Future<AuthSession> login({
    required String login,
    required String password,
    required String deviceName,
  }) async {
    final payload = await _apiClient.post(
      '/login',
      body: {
        'login': login,
        'password': password,
        'device_name': deviceName,
      },
    );

    final token = payload['token'] as String;
    final user = AuthUser.fromJson(payload['user'] as Map<String, dynamic>);

    await _storage.write(key: _tokenKey, value: token);
    await _storage.write(key: _userKey, value: jsonEncode(payload['user']));

    return AuthSession(token: token, user: user);
  }

  Future<AuthSession?> restoreSession() async {
    try {
      final token = await _storage
          .read(key: _tokenKey)
          .timeout(const Duration(seconds: 2));
      final userJson = await _storage
          .read(key: _userKey)
          .timeout(const Duration(seconds: 2));

      if (token == null || userJson == null) {
        return null;
      }

      final user = AuthUser.fromJson(
        jsonDecode(userJson) as Map<String, dynamic>,
      );

      return AuthSession(token: token, user: user);
    } on TimeoutException {
      await clearLocalSession();
      return null;
    } catch (_) {
      await clearLocalSession();
      return null;
    }
  }

  Future<void> logout(String token) async {
    try {
      await _apiClient.post('/logout', token: token);
    } catch (_) {
      // The local session should still be cleared even if the server token has expired.
    }

    await clearLocalSession();
  }

  Future<void> clearLocalSession() async {
    await _storage.delete(key: _tokenKey);
    await _storage.delete(key: _userKey);
  }
}
