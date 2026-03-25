import 'dart:convert';

import 'package:google_sign_in/google_sign_in.dart';
import 'package:sign_in_with_apple/sign_in_with_apple.dart';

import '../api/api_client.dart';
import '../api/endpoints.dart';
import '../storage/secure_storage.dart';

class AuthService {
  AuthService({required AppSecureStorage storage}) : _storage = storage;

  final AppSecureStorage _storage;
  final GoogleSignIn _googleSignIn = GoogleSignIn(scopes: const ['email']);

  Future<Map<String, dynamic>> loginEmail({
    required String email,
    required String senha,
  }) async {
    final response = await ApiClient.dio.post(
      Endpoints.authLogin,
      data: {'email': email, 'senha': senha},
    );

    final data = Map<String, dynamic>.from(response.data['data'] as Map);
    await _persistSession(data);
    return Map<String, dynamic>.from(data['user'] as Map);
  }

  Future<Map<String, dynamic>> loginGoogle() async {
    final account = await _googleSignIn.signIn();
    if (account == null) {
      throw Exception('Login Google cancelado');
    }

    final auth = await account.authentication;
    final response = await ApiClient.dio.post(
      Endpoints.authGoogle,
      data: {'id_token': auth.idToken},
    );

    final data = Map<String, dynamic>.from(response.data['data'] as Map);
    await _persistSession(data);
    return Map<String, dynamic>.from(data['user'] as Map);
  }

  Future<Map<String, dynamic>> loginApple() async {
    final credential = await SignInWithApple.getAppleIDCredential(
      scopes: const [
        AppleIDAuthorizationScopes.email,
        AppleIDAuthorizationScopes.fullName,
      ],
    );

    final response = await ApiClient.dio.post(
      Endpoints.authApple,
      data: {'identity_token': credential.identityToken},
    );

    final data = Map<String, dynamic>.from(response.data['data'] as Map);
    await _persistSession(data);
    return Map<String, dynamic>.from(data['user'] as Map);
  }

  Future<void> _persistSession(Map<String, dynamic> payload) async {
    final token = payload['token'] as String?;
    final user = payload['user'] as Map?;
    if (token == null || user == null) {
      throw Exception('Resposta de autenticação inválida');
    }

    await _storage.writeToken(token);
    await _storage.writeUserJson(jsonEncode(user));
  }

  Future<Map<String, dynamic>?> restoreUser() async {
    final json = await _storage.readUserJson();
    if (json == null || json.isEmpty) {
      return null;
    }
    return Map<String, dynamic>.from(jsonDecode(json) as Map);
  }

  Future<bool> hasSession() async {
    final token = await _storage.readToken();
    return token != null && token.isNotEmpty;
  }

  Future<void> logout() async {
    await _googleSignIn.signOut();
    await _storage.deleteToken();
    await _storage.deleteUserJson();
  }
}
