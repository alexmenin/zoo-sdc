import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../core/api/api_client.dart';
import '../models/module_definition.dart';

class ModuleListScreen extends StatefulWidget {
  const ModuleListScreen({super.key, required this.definition});

  final ModuleDefinition definition;

  @override
  State<ModuleListScreen> createState() => _ModuleListScreenState();
}

class _ModuleListScreenState extends State<ModuleListScreen> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _items = const [];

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
      final response = await ApiClient.dio.get(widget.definition.endpoint);
      final list = List<Map<String, dynamic>>.from(response.data['data'] as List);
      setState(() => _items = list);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _remove(int id) async {
    try {
      await ApiClient.dio.delete('${widget.definition.endpoint}/$id');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Registro removido.')),
        );
      }
      await _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Erro ao remover: $e')),
      );
    }
  }

  String _title(Map<String, dynamic> item) {
    final value = item[widget.definition.titleKey];
    if (value == null || value.toString().isEmpty) {
      return 'ID ${item['id']}';
    }
    return value.toString();
  }

  String? _subtitle(Map<String, dynamic> item) {
    final key = widget.definition.subtitleKey;
    if (key == null) return null;
    final value = item[key];
    if (value == null || value.toString().isEmpty) return null;
    return value.toString();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.definition.title),
        actions: [
          IconButton(
            onPressed: _load,
            icon: const Icon(Icons.refresh),
            tooltip: 'Atualizar',
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : _items.isEmpty
                  ? const Center(child: Text('Nenhum registro encontrado.'))
                  : ListView.separated(
                      padding: const EdgeInsets.all(12),
                      itemCount: _items.length,
                      separatorBuilder: (_, __) => const Divider(height: 1),
                      itemBuilder: (context, index) {
                        final item = _items[index];
                        final id = item['id'] as int;
                        return ListTile(
                          leading: Icon(widget.definition.icon),
                          title: Text(_title(item)),
                          subtitle: _subtitle(item) != null
                              ? Text(_subtitle(item)!)
                              : null,
                          onTap: () => context.push('${widget.definition.baseRoute}/$id').then((_) => _load()),
                          trailing: IconButton(
                            icon: const Icon(Icons.delete_outline),
                            onPressed: () => _remove(id),
                          ),
                        );
                      },
                    ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('${widget.definition.baseRoute}/novo').then((_) => _load()),
        label: const Text('Novo'),
        icon: const Icon(Icons.add),
      ),
    );
  }
}
