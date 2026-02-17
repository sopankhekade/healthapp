import 'package:equatable/equatable.dart';

class LocationModel extends Equatable {
  const LocationModel({
    required this.city,
    required this.pincode,
    this.state,
  });

  final String city;
  final String pincode;
  final String? state;

  String get display => '$city - $pincode';

  @override
  List<Object?> get props => [city, pincode, state];
}
