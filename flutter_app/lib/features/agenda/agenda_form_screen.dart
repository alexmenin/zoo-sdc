import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_form_screen.dart';

class AgendaFormScreen extends StatelessWidget {
  const AgendaFormScreen({super.key, this.id});

  final int? id;

  @override
  Widget build(BuildContext context) {
    return ModuleFormScreen(definition: agendaModule, id: id);
  }
}
