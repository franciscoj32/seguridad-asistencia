import '../../core/network/api_client.dart';
import '../models/attendance_mark_result.dart';
import '../models/attendance_record.dart';
import '../models/dashboard_data.dart';

class AgentService {
  AgentService(this._apiClient);

  final ApiClient _apiClient;

  Future<DashboardData> fetchDashboard(String token) async {
    final payload = await _apiClient.get('/agent/dashboard', token: token);
    return DashboardData.fromJson(payload);
  }

  Future<List<AttendanceRecord>> fetchAttendanceHistory(String token) async {
    final payload = await _apiClient.get('/agent/attendance-history', token: token);
    final data = (payload['data'] as List? ?? const [])
        .whereType<Map<String, dynamic>>()
        .map(AttendanceRecord.fromJson)
        .toList();

    return data;
  }

  Future<AttendanceMarkResult> markAttendance({
    required String token,
    required String type,
    required double latitude,
    required double longitude,
  }) async {
    final payload = await _apiClient.post(
      '/agent/$type',
      token: token,
      body: {
        'latitude': latitude,
        'longitude': longitude,
      },
    );

    return AttendanceMarkResult.fromJson(payload);
  }
}
