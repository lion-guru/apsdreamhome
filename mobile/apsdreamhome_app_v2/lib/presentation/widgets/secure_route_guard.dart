import 'package:flutter/material.dart';

import '../../core/router/app_router.dart';
import '../../core/services/secure_screen_service.dart';

/// Turns on screenshot / screen-recording protection automatically for
/// sensitive routes (payments, documents, KYC, settings, the document
/// locker) and off again when leaving them. One place instead of a wrapper
/// on every page, and it can never be forgotten on a new sub-page.
class SecureRouteGuard extends StatefulWidget {
  final Widget child;

  const SecureRouteGuard({super.key, required this.child});

  @override
  State<SecureRouteGuard> createState() => _SecureRouteGuardState();
}

class _SecureRouteGuardState extends State<SecureRouteGuard> {
  static const List<String> _sensitivePrefixes = [
    '/payment',
    '/documents',
    '/document-locker',
    '/document-esign',
    '/document-gallery',
    '/kyc-verification',
    '/kyc-status',
    '/settings',
    '/profile',
    '/wallet',
    '/bank',
    '/transactions',
    '/booking',
    '/my-bookings',
    '/emi-schedule',
    '/passbook',
    '/nominee-sheet',
    '/two-factor',
    '/legal-documents',
    '/user/agreements',
    '/associate-documents',
    '/agent/documents',
    '/inbox',
  ];

  bool _secure = false;

  @override
  void initState() {
    super.initState();
    getRouter().routerDelegate.addListener(_evaluate);
    _evaluate();
  }

  @override
  void dispose() {
    getRouter().routerDelegate.removeListener(_evaluate);
    if (_secure) SecureScreenService.release();
    super.dispose();
  }

  void _evaluate() {
    final path = getRouter().routerDelegate.currentConfiguration.uri.path;
    final shouldSecure = _sensitivePrefixes.any(path.startsWith);
    if (shouldSecure == _secure) return;
    _secure = shouldSecure;
    if (shouldSecure) {
      SecureScreenService.acquire();
    } else {
      SecureScreenService.release();
    }
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
