import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';

/// Handles Firebase Cloud Messaging: init, token, foreground/background handlers.
/// Call [init] after Firebase.initializeApp().
class PushService {
  PushService() : _messaging = FirebaseMessaging.instance;

  final FirebaseMessaging _messaging;

  /// Initialize FCM and request permission. Returns FCM token for backend.
  static Future<PushService> init({
    void Function(String token)? onToken,
    void Function(RemoteMessage message)? onForegroundMessage,
  }) async {
    await Firebase.initializeApp();
    final service = PushService();
    await service._requestPermission();
    final token = await service._messaging.getToken();
    if (token != null) onToken?.call(token);
    _onTokenRefresh(onToken);
    FirebaseMessaging.onMessage.listen((msg) => onForegroundMessage?.call(msg));
    FirebaseMessaging.onMessageOpenedApp.listen((msg) {
      // Handle notification tap: e.g. navigate to order/chat
    });
    return service;
  }

  static void _onTokenRefresh(void Function(String token)? onToken) {
    FirebaseMessaging.instance.onTokenRefresh.listen((token) => onToken?.call(token));
  }

  Future<void> _requestPermission() async {
    final settings = await _messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );
    if (settings.authorizationStatus == AuthorizationStatus.denied) {
      // Optional: show in-app prompt
    }
  }

  Future<String?> getToken() => _messaging.getToken();

  Future<void> subscribeToTopic(String topic) => _messaging.subscribeToTopic(topic);
  Future<void> unsubscribeFromTopic(String topic) => _messaging.unsubscribeFromTopic(topic);
}

/// Must be top-level for background handler.
@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  // Handle data when app was terminated and opened via notification.
}
