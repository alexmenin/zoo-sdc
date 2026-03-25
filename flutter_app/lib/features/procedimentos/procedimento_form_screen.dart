import 'package:flutter/material.dart';

import '../../core/api/api_client.dart';
import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class ProcedimentoFormScreen extends StatelessWidget {
  const ProcedimentoFormScreen({super.key, this.id});

  final int? id;

  Future<void> _validateMicrochip(Map<String, dynamic> values) async {
    final animalValue = values['animal_id'];
    final suffix = values['microchip_suffix']?.toString().trim();

    if (animalValue == null || suffix == null || suffix.isEmpty) {
      return;
    }

    final animalId = int.tryParse(animalValue.toString());
    if (animalId == null) {
      throw Exception('Animal inválido para validação de microchip');
    }

    final response = await ApiClient.dio.get(
      '/animais',
      queryParameters: {'microchip_suffix': suffix},
    );

    final data = List<Map<String, dynamic>>.from(response.data['data'] as List);
    final match = data.any((item) => item['id'] == animalId);
    if (!match) {
      throw Exception('Os 4 últimos dígitos do microchip não correspondem ao animal selecionado.');
    }
  }

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(
      definition: procedimentosModule,
      id: id,
      onBeforeSave: _validateMicrochip,
    );
  }
}

