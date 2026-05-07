import 'agent_assignment.dart';
import 'attendance_record.dart';

class DashboardData {
  DashboardData({
    required this.assignment,
    required this.lastAttendance,
    required this.hasOpenCheckIn,
  });

  final AgentAssignment? assignment;
  final AttendanceRecord? lastAttendance;
  final bool hasOpenCheckIn;

  factory DashboardData.fromJson(Map<String, dynamic> json) {
    return DashboardData(
      assignment: json['assignment'] == null
          ? null
          : AgentAssignment.fromJson(json['assignment'] as Map<String, dynamic>),
      lastAttendance: json['last_attendance'] == null
          ? null
          : AttendanceRecord.fromJson(
              json['last_attendance'] as Map<String, dynamic>,
            ),
      hasOpenCheckIn: json['has_open_check_in'] as bool? ?? false,
    );
  }
}
