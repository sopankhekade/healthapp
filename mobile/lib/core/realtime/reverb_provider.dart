import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../constants/app_constants.dart';
import 'reverb_client.dart';

final reverbClientProvider = Provider<ReverbClient>((ref) {
  final client = ReverbClient(wsUrl: AppConstants.wsBaseUrl);
  ref.onDispose(() => client.dispose());
  return client;
});
