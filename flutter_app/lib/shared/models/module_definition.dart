import 'package:flutter/material.dart';

enum ModuleFieldType {
  text,
  multiline,
  number,
  dropdown,
  boolean,
  date,
  datetime,
}

class FieldOption {
  const FieldOption({required this.label, required this.value});

  final String label;
  final dynamic value;
}

class ModuleField {
  const ModuleField({
    required this.key,
    required this.label,
    this.type = ModuleFieldType.text,
    this.required = false,
    this.readOnly = false,
    this.hint,
    this.options = const <FieldOption>[],
    this.sourceEndpoint,
    this.sourceLabel,
    this.sourceValue,
  });

  final String key;
  final String label;
  final ModuleFieldType type;
  final bool required;
  final bool readOnly;
  final String? hint;
  final List<FieldOption> options;
  final String? sourceEndpoint;
  final String? sourceLabel;
  final String? sourceValue;
}

class ModuleDefinition {
  const ModuleDefinition({
    required this.title,
    required this.endpoint,
    required this.baseRoute,
    required this.permission,
    required this.titleKey,
    this.subtitleKey,
    this.fields = const <ModuleField>[],
  });

  final String title;
  final String endpoint;
  final String baseRoute;
  final String permission;
  final String titleKey;
  final String? subtitleKey;
  final List<ModuleField> fields;

  IconData get icon {
    switch (endpoint) {
      case '/animais':
        return Icons.pets;
      case '/colaboradores':
        return Icons.group;
      case '/recintos':
        return Icons.home_work;
      case '/especies':
        return Icons.biotech;
      case '/conveniados':
        return Icons.handshake;
      case '/alimentos':
        return Icons.restaurant;
      case '/procedimentos':
        return Icons.medical_services;
      case '/manutencoes':
        return Icons.build;
      case '/agenda':
        return Icons.calendar_month;
      case '/alimentacao':
        return Icons.feed;
      case '/interacao':
        return Icons.emoji_people;
      case '/dieta':
        return Icons.menu_book;
      case '/enriquecimento':
        return Icons.psychology;
      case '/relatorios':
        return Icons.analytics;
      default:
        return Icons.grid_view;
    }
  }
}
