import 'package:equatable/equatable.dart';

class OrderModel extends Equatable {
  const OrderModel({
    required this.id,
    required this.orderNumber,
    required this.status,
    this.statusLabel,
    this.timeline,
    this.total,
    this.itemsCount = 0,
    this.createdAt,
    this.addressSummary,
  });

  final int id;
  final String orderNumber;
  final String status;
  final String? statusLabel;
  final List<OrderStatusStep>? timeline;
  final double? total;
  final int itemsCount;
  final String? createdAt;
  final String? addressSummary;

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    List<OrderStatusStep>? steps;
    if (json['timeline'] != null) {
      steps = (json['timeline'] as List)
          .map((e) => OrderStatusStep.fromJson(e as Map<String, dynamic>))
          .toList();
    }
    return OrderModel(
      id: json['id'] as int,
      orderNumber: json['order_number'] as String? ?? json['id'].toString(),
      status: json['status'] as String? ?? 'pending',
      statusLabel: json['status_label'] as String?,
      timeline: steps,
      total: (json['total'] as num?)?.toDouble(),
      itemsCount: json['items_count'] as int? ?? 0,
      createdAt: json['created_at'] as String?,
      addressSummary: json['address_summary'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, orderNumber, status];
}

class OrderStatusStep extends Equatable {
  const OrderStatusStep({
    required this.status,
    required this.label,
    this.completedAt,
    this.isCompleted = false,
  });

  final String status;
  final String label;
  final String? completedAt;
  final bool isCompleted;

  factory OrderStatusStep.fromJson(Map<String, dynamic> json) {
    return OrderStatusStep(
      status: json['status'] as String? ?? '',
      label: json['label'] as String? ?? '',
      completedAt: json['completed_at'] as String?,
      isCompleted: json['is_completed'] as bool? ?? false,
    );
  }

  @override
  List<Object?> get props => [status, label, isCompleted];
}
