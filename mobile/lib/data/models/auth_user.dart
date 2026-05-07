class AuthUser {
  AuthUser({
    required this.id,
    required this.name,
    required this.roles,
    this.email,
    this.username,
    this.phone,
    required this.isActive,
  });

  final int id;
  final String name;
  final String? email;
  final String? username;
  final String? phone;
  final List<String> roles;
  final bool isActive;

  bool get isAgent => roles.contains('agent');

  factory AuthUser.fromJson(Map<String, dynamic> json) {
    return AuthUser(
      id: json['id'] as int,
      name: (json['name'] ?? '') as String,
      email: json['email'] as String?,
      username: json['username'] as String?,
      phone: json['phone'] as String?,
      roles: ((json['roles'] as List?) ?? const [])
          .map((item) => item.toString())
          .toList(),
      isActive: json['is_active'] as bool? ?? false,
    );
  }
}
