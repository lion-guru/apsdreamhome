abstract class Failure {
  const Failure(this.message);
  
  final String message;

  @override
  String toString() => message;
}

class ServerFailure extends Failure {
  const ServerFailure(super.message);
}

class NetworkFailure extends Failure {
  const NetworkFailure(super.message);
}

class DatabaseFailure extends Failure {
  const DatabaseFailure(super.message);
}

class ValidationFailure extends Failure {
  /// Per-field server errors (400/422 envelopes with `field_errors`), so
  /// forms can render them inline instead of a generic snackbar.
  final Map<String, String> fieldErrors;

  const ValidationFailure(super.message, {this.fieldErrors = const {}});
}

class AuthenticationFailure extends Failure {
  const AuthenticationFailure(super.message);
}

class SyncFailure extends Failure {
  const SyncFailure(super.message);
}

class PermissionFailure extends Failure {
  const PermissionFailure(super.message);
}

class UnknownFailure extends Failure {
  const UnknownFailure(super.message);
}
