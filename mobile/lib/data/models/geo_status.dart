class GeoStatus {
  GeoStatus({
    required this.latitude,
    required this.longitude,
    required this.distanceMeters,
    required this.isInsideAllowedRadius,
  });

  final double latitude;
  final double longitude;
  final double distanceMeters;
  final bool isInsideAllowedRadius;
}
