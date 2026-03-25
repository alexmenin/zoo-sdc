import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';

import '../../core/api/api_client.dart';
import '../../core/auth/auth_provider.dart';
import '../../shared/models/module_definition.dart';
import '../../shared/utils/module_definitions.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _data = const {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final response = await ApiClient.dio.get('/dashboard');
      setState(() {
        _data = Map<String, dynamic>.from(response.data['data'] as Map);
      });
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  int _len(String key) {
    final list = _data[key];
    if (list is List) return list.length;
    return 0;
  }

  Widget _metricCard(String label, String key, IconData icon) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            Icon(icon, size: 34),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(label, style: const TextStyle(fontWeight: FontWeight.w600)),
                  const SizedBox(height: 6),
                  Text(
                    _len(key).toString(),
                    style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<ModuleDefinition> _allowedModules(AuthProvider auth) {
    return allModules.where((module) => auth.hasPermission(module.permission)).toList();
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final modules = _allowedModules(auth);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Zoo S.D.C - Dashboard'),
        actions: [
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
          IconButton(
            onPressed: () async => auth.logout(),
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      Text('Olá, ${auth.userLabel}', style: Theme.of(context).textTheme.titleLarge),
                      const SizedBox(height: 12),
                      LayoutBuilder(
                        builder: (context, constraints) {
                          final wide = constraints.maxWidth > 700;
                          return GridView.count(
                            crossAxisCount: wide ? 4 : 2,
                            shrinkWrap: true,
                            physics: const NeverScrollableScrollPhysics(),
                            childAspectRatio: wide ? 2.3 : 1.8,
                            children: [
                              _metricCard('Animais interação', 'animais_interacao', Icons.pets),
                              _metricCard('Agendamentos', 'agendamentos', Icons.calendar_month),
                              _metricCard('Procedimentos', 'procedimentos_pendentes', Icons.medical_services),
                              _metricCard('Manutenções', 'manutencoes', Icons.build),
                            ],
                          );
                        },
                      ),
                      const SizedBox(height: 20),
                      Text('Módulos', style: Theme.of(context).textTheme.titleLarge),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 10,
                        runSpacing: 10,
                        children: [
                          for (final module in modules)
                            ActionChip(
                              avatar: Icon(module.icon, size: 18),
                              label: Text(module.title),
                              onPressed: () => context.push(module.baseRoute),
                            ),
                          if (auth.hasPermission('perm_relatorios'))
                            ActionChip(
                              avatar: const Icon(Icons.analytics, size: 18),
                              label: const Text('Relatórios'),
                              onPressed: () => context.push('/relatorios'),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
    );
  }
}
