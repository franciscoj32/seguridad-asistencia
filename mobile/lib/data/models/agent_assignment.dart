import 'shift_summary.dart';
import 'work_point_summary.dart';

class AgentAssignment {
  AgentAssignment({
    required this.id,
    required this.assignedFrom,
    this.assignedUntil,
    required this.isActive,
    required this.workPoint,
    this.shift,
  });

  final int id;
  final DateTime assignedFrom;
  final DateTime? assignedUntil;
  final bool isActive;
  final WorkPointSummary workPoint;
  final ShiftSummary? shift;

  factory AgentAssignment.fromJson(Map<String, dynamic> json) {
    return AgentAssignment(
      id: json['id'] as int,
      assignedFrom: DateTime.parse(json['assigned_from'] as String),
      assignedUntil: json['assigned_until'] == null
          ? null
          : DateTime.parse(json['assigned_until'] as String),
      isActive: json['is_active'] as bool? ?? false,
      workPoint: WorkPointSummary.fromJson(
        json['work_point'] as Map<String, dynamic>,
      ),
      shift: json['shift'] == null
          ? null
          : ShiftSummary.fromJson(json['shift'] as Map<String, dynamic>),
    );
  }
}
