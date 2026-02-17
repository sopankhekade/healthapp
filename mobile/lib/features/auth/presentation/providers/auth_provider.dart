import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/network/dio_client.dart';
import '../../../../core/storage/secure_storage.dart';
import '../../data/repositories/auth_repository_impl.dart';
import '../../domain/entities/user_entity.dart';
import '../../domain/repositories/auth_repository.dart';

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  final dio = ref.watch(dioClientProvider).dio;
  final secure = ref.watch(secureStorageProvider);
  return AuthRepositoryImpl(dio, secure);
});

final authNotifierProvider =
    StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  final repo = ref.watch(authRepositoryProvider);
  final secure = ref.watch(secureStorageProvider);
  final dio = ref.watch(dioClientProvider);
  return AuthNotifier(repo, secure, dio);
});

class AuthNotifier extends StateNotifier<AuthState> {
  AuthNotifier(this._repo, this._secure, this._dio) : super(const AuthState.initial()) {
    checkAuth();
  }

  final AuthRepository _repo;
  final SecureStorage _secure;
  final DioClient _dio;

  Future<void> checkAuth() async {
    state = const AuthState.loading();
    try {
      final token = await _secure.getAccessToken();
      if (token == null || token.isEmpty) {
        state = const AuthState.unauthenticated();
        return;
      }
      _dio.setAuthToken(token);
      final user = await _repo.getCurrentUser();
      user.fold(
        (_) => state = const AuthState.unauthenticated(),
        (u) => state = u != null ? AuthState.authenticated(u) : const AuthState.unauthenticated(),
      );
    } catch (_) {
      state = const AuthState.unauthenticated();
    }
  }

  Future<void> login(String email, String password) async {
    state = const AuthState.loading();
    try {
      final result = await _repo.login(email, password);
      result.fold(
        (f) => state = AuthState.error(f.message),
        (pair) async {
          await _secure.setAccessToken(pair.$1);
          _dio.setAuthToken(pair.$1);
          state = AuthState.authenticated(pair.$2);
        },
      );
    } catch (e) {
      state = AuthState.error(e.toString());
    }
  }

  Future<void> sendOtp(String phone) async {
    state = const AuthState.loading();
    final result = await _repo.sendOtp(phone);
    result.fold(
      (f) => state = AuthState.error(f.message),
      (_) => state = const AuthState.unauthenticated(),
    );
  }

  Future<void> verifyOtp(String phone, String otp) async {
    state = const AuthState.loading();
    try {
      final result = await _repo.verifyOtp(phone, otp);
      result.fold(
        (f) => state = AuthState.error(f.message),
        (pair) async {
          await _secure.setAccessToken(pair.$1);
          _dio.setAuthToken(pair.$1);
          state = AuthState.authenticated(pair.$2);
        },
      );
    } catch (e) {
      state = AuthState.error(e.toString());
    }
  }

  void clearError() {
    if (state is _Error) state = const AuthState.unauthenticated();
  }

  Future<void> logout() async {
    await _repo.logout();
    await _secure.clearAll();
    _dio.clearAuthToken();
    state = const AuthState.unauthenticated();
  }
}

sealed class AuthState {
  const AuthState();
  bool get isAuthenticated => this is Authenticated;
  bool get isLoading => this is Loading;
  const factory AuthState.initial() = _Initial;
  const factory AuthState.loading() = _Loading;
  const factory AuthState.unauthenticated() = _Unauthenticated;
  factory AuthState.authenticated(UserEntity user) = Authenticated;
  factory AuthState.error(String message) = _Error;
}

class _Initial extends AuthState {
  const _Initial();
}

class _Loading extends AuthState {
  const _Loading();
}

class Authenticated extends AuthState {
  const Authenticated(this.user);
  final UserEntity user;
}

class _Unauthenticated extends AuthState {
  const _Unauthenticated();
}

class _Error extends AuthState {
  const _Error(this.message);
  final String message;
}
