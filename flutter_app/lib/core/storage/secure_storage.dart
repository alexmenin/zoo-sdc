import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class AppSecureStorage {
  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  Future<void> writeToken(String token) =>
      _storage.write(key: 'jwt_token', value: token);

  Future<String?> readToken() => _storage.read(key: 'jwt_token');

  Future<void> deleteToken() => _storage.delete(key: 'jwt_token');

  Future<void> writeUserJson(String userJson) =>
      _storage.write(key: 'auth_user', value: userJson);

  Future<String?> readUserJson() => _storage.read(key: 'auth_user');

  Future<void> deleteUserJson() => _storage.delete(key: 'auth_user');
}
