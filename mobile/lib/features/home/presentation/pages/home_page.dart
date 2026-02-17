import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';

class HomePage extends StatelessWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('HealthApp')),
      body: GridView.count(
        padding: const EdgeInsets.all(16),
        crossAxisCount: 2,
        mainAxisSpacing: 12,
        crossAxisSpacing: 12,
        children: [
          _NavCard(
            icon: Icons.store,
            label: 'Catalog',
            onTap: () => context.go(AppRouter.catalog),
          ),
          _NavCard(
            icon: Icons.shopping_cart,
            label: 'Cart',
            onTap: () => context.go(AppRouter.cart),
          ),
          _NavCard(
            icon: Icons.receipt_long,
            label: 'Orders',
            onTap: () => context.go(AppRouter.orders),
          ),
          _NavCard(
            icon: Icons.medication,
            label: 'Prescriptions',
            onTap: () => context.go(AppRouter.rx),
          ),
          _NavCard(
            icon: Icons.science,
            label: 'Labs',
            onTap: () => context.go(AppRouter.labs),
          ),
          _NavCard(
            icon: Icons.person,
            label: 'Profile',
            onTap: () => context.go(AppRouter.profile),
          ),
          _NavCard(
            icon: Icons.help_outline,
            label: 'Support',
            onTap: () => context.go(AppRouter.support),
          ),
        ],
      ),
    );
  }
}

class _NavCard extends StatelessWidget {
  const _NavCard({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 40, color: AppColors.primary),
            const SizedBox(height: 8),
            Text(label, style: Theme.of(context).textTheme.titleMedium),
          ],
        ),
      ),
    );
  }
}
