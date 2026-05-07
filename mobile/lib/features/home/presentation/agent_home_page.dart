import 'dart:async';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../core/network/api_exception.dart';
import '../../../data/models/auth_session.dart';
import '../../../data/models/attendance_record.dart';
import '../../../data/models/dashboard_data.dart';
import '../../../data/models/geo_status.dart';
import '../../../data/services/agent_service.dart';
import '../../../data/services/auth_service.dart';
import '../../../data/services/location_service.dart';
import '../../attendance/presentation/attendance_result_page.dart';
import '../../auth/presentation/login_page.dart';

class AgentHomePage extends StatefulWidget {
  const AgentHomePage({
    super.key,
    required this.session,
    required this.authService,
    required this.agentService,
  });

  final AuthSession session;
  final AuthService authService;
  final AgentService agentService;

  @override
  State<AgentHomePage> createState() => _AgentHomePageState();
}

class _AgentHomePageState extends State<AgentHomePage> {
  final _locationService = LocationService();

  DashboardData? _dashboard;
  List<AttendanceRecord> _history = const [];
  GeoStatus? _geoStatus;
  bool _loading = true;
  bool _markingAttendance = false;
  bool _loadingGeo = false;
  String? _errorMessage;
  String? _geoErrorMessage;

  @override
  void initState() {
    super.initState();
    _loadData(refreshLocation: true);
  }

  Future<void> _loadData({bool refreshLocation = false}) async {
    setState(() {
      _loading = true;
      _errorMessage = null;
    });

    try {
      final dashboard = await widget.agentService.fetchDashboard(widget.session.token);
      final history = await widget.agentService.fetchAttendanceHistory(widget.session.token);

      if (!mounted) {
        return;
      }

      setState(() {
        _dashboard = dashboard;
        _history = history.take(8).toList();
        _loading = false;
      });

      if (refreshLocation && dashboard.assignment != null) {
        unawaited(_refreshGeoStatus(showErrorsInline: true));
      }
    } on ApiException catch (error) {
      setState(() {
        _errorMessage = error.message;
      });
    } catch (_) {
      setState(() {
        _errorMessage = 'No se pudo cargar la informacion del agente.';
      });
    } finally {
      if (mounted && _loading) {
        setState(() {
          _loading = false;
        });
      }
    }
  }

  Future<void> _refreshGeoStatus({bool showErrorsInline = false}) async {
    final assignment = _dashboard?.assignment;
    if (assignment == null) {
      return;
    }

    setState(() {
      _loadingGeo = true;
      if (showErrorsInline) {
        _geoErrorMessage = null;
      }
    });

    try {
      final geoStatus = await _locationService.getGeoStatus(assignment.workPoint);

      if (!mounted) {
        return;
      }

      setState(() {
        _geoStatus = geoStatus;
        _geoErrorMessage = null;
      });
    } on LocationException catch (error) {
      if (!mounted) {
        return;
      }

      setState(() {
        _geoErrorMessage = error.message;
      });
    } catch (_) {
      if (!mounted) {
        return;
      }

      setState(() {
        _geoErrorMessage = 'No se pudo obtener la ubicacion actual.';
      });
    } finally {
      if (mounted) {
        setState(() {
          _loadingGeo = false;
        });
      }
    }
  }

  Future<void> _markAttendance(String type) async {
    final assignment = _dashboard?.assignment;
    if (assignment == null) {
      setState(() {
        _geoErrorMessage = 'No tienes una asignacion activa para marcar asistencia.';
      });
      return;
    }

    setState(() {
      _markingAttendance = true;
      _geoErrorMessage = null;
    });

    try {
      final geoStatus = await _locationService.getGeoStatus(assignment.workPoint);
      final result = await widget.agentService.markAttendance(
        token: widget.session.token,
        type: type,
        latitude: geoStatus.latitude,
        longitude: geoStatus.longitude,
      );

      if (!mounted) {
        return;
      }

      setState(() {
        _geoStatus = geoStatus;
      });

      await Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => AttendanceResultPage(
            result: result,
            geoStatus: geoStatus,
          ),
        ),
      );

      await _loadData(refreshLocation: false);
    } on LocationException catch (error) {
      setState(() {
        _geoErrorMessage = error.message;
      });
    } on ApiException catch (error) {
      setState(() {
        _geoErrorMessage = error.message;
      });
    } catch (_) {
      setState(() {
        _geoErrorMessage = 'No se pudo registrar la marcacion.';
      });
    } finally {
      if (mounted) {
        setState(() {
          _markingAttendance = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    await widget.authService.logout(widget.session.token);

    if (!mounted) {
      return;
    }

    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(
        builder: (_) => LoginPage(
          authService: widget.authService,
          agentService: widget.agentService,
        ),
      ),
      (_) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final hasOpenCheckIn = _dashboard?.hasOpenCheckIn == true;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Panel del agente'),
        actions: [
          IconButton(
            onPressed: _logout,
            icon: const Icon(Icons.logout),
            tooltip: 'Cerrar sesion',
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _loadData(refreshLocation: true),
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            _HeaderCard(name: widget.session.user.name),
            const SizedBox(height: 16),
            if (_loading)
              const Padding(
                padding: EdgeInsets.only(top: 40),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_errorMessage != null)
              _InfoCard(
                title: 'No fue posible cargar el panel',
                subtitle: _errorMessage!,
                color: theme.colorScheme.error,
              )
            else ...[
              _AssignmentCard(dashboard: _dashboard),
              const SizedBox(height: 16),
              _GeoCard(
                geoStatus: _geoStatus,
                isLoading: _loadingGeo,
                errorMessage: _geoErrorMessage,
                onRefresh: () => _refreshGeoStatus(showErrorsInline: true),
              ),
              const SizedBox(height: 16),
              _ActionCard(
                hasOpenCheckIn: hasOpenCheckIn,
                isBusy: _markingAttendance,
                onCheckIn: () => _markAttendance('check-in'),
                onCheckOut: () => _markAttendance('check-out'),
              ),
              const SizedBox(height: 16),
              _StatusCard(dashboard: _dashboard),
              const SizedBox(height: 16),
              _HistoryCard(history: _history),
            ],
          ],
        ),
      ),
    );
  }
}

class _HeaderCard extends StatelessWidget {
  const _HeaderCard({required this.name});

  final String name;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Container(
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(24),
        gradient: const LinearGradient(
          colors: [Color(0xFF111519), Color(0xFF214440), Color(0xFFC9932D)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Hola, $name',
            style: theme.textTheme.headlineSmall?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Tu asistencia siempre se valida desde el servidor. Esta app solo orienta, obtiene GPS y envia la marcacion al backend.',
            style: theme.textTheme.bodyMedium?.copyWith(
              color: Colors.white.withValues(alpha: 0.9),
              height: 1.45,
            ),
          ),
        ],
      ),
    );
  }
}

class _AssignmentCard extends StatelessWidget {
  const _AssignmentCard({required this.dashboard});

  final DashboardData? dashboard;

  @override
  Widget build(BuildContext context) {
    final assignment = dashboard?.assignment;

    if (assignment == null) {
      return const _InfoCard(
        title: 'Sin asignacion activa',
        subtitle: 'Aun no tienes un punto activo para marcar asistencia.',
      );
    }

    final shift = assignment.shift;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Punto asignado actual',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
            ),
            const SizedBox(height: 12),
            Text(
              assignment.workPoint.name,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 22),
            ),
            const SizedBox(height: 8),
            Text(assignment.workPoint.address),
            const SizedBox(height: 8),
            Wrap(
              spacing: 10,
              runSpacing: 10,
              children: [
                _MetaChip('Tipo', _formatType(assignment.workPoint.type)),
                _MetaChip('Radio', '${assignment.workPoint.allowedRadiusMeters} m'),
                if (shift != null)
                  _MetaChip(
                    'Turno',
                    '${shift.name} ${shift.startTime ?? ''} ${shift.endTime ?? ''}'.trim(),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  String _formatType(String type) {
    switch (type) {
      case 'hospital':
        return 'Hospital';
      case 'building':
        return 'Edificio';
      case 'condominium':
        return 'Condominio';
      case 'office':
        return 'Oficina';
      default:
        return 'Otro';
    }
  }
}

class _GeoCard extends StatelessWidget {
  const _GeoCard({
    required this.geoStatus,
    required this.isLoading,
    required this.errorMessage,
    required this.onRefresh,
  });

  final GeoStatus? geoStatus;
  final bool isLoading;
  final String? errorMessage;
  final VoidCallback onRefresh;

  @override
  Widget build(BuildContext context) {
    final hasData = geoStatus != null;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Ubicacion actual',
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
                  ),
                ),
                IconButton(
                  onPressed: isLoading ? null : onRefresh,
                  icon: const Icon(Icons.my_location),
                  tooltip: 'Actualizar ubicacion',
                ),
              ],
            ),
            if (isLoading)
              const Padding(
                padding: EdgeInsets.only(top: 10),
                child: LinearProgressIndicator(),
              )
            else if (errorMessage != null)
              Padding(
                padding: const EdgeInsets.only(top: 10),
                child: Text(
                  errorMessage!,
                  style: const TextStyle(
                    color: Color(0xFFB33A3A),
                    fontWeight: FontWeight.w600,
                  ),
                ),
              )
            else if (hasData)
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const SizedBox(height: 12),
                  _MetaRow(
                    label: 'Latitud',
                    value: geoStatus!.latitude.toStringAsFixed(6),
                  ),
                  _MetaRow(
                    label: 'Longitud',
                    value: geoStatus!.longitude.toStringAsFixed(6),
                  ),
                  _MetaRow(
                    label: 'Distancia estimada',
                    value: '${geoStatus!.distanceMeters.toStringAsFixed(2)} m',
                  ),
                  _MetaRow(
                    label: 'Estado local',
                    value: geoStatus!.isInsideAllowedRadius
                        ? 'Dentro del radio permitido'
                        : 'Fuera del radio permitido',
                  ),
                ],
              )
            else
              const Padding(
                padding: EdgeInsets.only(top: 10),
                child: Text(
                  'Actualiza tu ubicacion para estimar si estas dentro del punto asignado.',
                ),
              ),
          ],
        ),
      ),
    );
  }
}

class _ActionCard extends StatelessWidget {
  const _ActionCard({
    required this.hasOpenCheckIn,
    required this.isBusy,
    required this.onCheckIn,
    required this.onCheckOut,
  });

  final bool hasOpenCheckIn;
  final bool isBusy;
  final VoidCallback onCheckIn;
  final VoidCallback onCheckOut;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Marcacion',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
            ),
            const SizedBox(height: 12),
            Text(
              hasOpenCheckIn
                  ? 'Tienes un ingreso abierto. El siguiente paso esperado es marcar salida.'
                  : 'No tienes ingreso abierto. El siguiente paso esperado es marcar ingreso.',
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: isBusy ? null : onCheckIn,
                    icon: isBusy
                        ? const SizedBox(
                            height: 16,
                            width: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(Icons.login),
                    label: const Text('Marcar ingreso'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: isBusy ? null : onCheckOut,
                    icon: const Icon(Icons.logout),
                    label: const Text('Marcar salida'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _StatusCard extends StatelessWidget {
  const _StatusCard({required this.dashboard});

  final DashboardData? dashboard;

  @override
  Widget build(BuildContext context) {
    final lastAttendance = dashboard?.lastAttendance;
    final formatter = DateFormat('dd/MM/yyyy HH:mm');

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Estado operativo',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
            ),
            const SizedBox(height: 14),
            _MetaRow(
              label: 'Ingreso abierto',
              value: dashboard?.hasOpenCheckIn == true ? 'Si' : 'No',
            ),
            _MetaRow(
              label: 'Ultima marcacion',
              value: lastAttendance == null
                  ? 'Sin registros'
                  : '${_formatAttendanceType(lastAttendance.type)} - ${formatter.format(lastAttendance.markedAt)}',
            ),
            _MetaRow(
              label: 'Ultimo estado',
              value: lastAttendance == null ? 'Sin estado' : _formatStatus(lastAttendance.status),
            ),
            if (lastAttendance != null)
              _MetaRow(
                label: 'Distancia registrada',
                value: '${lastAttendance.distanceMeters.toStringAsFixed(2)} m',
              ),
          ],
        ),
      ),
    );
  }

  String _formatAttendanceType(String type) => type == 'check_in' ? 'Ingreso' : 'Salida';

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

class _HistoryCard extends StatelessWidget {
  const _HistoryCard({required this.history});

  final List<AttendanceRecord> history;

  @override
  Widget build(BuildContext context) {
    final formatter = DateFormat('dd/MM HH:mm');

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Historial reciente',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18),
            ),
            const SizedBox(height: 14),
            if (history.isEmpty)
              const Text('Todavia no hay asistencias registradas para este agente.')
            else
              ...history.map(
                (item) => Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      CircleAvatar(
                        radius: 18,
                        backgroundColor: item.isSuccessful
                            ? const Color(0xFFD6F0E1)
                            : const Color(0xFFF5D5D5),
                        child: Icon(
                          item.type == 'check_in' ? Icons.login : Icons.logout,
                          size: 18,
                          color: item.isSuccessful
                              ? const Color(0xFF1F6B68)
                              : const Color(0xFFB33A3A),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${item.type == 'check_in' ? 'Ingreso' : 'Salida'} - ${formatter.format(item.markedAt)}',
                              style: const TextStyle(fontWeight: FontWeight.w700),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              '${_formatStatus(item.status)} - ${item.distanceMeters.toStringAsFixed(2)} m',
                              style: const TextStyle(color: Colors.black54),
                            ),
                            if (item.workPoint != null)
                              Text(
                                item.workPoint!.name,
                                style: const TextStyle(color: Colors.black45),
                              ),
                          ],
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

class _InfoCard extends StatelessWidget {
  const _InfoCard({
    required this.title,
    required this.subtitle,
    this.color,
  });

  final String title;
  final String subtitle;
  final Color? color;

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
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: 18,
                color: color,
              ),
            ),
            const SizedBox(height: 8),
            Text(subtitle),
          ],
        ),
      ),
    );
  }
}

class _MetaChip extends StatelessWidget {
  const _MetaChip(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: const Color(0xFFF7F1E3),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Text(
        '$label: $value',
        style: const TextStyle(fontWeight: FontWeight.w600),
      ),
    );
  }
}

class _MetaRow extends StatelessWidget {
  const _MetaRow({
    required this.label,
    required this.value,
  });

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                fontWeight: FontWeight.w600,
                color: Colors.black54,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}
