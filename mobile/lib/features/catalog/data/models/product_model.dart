import 'package:equatable/equatable.dart';

class ProductModel extends Equatable {
  const ProductModel({
    required this.id,
    required this.name,
    this.slug,
    this.description,
    this.imageUrl,
    this.price,
    this.mrp,
    this.unit,
    this.inStock = true,
    this.category,
  });

  final int id;
  final String name;
  final String? slug;
  final String? description;
  final String? imageUrl;
  final double? price;
  final double? mrp;
  final String? unit;
  final bool inStock;
  final String? category;

  double? get discountPercent =>
      (mrp != null && price != null && mrp! > 0)
          ? ((mrp! - price!) / mrp! * 100)
          : null;

  factory ProductModel.fromJson(Map<String, dynamic> json) {
    return ProductModel(
      id: json['id'] as int,
      name: json['name'] as String,
      slug: json['slug'] as String?,
      description: json['description'] as String?,
      imageUrl: json['image_url'] as String? ?? json['image'] as String?,
      price: (json['price'] as num?)?.toDouble(),
      mrp: (json['mrp'] as num?)?.toDouble(),
      unit: json['unit'] as String?,
      inStock: json['in_stock'] as bool? ?? true,
      category: json['category'] as String?,
    );
  }

  @override
  List<Object?> get props => [id, name, price, mrp];
}
