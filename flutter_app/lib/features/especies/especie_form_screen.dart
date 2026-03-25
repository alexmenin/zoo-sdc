import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class EspecieFormScreen extends StatelessWidget {
  const EspecieFormScreen({super.key, this.id});

  final int? id;

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(definition: especiesModule, id: id);
  }
}
