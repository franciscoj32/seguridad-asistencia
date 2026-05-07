import 'dart:async';
import 'dart:math' as math;

import 'package:geolocator/geolocator.dart';

import '../models/geo_status.dart';
import '../models/work_point_summary.dart';

class LocationService {
  Future<GeoStatus> getGeoStatus(WorkPointSummary workPoint) async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      throw const LocationException(
        'Activa el servicio de ubicacion para poder marcar asistencia.',
      );
    }

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }

    if (permission == LocationPermission.denied) {
      throw const LocationException(
        'Se requiere permiso de ubicacion para continuar.',
      );
    }

    if (permission == LocationPermission.deniedForever) {
      throw const LocationException(
        'La ubicacion fue bloqueada permanentemente. Habilitala desde configuracion.',
      );
    }

    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.best,
      ),
    ).timeout(
      const Duration(seconds: 12),
      onTimeout: () {
        throw const LocationException(
          'La ubicacion tardó demasiado en responder. Intenta actualizar nuevamente.',
        );
      },
    );

    final distance = _calculateDistanceMeters(
      position.latitude,
      position.longitude,
      workPoint.latitude,
      workPoint.longitude,
    );

    return GeoStatus(
      latitude: position.latitude,
      longitude: position.longitude,
      distanceMeters: distance,
      isInsideAllowedRadius: distance <= workPoint.allowedRadiusMeters,
    );
  }

  double _calculateDistanceMeters(
    double startLatitude,
    double startLongitude,
    double endLatitude,
    double endLongitude,
  ) {
    const earthRadiusMeters = 6371000.0;

    final latitudeDelta = _toRadians(endLatitude - startLatitude);
    final longitudeDelta = _toRadians(endLongitude - startLongitude);

    final a = math.pow(math.sin(latitudeDelta / 2), 2) +
        math.cos(_toRadians(startLatitude)) *
            math.cos(_toRadians(endLatitude)) *
            math.pow(math.sin(longitudeDelta / 2), 2);

    final c = 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a));

    return earthRadiusMeters * c;
  }

  double _toRadians(double degrees) => degrees * (math.pi / 180);
}

class LocationException implements Exception {
  const LocationException(this.message);

  final String message;

  @override
  String toString() => message;
}
