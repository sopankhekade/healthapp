import 'dart:async';
import 'dart:convert';

import 'package:web_socket_channel/web_socket_channel.dart';

/// WebSocket client for Laravel Reverb (or any WS endpoint).
/// Reverb can use Pusher protocol; this is a simple raw WS client for custom events.
class ReverbClient {
  ReverbClient({
    required this.wsUrl,
    this.pingInterval = const Duration(seconds: 30),
  });

  final String wsUrl;
  final Duration pingInterval;
  WebSocketChannel? _channel;
  StreamSubscription? _subscription;
  Timer? _pingTimer;
  bool _closed = false;

  final _eventController = StreamController<ReverbMessage>.broadcast();
  Stream<ReverbMessage> get events => _eventController.stream;

  void connect() {
    if (_channel != null) return;
    _closed = false;
    _channel = WebSocketChannel.connect(Uri.parse(wsUrl));
    _subscription = _channel!.stream.listen(
      _onData,
      onError: _onError,
      onDone: _onDone,
      cancelOnError: false,
    );
    _startPing();
  }

  void _onData(dynamic data) {
    if (data is! String) return;
    try {
      final json = jsonDecode(data) as Map<String, dynamic>?;
      if (json != null) {
        _eventController.add(ReverbMessage.fromJson(json));
      }
    } catch (_) {
      _eventController.add(ReverbMessage(event: 'raw', data: data));
    }
  }

  void _onError(Object error, StackTrace st) {
    _eventController.addError(error, st);
  }

  void _onDone() {
    _stopPing();
    _subscription?.cancel();
    _channel = null;
    _subscription = null;
    if (!_closed) {
      // Optional: reconnect with backoff
    }
  }

  void _startPing() {
    _pingTimer?.cancel();
    _pingTimer = Timer.periodic(pingInterval, (_) => send('ping', null));
  }

  void _stopPing() {
    _pingTimer?.cancel();
    _pingTimer = null;
  }

  void send(String event, Object? data) {
    final payload = jsonEncode({'event': event, 'data': data});
    _channel?.sink.add(payload);
  }

  void disconnect() {
    _closed = true;
    _stopPing();
    _subscription?.cancel();
    _channel?.sink.close();
    _channel = null;
    _subscription = null;
  }

  void dispose() {
    disconnect();
    _eventController.close();
  }
}

class ReverbMessage {
  ReverbMessage({required this.event, this.data});

  final String event;
  final Object? data;

  factory ReverbMessage.fromJson(Map<String, dynamic> json) {
    return ReverbMessage(
      event: json['event'] as String? ?? 'unknown',
      data: json['data'],
    );
  }
}
