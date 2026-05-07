import 'package:flutter/material.dart';

import '../../../core/config/app_config.dart';
import '../../../core/network/api_client.dart';
import '../../../data/models/auth_session.dart';
import '../../../data/services/agent_service.dart';
import '../../../data/services/auth_service.dart';
import '../../auth/presentation/login_page.dart';
import '../../home/presentation/agent_home_page.dart';

class SessionGate extends StatefulWidget {
  const SessionGate({super.key});

  @override
  State<SessionGate> createState() => _SessionGateState();
}

class _SessionGateState extends State<SessionGate> {
  late final ApiClient _apiClient;
  late final AuthService _authService;
  late final AgentService _agentService;
  late final Future<AuthSession?> _sessionFuture;

  @override
  void initState() {
    super.initState();
    _apiClient = ApiClient(baseUrl: AppConfig.apiBaseUrl);
    _authService = AuthService(_apiClient);
    _agentService = AgentService(_apiClient);
    _sessionFuture = _authService.restoreSession();
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<AuthSession?>(
      future: _sessionFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const _SplashScreen();
        }

        final session = snapshot.data;

        if (session == null) {
          return LoginPage(
            authService: _authService,
            agentService: _agentService,
          );
        }

        return AgentHomePage(
          session: session,
          authService: _authService,
          agentService: _agentService,
        );
      },
    );
  }
}

class _SplashScreen extends StatelessWidget {
  const _SplashScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: CircularProgressIndicator(),
      ),
    );
  }
}
