import 'package:dartz/dartz.dart';

import '../../../../core/errors/failures.dart';
import '../entities/user_entity.dart';

abstract class AuthRepository {
  Future<Either<Failure, UserEntity?>> getCurrentUser();
  Future<Either<Failure, (String token, UserEntity user)>> login(String email, String password);
  Future<Either<Failure, void>> sendOtp(String phone);
  Future<Either<Failure, (String token, UserEntity user)>> verifyOtp(String phone, String otp);
  Future<Either<Failure, void>> logout();
}
