import 'package:dio/dio.dart';

/// Adds Bearer token to requests. Optionally refresh token and retry.
class AuthInterceptor extends Interceptor {
  AuthInterceptor({String? initialToken, this.onTokenRefreshed}) {
    if (initialToken != null && initialToken.isNotEmpty) {
      _token = initialToken;
    }
  }

  String? _token;
  final void Function(String)? onTokenRefreshed;

  void setToken(String? token) {
    _token = token;
  }

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    if (_token != null && _token!.isNotEmpty) {
      options.headers['Authorization'] = 'Bearer $_token';
    }
    handler.next(options);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    if (err.response?.statusCode == 401 && onTokenRefreshed != null) {
      // Optional: trigger refresh, then retry
      // final newToken = await refreshToken();
      // if (newToken != null) { onTokenRefreshed!(newToken); ... retry }
    }
    handler.next(err);
  }
}

/// Logs requests and responses in debug.
class LogInterceptor extends Interceptor {
  LogInterceptor({this.requestBody = false, this.responseBody = false});

  final bool requestBody;
  final bool responseBody;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    assert(() {
      // ignore: avoid_print
      print('[Dio] ${options.method} ${options.uri}');
      if (requestBody && options.data != null) {
        // ignore: avoid_print
        print('[Dio] Request body: ${options.data}');
      }
      return true;
    }());
    handler.next(options);
  }

  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) {
    assert(() {
      if (responseBody) {
        // ignore: avoid_print
        print('[Dio] Response ${response.statusCode}: ${response.data}');
      }
      return true;
    }());
    handler.next(response);
  }
}

/// Maps Dio errors to a consistent format. Use [ErrorInterceptor.userMessage] for UI.
class ErrorInterceptor extends Interceptor {
  @override
  void onError(DioException err, ErrorInterceptorHandler handler) {
    handler.next(err);
  }

  static String userMessage(DioException err) => _message(err);

  static String _message(DioException err) {
    switch (err.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
        return 'Connection timeout. Please try again.';
      case DioExceptionType.connectionError:
        return 'No internet connection.';
      case DioExceptionType.badResponse:
        final status = err.response?.statusCode;
        final data = err.response?.data;
        if (data is Map && data['message'] != null) {
          return data['message'].toString();
        }
        if (status != null) {
          if (status == 401) return 'Session expired. Please sign in again.';
          if (status == 404) return 'Resource not found.';
          if (status >= 500) return 'Server error. Please try again later.';
        }
        return err.message ?? 'Request failed.';
      default:
        return err.message ?? 'Something went wrong.';
    }
  }
}
