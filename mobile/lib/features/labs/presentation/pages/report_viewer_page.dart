import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../providers/labs_provider.dart';

class ReportViewerPage extends ConsumerWidget {
  const ReportViewerPage({super.key, required this.reportId});

  final String reportId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(reportSignedUrlProvider(reportId));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Report'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: async.when(
        data: (url) {
          if (url == null || url.isEmpty) return const Center(child: Text('Report not available'));
          return _ReportWebView(url: url);
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
    );
  }
}

class _ReportWebView extends StatefulWidget {
  const _ReportWebView({required this.url});

  final String url;

  @override
  State<_ReportWebView> createState() => _ReportWebViewState();
}

class _ReportWebViewState extends State<_ReportWebView> {
  late final WebViewController _controller;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..loadRequest(Uri.parse(widget.url));
  }

  @override
  Widget build(BuildContext context) => WebViewWidget(controller: _controller);
}
