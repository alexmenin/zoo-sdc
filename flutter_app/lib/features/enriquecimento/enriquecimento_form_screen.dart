import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class EnriquecimentoFormScreen extends StatelessWidget {
  const EnriquecimentoFormScreen({super.key, this.id});

  final int? id;

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(definition: enriquecimentoModule, id: id);
  }
}
