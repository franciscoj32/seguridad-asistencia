class WorkPointSummary {
  WorkPointSummary({
    required this.id,
    required this.name,
    required this.type,
    required this.address,
    required this.latitude,
    required this.longitude,
    required this.allowedRadiusMeters,
  });

  final int id;
  final String name;
  final String type;
  final String address;
  final double latitude;
  final double longitude;
  final int allowedRadiusMeters;

  factory WorkPointSummary.fromJson(Map<String, dynamic> json) {
    return WorkPointSummary(
      id: json['id'] as int,
      name: (json['name'] ?? '') as String,
      type: (json['type'] ?? '') as String,
      address: (json['address'] ?? '') as String,
      latitude: double.tryParse('${json['latitude']}') ?? 0,
      longitude: double.tryParse('${json['longitude']}') ?? 0,
      allowedRadiusMeters: json['allowed_radius_meters'] as int? ?? 0,
    );
  }
}
