import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../data/models/attendance_mark_result.dart';
import '../../../data/models/geo_status.dart';

class AttendanceResultPage extends StatelessWidget {
  const AttendanceResultPage({
    super.key,
    required this.result,
    required this.geoStatus,
  });

  final AttendanceMarkResult result;
  final GeoStatus geoStatus;

  @override
  Widget build(BuildContext context) {
    final isSuccess = result.attendance.isSuccessful;
    final formatter = DateFormat('dd/MM/yyyy HH:mm');

    return Scaffold(
      appBar: AppBar(
        title: const Text('Resultado de marcacion'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: isSuccess ? const Color(0xFFDDF4E6) : const Color(0xFFF9DEDE),
              borderRadius: BorderRadius.circular(24),
            ),
            child: Column(
              children: [
                Icon(
                  isSuccess ? Icons.verified_rounded : Icons.warning_amber_rounded,
                  size: 54,
                  color: isSuccess ? const Color(0xFF1F6B68) : const Color(0xFFB33A3A),
                ),
                const SizedBox(height: 16),
                Text(
                  result.message,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          _ResultCard(
            title: 'Marcacion registrada',
            rows: [
              _ResultRow('Tipo', result.attendance.type == 'check_in' ? 'Ingreso' : 'Salida'),
              _ResultRow('Estado', _formatStatus(result.attendance.status)),
              _ResultRow('Fecha', formatter.format(result.attendance.markedAt)),
              _ResultRow('Distancia backend', '${result.attendance.distanceMeters.toStringAsFixed(2)} m'),
            ],
          ),
          const SizedBox(height: 16),
          _ResultCard(
            title: 'Ubicacion enviada',
            rows: [
              _ResultRow('Latitud', geoStatus.latitude.toStringAsFixed(6)),
              _ResultRow('Longitud', geoStatus.longitude.toStringAsFixed(6)),
              _ResultRow('Estimacion local', '${geoStatus.distanceMeters.toStringAsFixed(2)} m'),
              _ResultRow(
                'Estado local',
                geoStatus.isInsideAllowedRadius ? 'Dentro del radio' : 'Fuera del radio',
              ),
            ],
          ),
        ],
      ),
    );
  }

  String _formatStatus(String status) {
    switch (status) {
      case 'valid':
        return 'Valida';
      case 'manual':
        return 'Manual';
      case 'observed':
        return 'Observada';
      case 'out_of_range':
        return 'Fuera de zona';
      default:
        return 'Rechazada';
    }
  }
}

class _ResultCard extends StatelessWidget {
  const _ResultCard({
    required this.title,
    required this.rows,
  });

  final String title;
  final List<_ResultRow> rows;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 14),
            ...rows.map(
              (row) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        row.label,
                        style: const TextStyle(
                          color: Colors.black54,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    Expanded(
                      child: Text(
                        row.value,
                        textAlign: TextAlign.right,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ResultRow {
  const _ResultRow(this.label, this.value);

  final String label;
  final String value;
}
