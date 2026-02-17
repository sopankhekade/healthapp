import 'package:dartz/dartz.dart';
import 'package:dio/dio.dart';

import '../../../../core/errors/failures.dart';
import '../../../../core/storage/secure_storage.dart';
import '../../domain/entities/user_entity.dart';
import '../../domain/repositories/auth_repository.dart';
import '../models/user_model.dart';

class AuthRepositoryImpl implements AuthRepository {
  AuthRepositoryImpl(this._dio, this._secure);

  final Dio _dio;
  final SecureStorage _secure;

  @override
  Future<Either<Failure, UserEntity?>> getCurrentUser() async {
    try {
      final response = await _dio.get<Map<String, dynamic>>('/api/user');
      if (response.statusCode == 200 && response.data != null) {
        return Right(UserModel.fromJson(response.data!));
      }
      return const Right(null);
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) return const Right(null);
      return Left(ServerFailure(e.message ?? 'Request failed'));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, (String token, UserEntity user)>> login(String email, String password) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(
        '/api/login',
        data: {'email': email, 'password': password},
      );
      if (response.statusCode != 200 || response.data == null) {
        return Left(ServerFailure('Invalid response'));
      }
      final data = response.data!;
      final token = data['token'] as String? ?? data['access_token'] as String?;
      if (token == null || token.isEmpty) {
        return Left(AuthFailure('No token in response'));
      }
      UserEntity user;
      if (data['user'] != null) {
        user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      } else {
        _dio.options.headers['Authorization'] = 'Bearer $token';
        final userRes = await _dio.get<Map<String, dynamic>>('/api/user');
        if (userRes.data == null) return Left(AuthFailure('Could not load user'));
        user = UserModel.fromJson(userRes.data!);
      }
      return Right((token, user));
    } on DioException catch (e) {
      final msg = e.response?.data is Map
          ? (e.response!.data as Map)['message']?.toString()
          : null;
      return Left(AuthFailure(msg ?? e.message ?? 'Login failed'));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> sendOtp(String phone) async {
    try {
      await _dio.post('/api/send-otp', data: {'phone': phone});
      return const Right(null);
    } on DioException catch (e) {
      final msg = e.response?.data is Map ? (e.response!.data as Map)['message']?.toString() : null;
      return Left(AuthFailure(msg ?? e.message ?? 'Failed to send OTP'));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, (String token, UserEntity user)>> verifyOtp(String phone, String otp) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(
        '/api/verify-otp',
        data: {'phone': phone, 'otp': otp},
      );
      if (response.statusCode != 200 || response.data == null) {
        return Left(ServerFailure('Invalid response'));
      }
      final data = response.data!;
      final token = data['token'] as String? ?? data['access_token'] as String?;
      if (token == null || token.isEmpty) return Left(AuthFailure('No token'));
      UserEntity user;
      if (data['user'] != null) {
        user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      } else {
        _dio.options.headers['Authorization'] = 'Bearer $token';
        final userRes = await _dio.get<Map<String, dynamic>>('/api/user');
        if (userRes.data == null) return Left(AuthFailure('Could not load user'));
        user = UserModel.fromJson(userRes.data!);
      }
      return Right((token, user));
    } on DioException catch (e) {
      final msg = e.response?.data is Map ? (e.response!.data as Map)['message']?.toString() : null;
      return Left(AuthFailure(msg ?? e.message ?? 'Invalid OTP'));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> logout() async {
    try {
      await _secure.clearAll();
      return const Right(null);
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }
}
