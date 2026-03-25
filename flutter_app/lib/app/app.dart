import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../core/auth/auth_provider.dart';
import '../features/agenda/agenda_form_screen.dart';
import '../features/agenda/agenda_screen.dart';
import '../features/alimentacao/alimentacao_repteis_form_screen.dart';
import '../features/alimentacao/alimentacao_repteis_screen.dart';
import '../features/alimentos/alimento_form_screen.dart';
import '../features/alimentos/alimentos_screen.dart';
import '../features/animais/animal_form_screen.dart';
import '../features/animais/animais_list_screen.dart';
import '../features/auth/login_screen.dart';
import '../features/colaboradores/colaborador_form_screen.dart';
import '../features/colaboradores/colaboradores_screen.dart';
import '../features/conveniados/conveniado_form_screen.dart';
import '../features/conveniados/conveniados_screen.dart';
import '../features/dashboard/dashboard_screen.dart';
import '../features/dieta/dieta_form_screen.dart';
import '../features/dieta/dieta_screen.dart';
import '../features/enriquecimento/enriquecimento_form_screen.dart';
import '../features/enriquecimento/enriquecimento_screen.dart';
import '../features/especies/especie_form_screen.dart';
import '../features/especies/especies_screen.dart';
import '../features/interacao/interacao_form_screen.dart';
import '../features/interacao/interacao_screen.dart';
import '../features/manutencoes/manutencao_form_screen.dart';
import '../features/manutencoes/manutencoes_screen.dart';
import '../features/procedimentos/procedimento_form_screen.dart';
import '../features/procedimentos/procedimentos_screen.dart';
import '../features/recintos/recinto_form_screen.dart';
import '../features/recintos/recintos_screen.dart';
import '../features/relatorios/relatorios_screen.dart';
import 'theme.dart';

class ZooApp extends StatelessWidget {
  const ZooApp({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    final router = GoRouter(
      initialLocation: '/dashboard',
      refreshListenable: auth,
      redirect: (context, state) {
        if (!auth.ready) {
          return '/splash';
        }

        final goingToLogin = state.matchedLocation == '/login';
        if (!auth.authenticated && !goingToLogin) {
          return '/login';
        }

        if (auth.authenticated && goingToLogin) {
          return '/dashboard';
        }

        if (state.matchedLocation == '/splash') {
          return auth.authenticated ? '/dashboard' : '/login';
        }

        return null;
      },
      routes: [
        GoRoute(
          path: '/splash',
          builder: (_, __) => const _SplashScreen(),
        ),
        GoRoute(
          path: '/login',
          builder: (_, __) => const LoginScreen(),
        ),
        GoRoute(
          path: '/dashboard',
          builder: (_, __) => const DashboardScreen(),
        ),
        GoRoute(path: '/animais', builder: (_, __) => const AnimaisListScreen()),
        GoRoute(path: '/animais/novo', builder: (_, __) => const AnimalFormScreen()),
        GoRoute(
          path: '/animais/:id',
          builder: (_, state) => AnimalFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/colaboradores', builder: (_, __) => const ColaboradoresScreen()),
        GoRoute(path: '/colaboradores/novo', builder: (_, __) => const ColaboradorFormScreen()),
        GoRoute(
          path: '/colaboradores/:id',
          builder: (_, state) => ColaboradorFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/recintos', builder: (_, __) => const RecintosScreen()),
        GoRoute(path: '/recintos/novo', builder: (_, __) => const RecintoFormScreen()),
        GoRoute(
          path: '/recintos/:id',
          builder: (_, state) => RecintoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/especies', builder: (_, __) => const EspeciesScreen()),
        GoRoute(path: '/especies/novo', builder: (_, __) => const EspecieFormScreen()),
        GoRoute(
          path: '/especies/:id',
          builder: (_, state) => EspecieFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/conveniados', builder: (_, __) => const ConveniadosScreen()),
        GoRoute(path: '/conveniados/novo', builder: (_, __) => const ConveniadoFormScreen()),
        GoRoute(
          path: '/conveniados/:id',
          builder: (_, state) => ConveniadoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/alimentos', builder: (_, __) => const AlimentosScreen()),
        GoRoute(path: '/alimentos/novo', builder: (_, __) => const AlimentoFormScreen()),
        GoRoute(
          path: '/alimentos/:id',
          builder: (_, state) => AlimentoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/procedimentos', builder: (_, __) => const ProcedimentosScreen()),
        GoRoute(path: '/procedimentos/novo', builder: (_, __) => const ProcedimentoFormScreen()),
        GoRoute(
          path: '/procedimentos/:id',
          builder: (_, state) => ProcedimentoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/manutencoes', builder: (_, __) => const ManutencoesScreen()),
        GoRoute(path: '/manutencoes/novo', builder: (_, __) => const ManutencaoFormScreen()),
        GoRoute(
          path: '/manutencoes/:id',
          builder: (_, state) => ManutencaoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/agenda', builder: (_, __) => const AgendaScreen()),
        GoRoute(path: '/agenda/novo', builder: (_, __) => const AgendaFormScreen()),
        GoRoute(
          path: '/agenda/:id',
          builder: (_, state) => AgendaFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/alimentacao', builder: (_, __) => const AlimentacaoRepteisScreen()),
        GoRoute(path: '/alimentacao/novo', builder: (_, __) => const AlimentacaoRepteisFormScreen()),
        GoRoute(
          path: '/alimentacao/:id',
          builder: (_, state) => AlimentacaoRepteisFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/interacao', builder: (_, __) => const InteracaoScreen()),
        GoRoute(path: '/interacao/novo', builder: (_, __) => const InteracaoFormScreen()),
        GoRoute(
          path: '/interacao/:id',
          builder: (_, state) => InteracaoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/dieta', builder: (_, __) => const DietaScreen()),
        GoRoute(path: '/dieta/novo', builder: (_, __) => const DietaFormScreen()),
        GoRoute(
          path: '/dieta/:id',
          builder: (_, state) => DietaFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/enriquecimento', builder: (_, __) => const EnriquecimentoScreen()),
        GoRoute(path: '/enriquecimento/novo', builder: (_, __) => const EnriquecimentoFormScreen()),
        GoRoute(
          path: '/enriquecimento/:id',
          builder: (_, state) => EnriquecimentoFormScreen(id: int.parse(state.pathParameters['id']!)),
        ),
        GoRoute(path: '/relatorios', builder: (_, __) => const RelatoriosScreen()),
      ],
    );

    return MaterialApp.router(
      debugShowCheckedModeBanner: false,
      title: 'Zoo S.D.C',
      theme: AppTheme.light,
      routerConfig: router,
    );
  }
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(child: CircularProgressIndicator()),
    );
  }
}
