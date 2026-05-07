import 'attendance_record.dart';

class AttendanceMarkResult {
  AttendanceMarkResult({
    required this.message,
    required this.attendance,
  });

  final String message;
  final AttendanceRecord attendance;

  factory AttendanceMarkResult.fromJson(Map<String, dynamic> json) {
    return AttendanceMarkResult(
      message: (json['message'] ?? '') as String,
      attendance: AttendanceRecord.fromJson(
        json['attendance'] as Map<String, dynamic>,
      ),
    );
  }
}
