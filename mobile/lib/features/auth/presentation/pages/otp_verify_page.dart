import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../providers/auth_provider.dart';

class OtpVerifyPage extends ConsumerStatefulWidget {
  const OtpVerifyPage({super.key, required this.phone});

  final String phone;

  @override
  ConsumerState<OtpVerifyPage> createState() => _OtpVerifyPageState();
}

class _OtpVerifyPageState extends ConsumerState<OtpVerifyPage> {
  final _otpController = TextEditingController();

  String get _phone => widget.phone;

  @override
  void dispose() {
    _otpController.dispose();
    super.dispose();
  }

  Future<void> _verify() async {
    final otp = _otpController.text.trim();
    if (otp.length < 4) return;
    await ref.read(authNotifierProvider.notifier).verifyOtp(widget.phone, otp);
    if (!mounted) return;
    final state = ref.read(authNotifierProvider);
    if (state.isAuthenticated) context.go(AppRouter.selectLocation);
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(authNotifierProvider);
    final error = state is _Error ? state.message : null;

    return Scaffold(
      appBar: AppBar(title: const Text('Verify OTP'), leading: BackButton(onPressed: () => context.go(AppRouter.login))),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Code sent to +91 ${widget.phone}', style: Theme.of(context).textTheme.bodyLarge),
              const SizedBox(height: 24),
              TextField(
                controller: _otpController,
                decoration: const InputDecoration(labelText: 'Enter OTP', hintText: '6-digit code'),
                keyboardType: TextInputType.number,
                maxLength: 6,
                textInputAction: TextInputAction.done,
                onSubmitted: (_) => _verify(),
              ),
              if (error != null) ...[
                const SizedBox(height: 8),
                Text(error, style: TextStyle(color: AppColors.error, fontSize: 12)),
              ],
              const SizedBox(height: 24),
              FilledButton(
                onPressed: state.isLoading ? null : _verify,
                child: state.isLoading
                    ? const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Text('Verify & Continue'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
