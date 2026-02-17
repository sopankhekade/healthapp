import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../catalog/presentation/pages/catalog_page.dart';
import '../../../labs/presentation/pages/labs_page.dart';
import '../../../orders/presentation/pages/orders_page.dart';
import '../../../profile/presentation/pages/profile_page.dart';

class HomeShellPage extends ConsumerStatefulWidget {
  const HomeShellPage({super.key});

  @override
  ConsumerState<HomeShellPage> createState() => _HomeShellPageState();
}

class _HomeShellPageState extends ConsumerState<HomeShellPage> {
  int _index = 0;

  static const _tabs = [
    _TabItem(Icons.medication, 'Medicines'),
    _TabItem(Icons.science, 'Labs'),
    _TabItem(Icons.receipt_long, 'Orders'),
    _TabItem(Icons.person, 'Profile'),
  ];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _index,
        children: const [
          CatalogPage(),
          LabsPage(),
          OrdersPage(),
          ProfilePage(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: _tabs.map((t) => NavigationDestination(icon: Icon(t.icon), label: t.label)).toList(),
      ),
      appBar: AppBar(
        title: Text(_tabs[_index].label),
        actions: [
          if (_index == 0)
            IconButton(
              icon: const Icon(Icons.location_on_outlined),
              onPressed: () => context.push(AppRouter.selectLocation),
            ),
          if (_index == 0)
            IconButton(
              icon: const Icon(Icons.shopping_cart_outlined),
              onPressed: () => context.push(AppRouter.cart),
            ),
        ],
      ),
    );
  }
}

class _TabItem {
  const _TabItem(this.icon, this.label);
  final IconData icon;
  final String label;
}
