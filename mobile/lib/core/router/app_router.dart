import 'package:go_router/go_router.dart';

import '../../features/auth/presentation/pages/splash_page.dart';
import '../../features/auth/presentation/pages/login_page.dart';
import '../../features/auth/presentation/pages/otp_verify_page.dart';
import '../../features/location/presentation/pages/select_location_page.dart';
import '../../features/home/presentation/pages/home_shell_page.dart';
import '../../features/catalog/presentation/pages/catalog_page.dart';
import '../../features/catalog/presentation/pages/product_detail_page.dart';
import '../../features/catalog/presentation/pages/substitutes_page.dart';
import '../../features/cart/presentation/pages/cart_page.dart';
import '../../features/cart/presentation/pages/address_list_page.dart';
import '../../features/cart/presentation/pages/checkout_page.dart';
import '../../features/cart/presentation/pages/payment_page.dart';
import '../../features/orders/presentation/pages/orders_page.dart';
import '../../features/orders/presentation/pages/order_tracking_page.dart';
import '../../features/rx/presentation/pages/rx_page.dart';
import '../../features/rx/presentation/pages/upload_prescription_page.dart';
import '../../features/rx/presentation/pages/rx_status_page.dart';
import '../../features/labs/presentation/pages/labs_page.dart';
import '../../features/labs/presentation/pages/lab_tests_page.dart';
import '../../features/labs/presentation/pages/lab_slot_page.dart';
import '../../features/labs/presentation/pages/lab_booking_page.dart';
import '../../features/labs/presentation/pages/lab_reports_page.dart';
import '../../features/labs/presentation/pages/report_viewer_page.dart';
import '../../features/profile/presentation/pages/profile_page.dart';
import '../../features/support/presentation/pages/support_page.dart';
import '../../features/support/presentation/pages/chat_page.dart';

class AppRouter {
  static const String splash = '/';
  static const String login = '/login';
  static const String otpVerify = '/otp-verify';
  static const String selectLocation = '/location';
  static const String home = '/home';
  static const String catalog = '/catalog';
  static const String cart = '/cart';
  static const String addressList = '/address';
  static const String checkout = '/checkout';
  static const String payment = '/payment';
  static const String orders = '/orders';
  static const String rx = '/rx';
  static const String uploadPrescription = '/rx/upload';
  static const String labs = '/labs';
  static const String labTests = '/labs/tests';
  static const String labSlot = '/labs/slot';
  static const String labBooking = '/labs/booking';
  static const String labReports = '/labs/reports';
  static const String profile = '/profile';
  static const String support = '/support';

  static GoRouter create() {
    return GoRouter(
      initialLocation: splash,
      debugLogDiagnostics: true,
      routes: [
        GoRoute(path: splash, builder: (_, __) => const SplashPage()),
        GoRoute(path: login, builder: (_, __) => const LoginPage()),
        GoRoute(path: otpVerify, builder: (_, state) => OtpVerifyPage(phone: state.uri.queryParameters['phone'] ?? '')),
        GoRoute(path: selectLocation, builder: (_, __) => const SelectLocationPage()),
        GoRoute(path: home, builder: (_, __) => const HomeShellPage()),
        GoRoute(
          path: catalog,
          builder: (_, __) => Scaffold(
            appBar: AppBar(title: const Text('Medicines')),
            body: const CatalogPage(),
          ),
        ),
        GoRoute(
          path: '/product/:id',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return ProductDetailPage(productId: id);
          },
        ),
        GoRoute(
          path: '/product/:id/substitutes',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return SubstitutesPage(productId: id);
          },
        ),
        GoRoute(path: cart, builder: (_, __) => const CartPage()),
        GoRoute(path: addressList, builder: (_, __) => const AddressListPage()),
        GoRoute(path: checkout, builder: (_, __) => const CheckoutPage()),
        GoRoute(
          path: payment,
          builder: (_, state) {
            final extra = state.extra as Map<String, dynamic>?;
            return PaymentPage(
              orderId: extra?['order_id'] as int? ?? 0,
              orderNumber: extra?['order_number'] as String? ?? '',
              totalAmount: (extra?['total_amount'] as num?)?.toDouble() ?? 0,
            );
          },
        ),
        GoRoute(
          path: orders,
          builder: (_, __) => Scaffold(
            appBar: AppBar(title: const Text('Orders')),
            body: const OrdersPage(),
          ),
        ),
        GoRoute(
          path: '/orders/:id/track',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return OrderTrackingPage(orderId: id);
          },
        ),
        GoRoute(path: rx, builder: (_, __) => const RxPage()),
        GoRoute(path: uploadPrescription, builder: (_, __) => const UploadPrescriptionPage()),
        GoRoute(
          path: '/rx/:id/status',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return RxStatusPage(rxId: id);
          },
        ),
        GoRoute(path: labs, builder: (_, __) => const LabsPage()),
        GoRoute(path: labTests, builder: (_, __) => const LabTestsPage()),
        GoRoute(path: labSlot, builder: (_, __) => const LabSlotPage()),
        GoRoute(path: labBooking, builder: (_, __) => const LabBookingPage()),
        GoRoute(path: labReports, builder: (_, __) => const LabReportsPage()),
        GoRoute(
          path: '/labs/report/:id',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return ReportViewerPage(reportId: id);
          },
        ),
        GoRoute(
          path: profile,
          builder: (_, __) => Scaffold(
            appBar: AppBar(title: const Text('Profile')),
            body: const ProfilePage(),
          ),
        ),
        GoRoute(path: support, builder: (_, __) => const SupportPage()),
        GoRoute(
          path: '/support/:id/chat',
          builder: (c, state) {
            final id = state.pathParameters['id']!;
            return ChatPage(ticketId: id);
          },
        ),
      ],
    );
  }
}
