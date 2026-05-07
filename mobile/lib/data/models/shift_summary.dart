class ShiftSummary {
  ShiftSummary({
    required this.id,
    required this.name,
    this.startTime,
    this.endTime,
  });

  final int id;
  final String name;
  final String? startTime;
  final String? endTime;

  factory ShiftSummary.fromJson(Map<String, dynamic> json) {
    return ShiftSummary(
      id: json['id'] as int,
      name: (json['name'] ?? '') as String,
      startTime: json['start_time'] as String?,
      endTime: json['end_time'] as String?,
    );
  }
}
