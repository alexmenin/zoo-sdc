import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_list_screen.dart';

class ManutencoesScreen extends StatelessWidget {
  const ManutencoesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return const ModuleListScreen(definition: manutencoesModule);
  }
}
