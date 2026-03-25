import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../models/module_definition.dart';

class ModuleFormScreen extends StatefulWidget {
  const ModuleFormScreen({
    super.key,
    required this.definition,
    this.id,
    this.onBeforeSave,
  });

  final ModuleDefinition definition;
  final int? id;
  final Future<void> Function(Map<String, dynamic> values)? onBeforeSave;

  @override
  State<ModuleFormScreen> createState() => _ModuleFormScreenState();
}

class _ModuleFormScreenState extends State<ModuleFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  final Map<String, dynamic> _values = {};
  final Map<String, List<FieldOption>> _remoteOptions = {};

  bool _loading = false;

  @override
  void initState() {
    super.initState();
    for (final field in widget.definition.fields) {
      _controllers[field.key] = TextEditingController();
      if (field.type == ModuleFieldType.boolean) {
        _values[field.key] = false;
      }
    }
    _loadDependencies();
    if (widget.id != null) {
      _loadEntity();
    }
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _loadDependencies() async {
    for (final field in widget.definition.fields.where((f) => f.sourceEndpoint != null)) {
      try {
        final response = await ApiClient.dio.get(field.sourceEndpoint!);
        final list = List<Map<String, dynamic>>.from(response.data['data'] as List);
        final options = list
            .map(
              (item) => FieldOption(
                label: item[field.sourceLabel ?? 'nome']?.toString() ?? 'Sem nome',
                value: item[field.sourceValue ?? 'id'],
              ),
            )
            .toList();

        if (mounted) {
          setState(() {
            _remoteOptions[field.key] = options;
          });
        }
      } catch (_) {
        if (mounted) {
          setState(() {
            _remoteOptions[field.key] = [];
          });
        }
      }
    }
  }

  Future<void> _loadEntity() async {
    setState(() => _loading = true);

    try {
      final response = await ApiClient.dio.get('${widget.definition.endpoint}/${widget.id}');
      final data = Map<String, dynamic>.from(response.data['data'] as Map);

      for (final field in widget.definition.fields) {
        final value = data[field.key];
        if (value == null) continue;

        if (field.type == ModuleFieldType.boolean) {
          _values[field.key] = value == 1 || value == true;
        } else {
          _controllers[field.key]?.text = value.toString();
          _values[field.key] = value;
        }
      }
      if (mounted) {
        setState(() {});
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Erro ao carregar registro: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  dynamic _parseField(ModuleField field) {
    if (field.type == ModuleFieldType.boolean) {
      return (_values[field.key] == true) ? 1 : 0;
    }

    final raw = _controllers[field.key]?.text.trim() ?? '';
    if (raw.isEmpty) {
      return null;
    }

    switch (field.type) {
      case ModuleFieldType.number:
        return num.tryParse(raw) ?? raw;
      default:
        return raw;
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    final payload = <String, dynamic>{};
    for (final field in widget.definition.fields) {
      final value = _parseField(field);
      if (value != null) {
        payload[field.key] = value;
      }
    }

    setState(() => _loading = true);

    try {
      if (widget.onBeforeSave != null) {
        await widget.onBeforeSave!(payload);
      }

      if (widget.id == null) {
        await ApiClient.dio.post(widget.definition.endpoint, data: payload);
      } else {
        await ApiClient.dio.put('${widget.definition.endpoint}/${widget.id}', data: payload);
      }

      if (mounted) {
        Navigator.of(context).pop(true);
      }
    } on DioException catch (e) {
      final message = e.response?.data?['error']?.toString() ?? e.message;
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Erro ao salvar: $message')),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Erro ao salvar: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  List<FieldOption> _fieldOptions(ModuleField field) {
    if (field.options.isNotEmpty) {
      return field.options;
    }
    return _remoteOptions[field.key] ?? const [];
  }

  Widget _buildField(ModuleField field) {
    if (field.type == ModuleFieldType.boolean) {
      return SwitchListTile(
        value: _values[field.key] == true,
        title: Text(field.label),
        onChanged: field.readOnly
            ? null
            : (value) => setState(() => _values[field.key] = value),
      );
    }

    if (field.type == ModuleFieldType.dropdown) {
      final options = _fieldOptions(field);
      final currentValue = _controllers[field.key]?.text;
      final selected = options.any((item) => item.value.toString() == currentValue)
          ? options.firstWhere((item) => item.value.toString() == currentValue).value
          : null;

      return DropdownButtonFormField<dynamic>(
        value: selected,
        decoration: InputDecoration(labelText: field.label),
        items: options
            .map((opt) => DropdownMenuItem(value: opt.value, child: Text(opt.label)))
            .toList(),
        validator: field.required
            ? (value) => value == null ? 'Campo obrigatório' : null
            : null,
        onChanged: field.readOnly
            ? null
            : (value) {
                setState(() {
                  _controllers[field.key]?.text = value?.toString() ?? '';
                });
              },
      );
    }

    final isMultiline = field.type == ModuleFieldType.multiline;

    return TextFormField(
      controller: _controllers[field.key],
      readOnly: field.readOnly,
      keyboardType: field.type == ModuleFieldType.number
          ? TextInputType.number
          : (isMultiline ? TextInputType.multiline : TextInputType.text),
      maxLines: isMultiline ? 4 : 1,
      decoration: InputDecoration(
        labelText: field.required ? '${field.label} *' : field.label,
        hintText: field.hint,
      ),
      validator: field.required
          ? (value) => (value == null || value.trim().isEmpty)
              ? 'Campo obrigatório'
              : null
          : null,
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.id == null ? 'Novo ${widget.definition.title}' : 'Editar ${widget.definition.title}'),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : Form(
              key: _formKey,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  for (final field in widget.definition.fields) ...[
                    _buildField(field),
                    const SizedBox(height: 12),
                  ],
                  const SizedBox(height: 8),
                  FilledButton.icon(
                    onPressed: _save,
                    icon: const Icon(Icons.save),
                    label: const Text('Salvar'),
                  ),
                ],
              ),
            ),
    );
  }
}
