import 'dart:convert';

import 'package:flutter/foundation.dart';

import 'auth_service.dart';

class AuthProvider extends ChangeNotifier {
  AuthProvider({required AuthService authService}) : _authService = authService;

  final AuthService _authService;

  bool _ready = false;
  bool _authenticated = false;
  bool _loading = false;
  Map<String, dynamic>? _user;

  bool get ready => _ready;
  bool get authenticated => _authenticated;
  bool get loading => _loading;
  Map<String, dynamic>? get user => _user;

  String get userLabel {
    final name = _user?['apelido'] ?? _user?['nome_completo'] ?? _user?['email'];
    return (name ?? 'Usuário').toString();
  }

  Future<void> bootstrap() async {
    _loading = true;
    notifyListeners();

    try {
      _authenticated = await _authService.hasSession();
      _user = await _authService.restoreUser();
    } finally {
      _loading = false;
      _ready = true;
      notifyListeners();
    }
  }

  Future<void> loginEmail(String email, String senha) async {
    _loading = true;
    notifyListeners();

    try {
      _user = await _authService.loginEmail(email: email, senha: senha);
      _authenticated = true;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> loginGoogle() async {
    _loading = true;
    notifyListeners();

    try {
      _user = await _authService.loginGoogle();
      _authenticated = true;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> loginApple() async {
    _loading = true;
    notifyListeners();

    try {
      _user = await _authService.loginApple();
      _authenticated = true;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    _loading = true;
    notifyListeners();

    try {
      await _authService.logout();
      _authenticated = false;
      _user = null;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  bool hasPermission(String key) {
    if (_user == null) return false;
    final value = _user![key];
    if (value is bool) return value;
    if (value is num) return value == 1;
    if (value is String) return value == '1' || value.toLowerCase() == 'true';
    return false;
  }

  String debugJson() => jsonEncode(_user ?? {});
}
