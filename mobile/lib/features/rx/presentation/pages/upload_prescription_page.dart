import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/providers/core_providers.dart';
import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../../core/upload/upload_service.dart';

class UploadPrescriptionPage extends ConsumerStatefulWidget {
  const UploadPrescriptionPage({super.key});

  @override
  ConsumerState<UploadPrescriptionPage> createState() => _UploadPrescriptionPageState();
}

class _UploadPrescriptionPageState extends ConsumerState<UploadPrescriptionPage> {
  File? _pickedFile;
  bool _uploading = false;
  String? _error;

  Future<void> _pickImage() async {
    final upload = ref.read(uploadServiceProvider);
    final file = await upload.pickImage();
    if (file != null) setState(() { _pickedFile = file; _error = null; });
  }

  Future<void> _pickPdf() async {
    final upload = ref.read(uploadServiceProvider);
    final file = await upload.pickPdf();
    if (file != null) setState(() { _pickedFile = file; _error = null; });
  }

  Future<void> _upload() async {
    if (_pickedFile == null) return;
    setState(() { _uploading = true; _error = null; });
    try {
      final upload = ref.read(uploadServiceProvider);
      await upload.upload('/api/prescriptions/upload', _pickedFile!, fieldName: 'prescription');
      if (!mounted) return;
      context.pop();
      context.push(AppRouter.rx);
    } catch (e) {
      if (mounted) setState(() { _uploading = false; _error = e.toString(); });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Upload prescription'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Upload an image or PDF of your prescription.', style: Theme.of(context).textTheme.bodyLarge),
            const SizedBox(height: 24),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _uploading ? null : _pickImage,
                    icon: const Icon(Icons.image),
                    label: const Text('Gallery'),
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _uploading ? null : _pickPdf,
                    icon: const Icon(Icons.picture_as_pdf),
                    label: const Text('PDF'),
                  ),
                ),
              ],
            ),
            if (_pickedFile != null) ...[
              const SizedBox(height: 16),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.insert_drive_file),
                  title: Text(_pickedFile!.path.split(RegExp(r'[/\\]')).last),
                  trailing: IconButton(
                    icon: const Icon(Icons.close),
                    onPressed: () => setState(() => _pickedFile = null),
                  ),
                ),
              ),
            ],
            if (_error != null) ...[
              const SizedBox(height: 8),
              Text(_error!, style: TextStyle(color: AppColors.error, fontSize: 12)),
            ],
            const Spacer(),
            FilledButton(
              onPressed: (_pickedFile == null || _uploading) ? null : _upload,
              child: _uploading ? const SizedBox(height: 24, width: 24, child: CircularProgressIndicator(strokeWidth: 2)) : const Text('Upload'),
            ),
          ],
        ),
      ),
    );
  }
}
