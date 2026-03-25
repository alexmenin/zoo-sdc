import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_list_screen.dart';

class DietaScreen extends StatelessWidget {
  const DietaScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return const ModuleListScreen(definition: dietaModule);
  }
}
