import 'shift_summary.dart';
import 'work_point_summary.dart';

class AttendanceRecord {
  AttendanceRecord({
    required this.id,
    required this.type,
    required this.status,
    required this.source,
    required this.markedAt,
    required this.distanceMeters,
    required this.latitude,
    required this.longitude,
    this.reason,
    this.workPoint,
    this.shift,
  });

  final int id;
  final String type;
  final String status;
  final String source;
  final DateTime markedAt;
  final double distanceMeters;
  final double latitude;
  final double longitude;
  final String? reason;
  final WorkPointSummary? workPoint;
  final ShiftSummary? shift;

  bool get isSuccessful => status == 'valid' || status == 'manual' || status == 'observed';

  factory AttendanceRecord.fromJson(Map<String, dynamic> json) {
    return AttendanceRecord(
      id: json['id'] as int,
      type: (json['type'] ?? '') as String,
      status: (json['status'] ?? '') as String,
      source: (json['source'] ?? '') as String,
      markedAt: DateTime.parse(json['marked_at'] as String),
      distanceMeters: double.tryParse('${json['distance_meters']}') ?? 0,
      latitude: double.tryParse('${json['latitude']}') ?? 0,
      longitude: double.tryParse('${json['longitude']}') ?? 0,
      reason: json['reason'] as String?,
      workPoint: json['work_point'] is Map<String, dynamic>
          ? WorkPointSummary.fromJson(json['work_point'] as Map<String, dynamic>)
          : null,
      shift: json['shift'] is Map<String, dynamic>
          ? ShiftSummary.fromJson(json['shift'] as Map<String, dynamic>)
          : null,
    );
  }
}
