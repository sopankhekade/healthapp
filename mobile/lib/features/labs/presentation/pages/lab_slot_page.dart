import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../data/models/lab_models.dart';
import '../providers/labs_provider.dart';

class LabSlotPage extends ConsumerStatefulWidget {
  const LabSlotPage({super.key});

  @override
  ConsumerState<LabSlotPage> createState() => _LabSlotPageState();
}

class _LabSlotPageState extends ConsumerState<LabSlotPage> {
  LabSlotModel? _selectedSlot;

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(labSlotsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Select slot'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: async.when(
        data: (list) => list.isEmpty
            ? const Center(child: Text('No slots available'))
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                itemBuilder: (_, i) {
                  final slot = list[i];
                  final selected = _selectedSlot?.slotId == slot.slotId;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: RadioListTile<LabSlotModel>(
                      value: slot,
                      groupValue: _selectedSlot,
                      onChanged: (s) => setState(() => _selectedSlot = s),
                      title: Text(slot.display),
                      subtitle: slot.label != null ? Text(slot.label!) : null,
                    ),
                  );
                },
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: _selectedSlot == null ? null : () => context.push(AppRouter.labBooking),
            child: const Text('Continue to booking'),
          ),
        ),
      ),
    );
  }
}
