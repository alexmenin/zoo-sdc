import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class ColaboradorFormScreen extends StatelessWidget {
  const ColaboradorFormScreen({super.key, this.id});

  final int? id;

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(definition: colaboradoresModule, id: id);
  }
}
