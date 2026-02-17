import 'package:dio/dio.dart';

import 'api_interceptors.dart';

/// Dio client with base URL and interceptors (auth, logging, error handling).
class DioClient {
  DioClient({
    required String baseUrl,
    String? authToken,
    void Function(String)? onTokenRefreshed,
  })  : _baseUrl = baseUrl,
        _dio = Dio(
          BaseOptions(
            baseUrl: baseUrl,
            connectTimeout: const Duration(seconds: 15),
            receiveTimeout: const Duration(seconds: 15),
            sendTimeout: const Duration(seconds: 15),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          ),
        ) {
    _dio.interceptors.addAll([
      AuthInterceptor(initialToken: authToken, onTokenRefreshed: onTokenRefreshed),
      LogInterceptor(requestBody: true, responseBody: true),
      ErrorInterceptor(),
    ]);
  }

  final String _baseUrl;
  late final Dio _dio;

  Dio get dio => _dio;
  String get baseUrl => _baseUrl;

  void setAuthToken(String token) {
    _dio.options.headers['Authorization'] = 'Bearer $token';
  }

  void clearAuthToken() {
    _dio.options.headers.remove('Authorization');
  }
}
