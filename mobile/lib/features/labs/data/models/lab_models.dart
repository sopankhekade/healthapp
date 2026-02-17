import 'package:equatable/equatable.dart';

class LabTestModel extends Equatable {
  const LabTestModel({
    required this.id,
    required this.name,
    this.description,
    this.price,
    this.category,
  });

  final int id;
  final String name;
  final String? description;
  final double? price;
  final String? category;

  factory LabTestModel.fromJson(Map<String, dynamic> json) {
    return LabTestModel(
      id: json['id'] as int,
      name: json['name'] as String,
      description: json['description'] as String?,
      price: (json['price'] as num?)?.toDouble(),
      category: json['category'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, name];
}

class LabPackageModel extends Equatable {
  const LabPackageModel({
    required this.id,
    required this.name,
    this.description,
    this.price,
    this.testsCount = 0,
  });

  final int id;
  final String name;
  final String? description;
  final double? price;
  final int testsCount;

  factory LabPackageModel.fromJson(Map<String, dynamic> json) {
    return LabPackageModel(
      id: json['id'] as int,
      name: json['name'] as String,
      description: json['description'] as String?,
      price: (json['price'] as num?)?.toDouble(),
      testsCount: json['tests_count'] as int? ?? 0,
    );
  }

  @override
  List<Object?> get props => [id, name];
}

class LabSlotModel extends Equatable {
  const LabSlotModel({
    required this.date,
    required this.time,
    required this.slotId,
    this.label,
  });

  final String date;
  final String time;
  final String slotId;
  final String? label;

  String get display => '$date $time';

  factory LabSlotModel.fromJson(Map<String, dynamic> json) {
    return LabSlotModel(
      date: json['date'] as String? ?? '',
      time: json['time'] as String? ?? '',
      slotId: json['slot_id'] as String? ?? json['id'].toString(),
      label: json['label'] as String?,
    );
  }

  @override
  List<Object?> get props => [date, time, slotId];
}

class LabReportModel extends Equatable {
  const LabReportModel({
    required this.id,
    required this.bookingId,
    this.testName,
    this.reportUrl,
    this.uploadedAt,
  });

  final int id;
  final int bookingId;
  final String? testName;
  final String? reportUrl;
  final String? uploadedAt;

  factory LabReportModel.fromJson(Map<String, dynamic> json) {
    return LabReportModel(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int? ?? 0,
      testName: json['test_name'] as String?,
      reportUrl: json['report_url'] as String? ?? json['signed_url'] as String?,
      uploadedAt: json['uploaded_at'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, bookingId];
}
