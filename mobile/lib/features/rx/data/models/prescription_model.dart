import 'package:equatable/equatable.dart';

class PrescriptionModel extends Equatable {
  const PrescriptionModel({
    required this.id,
    required this.status,
    this.statusLabel,
    this.imageUrl,
    this.uploadedAt,
    this.processedAt,
    this.notes,
  });

  final int id;
  final String status;
  final String? statusLabel;
  final String? imageUrl;
  final String? uploadedAt;
  final String? processedAt;
  final String? notes;

  factory PrescriptionModel.fromJson(Map<String, dynamic> json) {
    return PrescriptionModel(
      id: json['id'] as int,
      status: json['status'] as String? ?? 'pending',
      statusLabel: json['status_label'] as String?,
      imageUrl: json['image_url'] as String?,
      uploadedAt: json['uploaded_at'] as String?,
      processedAt: json['processed_at'] as String?,
      notes: json['notes'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, status];
}
