import 'package:flutter/material.dart';

import '../../shared/utils/module_definitions.dart';
import '../../shared/widgets/module_list_screen.dart';

class RecintosScreen extends StatelessWidget {
  const RecintosScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return const ModuleListScreen(definition: recintosModule);
  }
}
