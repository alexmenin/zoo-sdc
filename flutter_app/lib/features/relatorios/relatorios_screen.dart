import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';

class RelatoriosScreen extends StatefulWidget {
  const RelatoriosScreen({super.key});

  @override
  State<RelatoriosScreen> createState() => _RelatoriosScreenState();
}

class _RelatoriosScreenState extends State<RelatoriosScreen> {
  bool _loading = true;
  String? _error;
  Map<String, dynamic> _resumo = const {};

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
      final response = await ApiClient.dio.get('/relatorios', queryParameters: {'tipo': 'resumo'});
      setState(() => _resumo = Map<String, dynamic>.from(response.data['data'] as Map));
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Widget _tile(String title, String key) {
    final value = _resumo[key] ?? 0;
    return Card(
      child: ListTile(
        title: Text(title),
        trailing: Text(
          value.toString(),
          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Relatórios'),
        actions: [
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    _tile('Animais ativos', 'animais_ativos'),
                    _tile('Agenda futura', 'agenda_proxima'),
                    _tile('Manutenções pendentes', 'manutencoes_pendentes'),
                    _tile('Procedimentos futuros', 'procedimentos_futuros'),
                  ],
                ),
    );
  }
}
