import 'auth_user.dart';

class AuthSession {
  AuthSession({
    required this.token,
    required this.user,
  });

  final String token;
  final AuthUser user;
}
