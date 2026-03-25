import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class AlimentacaoRepteisFormScreen extends StatelessWidget {
  const AlimentacaoRepteisFormScreen({super.key, this.id});

  final int? id;

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(definition: alimentacaoModule, id: id);
  }
}
