class Endpoints {
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://seudominio.com.br/api',
  );

  static const String authLogin = '/auth/login';
  static const String authGoogle = '/auth/google';
  static const String authApple = '/auth/apple';
  static const String authPing = '/auth/ping';
  static const String dashboard = '/dashboard';
}
