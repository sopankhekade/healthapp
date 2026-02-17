import 'package:equatable/equatable.dart';

class AddressModel extends Equatable {
  const AddressModel({
    required this.id,
    required this.label,
    required this.line1,
    this.line2,
    required this.city,
    required this.pincode,
    this.state,
    required this.phone,
    this.isDefault = false,
  });

  final int id;
  final String label;
  final String line1;
  final String? line2;
  final String city;
  final String pincode;
  final String? state;
  final String phone;
  final bool isDefault;

  String get fullAddress => [line1, line2, '$city $pincode'].where((e) => e.isNotEmpty).join(', ');

  factory AddressModel.fromJson(Map<String, dynamic> json) {
    return AddressModel(
      id: json['id'] as int,
      label: json['label'] as String? ?? 'Home',
      line1: json['line1'] as String? ?? json['address_line1'] as String? ?? '',
      line2: json['line2'] as String? ?? json['address_line2'] as String?,
      city: json['city'] as String? ?? '',
      pincode: json['pincode'] as String? ?? '',
      state: json['state'] as String?,
      phone: json['phone'] as String? ?? '',
      isDefault: json['is_default'] as bool? ?? false,
    );
  }

  @override
  List<Object?> get props => [id, label, line1, city, pincode];
}
