import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../providers/auth_provider.dart';

class LoginPage extends ConsumerStatefulWidget {
  const LoginPage({super.key});

  @override
  ConsumerState<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends ConsumerState<LoginPage> {
  final _phoneController = TextEditingController();
  bool _loading = false;

  @override
  void dispose() {
    _phoneController.dispose();
    super.dispose();
  }

  Future<void> _sendOtp() async {
    final phone = _phoneController.text.trim();
    if (phone.length < 10) return;
    setState(() => _loading = true);
    ref.read(authNotifierProvider.notifier).clearError();
    await ref.read(authNotifierProvider.notifier).sendOtp(phone);
    if (!mounted) return;
    setState(() => _loading = false);
    final state = ref.read(authNotifierProvider);
    if (state is! _Error) context.go('${AppRouter.otpVerify}?phone=${Uri.encodeComponent(phone)}');
  }

  @override
  Widget build(BuildContext context) {
    final state = ref.watch(authNotifierProvider);
    final error = state is _Error ? state.message : null;

    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const SizedBox(height: 48),
              Icon(Icons.medical_services, size: 64, color: AppColors.primary),
              const SizedBox(height: 24),
              Text('Sign in with OTP', style: Theme.of(context).textTheme.headlineSmall),
              const SizedBox(height: 8),
              Text('Enter your mobile number to receive a one-time password.',
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: AppColors.onSurfaceVariant)),
              const SizedBox(height: 32),
              TextField(
                controller: _phoneController,
                decoration: const InputDecoration(
                  labelText: 'Mobile number',
                  hintText: '10-digit number',
                  prefixText: '+91 ',
                ),
                keyboardType: TextInputType.phone,
                maxLength: 10,
                textInputAction: TextInputAction.done,
                onSubmitted: (_) => _sendOtp(),
              ),
              if (error != null) ...[
                const SizedBox(height: 8),
                Text(error, style: TextStyle(color: AppColors.error, fontSize: 12)),
              ],
              const SizedBox(height: 24),
              FilledButton(
                onPressed: (_loading || state.isLoading) ? null : _sendOtp,
                child: (_loading || state.isLoading)
                    ? const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Text('Send OTP'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
