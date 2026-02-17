import 'dart:io';

import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:image_picker/image_picker.dart';

/// Picks image/PDF and uploads via multipart. Used by rx, profile, support, etc.
class UploadService {
  UploadService(this._dio);

  final Dio _dio;
  final ImagePicker _imagePicker = ImagePicker();

  /// Pick image from gallery or camera. Returns file path or null if cancelled.
  Future<File?> pickImage({ImageSource source = ImageSource.gallery}) async {
    final x = await _imagePicker.pickImage(source: source, imageQuality: 85);
    return x == null ? null : File(x.path);
  }

  /// Pick PDF (or other files) via file_picker.
  Future<File?> pickPdf() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['pdf'],
      withData: false,
    );
    if (result == null || result.files.isEmpty) return null;
    final path = result.files.single.path;
    return path != null ? File(path) : null;
  }

  /// Upload a single file to [url] with optional [fieldName] (default 'file').
  Future<Response<dynamic>> upload(
    String url,
    File file, {
    String fieldName = 'file',
    Map<String, String>? extraFields,
  }) async {
    final name = file.path.split(RegExp(r'[/\\]')).last;
    final formData = FormData.fromMap({
      fieldName: await MultipartFile.fromFile(file.path, filename: name),
      ...?extraFields,
    });
    return _dio.post<dynamic>(url, data: formData);
  }

  /// Upload multiple files in one request.
  Future<Response<dynamic>> uploadMultiple(
    String url,
    List<File> files, {
    String fieldName = 'files',
    Map<String, String>? extraFields,
  }) async {
    final multipart = await Future.wait(
      files.map((f) async {
        final name = f.path.split(RegExp(r'[/\\]')).last;
        return MultipartFile.fromFile(f.path, filename: name);
      }),
    );
    final formData = FormData.fromMap({
      fieldName: multipart,
      ...?extraFields,
    });
    return _dio.post<dynamic>(url, data: formData);
  }
}
