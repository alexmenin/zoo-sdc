import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'app/app.dart';
import 'core/api/api_client.dart';
import 'core/auth/auth_provider.dart';
import 'core/auth/auth_service.dart';
import 'core/storage/secure_storage.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final storage = AppSecureStorage();
  await ApiClient.init(storage);

  runApp(
    MultiProvider(
      providers: [
        Provider<AppSecureStorage>.value(value: storage),
        Provider<AuthService>(
          create: (context) => AuthService(
            storage: context.read<AppSecureStorage>(),
          ),
        ),
        ChangeNotifierProvider<AuthProvider>(
          create: (context) => AuthProvider(
            authService: context.read<AuthService>(),
          )..bootstrap(),
        ),
      ],
      child: const ZooApp(),
    ),
  );
}
