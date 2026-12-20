import 'package:flutter/material.dart';

import '../../core/services/secure_screen_service.dart';

/// Marks the subtree as sensitive: screenshots and screen recording are
/// blocked while it is mounted (Android FLAG_SECURE). Also keeps the screen
/// out of the recent-apps thumbnail.
class SecureScreen extends StatefulWidget {
  final Widget child;

  const SecureScreen({super.key, required this.child});

  @override
  State<SecureScreen> createState() => _SecureScreenState();
}

class _SecureScreenState extends State<SecureScreen> {
  @override
  void initState() {
    super.initState();
    SecureScreenService.acquire();
  }

  @override
  void dispose() {
    SecureScreenService.release();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
