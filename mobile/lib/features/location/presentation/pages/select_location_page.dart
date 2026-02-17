import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/models/location_model.dart';
import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../providers/location_provider.dart';

class SelectLocationPage extends ConsumerStatefulWidget {
  const SelectLocationPage({super.key});

  @override
  ConsumerState<SelectLocationPage> createState() => _SelectLocationPageState();
}

class _SelectLocationPageState extends ConsumerState<SelectLocationPage> {
  late TextEditingController _cityController;
  late TextEditingController _pincodeController;

  @override
  void initState() {
    super.initState();
    final loc = ref.read(locationNotifierProvider);
    _cityController = TextEditingController(text: loc.city);
    _pincodeController = TextEditingController(text: loc.pincode);
  }

  @override
  void dispose() {
    _cityController.dispose();
    _pincodeController.dispose();
    super.dispose();
  }

  Future<void> _saveAndContinue() async {
    final city = _cityController.text.trim();
    final pincode = _pincodeController.text.trim();
    if (city.isEmpty || pincode.isEmpty) return;
    await ref.read(locationNotifierProvider.notifier).setLocation(LocationModel(city: city, pincode: pincode));
    if (!mounted) return;
    context.go(AppRouter.home);
  }

  @override
  Widget build(BuildContext context) {
    final location = ref.watch(locationNotifierProvider);

    return Scaffold(
      appBar: AppBar(title: const Text('Select location')),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Delivery location', style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 16),
              TextField(
                controller: _cityController,
                decoration: const InputDecoration(labelText: 'City', hintText: 'e.g. Mumbai'),
              ),
              const SizedBox(height: 16),
              TextField(
                controller: _pincodeController,
                decoration: const InputDecoration(labelText: 'Pincode', hintText: '6-digit pincode'),
                keyboardType: TextInputType.number,
                maxLength: 6,
              ),
              const SizedBox(height: 24),
              FilledButton(
                onPressed: _saveAndContinue,
                child: const Text('Continue'),
              ),
              const SizedBox(height: 16),
              Text('Current: ${location.display}', style: Theme.of(context).textTheme.bodySmall),
            ],
          ),
        ),
      ),
    );
  }
}
