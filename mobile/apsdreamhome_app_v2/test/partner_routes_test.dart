// Role-aware route probes for the profile partner-tools grid and the AI
// dashboard auto-dialer shortcut.
//
// /agent/* is guarded to agent + admin in app_router.dart and /auto-dialer to
// telecaller + admin, so associate-family users must never be sent there from
// shared UI (they land on Access Restricted).

import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/data/models/user_model.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/ai/ai_agent_dashboard_page.dart';
import 'package:apsdreamhome_app_v2/presentation/pages/common/profile_page.dart';

User _user(String role) => User(
      userId: '1',
      name: 'Route Probe',
      email: 'route@example.com',
      rank: role,
      role: role,
      target: 0,
      createdAt: '2026-12-19',
      updatedAt: '2026-12-19',
    );

void main() {
  group('partnerToolLinksFor', () {
    test('associate tools never point at /agent/*', () {
      final routes =
          partnerToolLinksFor(_user('associate')).map((t) => t.route).toList();
      expect(routes, isNotEmpty);
      expect(routes.where((r) => r.startsWith('/agent/')), isEmpty);
    });

    test('associate gets the associate-portal equivalents', () {
      final routes =
          partnerToolLinksFor(_user('associate')).map((t) => t.route).toList();
      expect(
        routes,
        containsAll([
          '/associate/dashboard',
          '/associate/bookings',
          '/associate-documents',
          '/associate/follow-ups',
          '/associate/site-visits',
          '/associate/my-team',
          '/associate/rank-progress',
        ]),
      );
    });

    test('associate has no Properties tile (no associate properties screen)',
        () {
      final labels =
          partnerToolLinksFor(_user('associate')).map((t) => t.label).toList();
      expect(labels, isNot(contains('Properties')));
    });

    test('franchise_owner is routed like an associate', () {
      final routes =
          partnerToolLinksFor(_user('franchise_owner')).map((t) => t.route);
      expect(routes.where((r) => r.startsWith('/agent/')), isEmpty);
      expect(routes, contains('/associate/dashboard'));
    });

    test('agent keeps the /agent/* tools, including Properties', () {
      final links = partnerToolLinksFor(_user('agent'));
      final routes = links.map((t) => t.route);
      expect(routes, contains('/agent/analytics'));
      expect(routes, contains('/agent/properties'));
      expect(routes.where((r) => r.startsWith('/associate')), isEmpty);
    });

    test('admin keeps the /agent/* tools', () {
      final routes =
          partnerToolLinksFor(_user('admin')).map((t) => t.route);
      expect(routes, contains('/agent/analytics'));
    });

    test('staff account gets no partner tools', () {
      expect(partnerToolLinksFor(_user('employee')), isEmpty);
      expect(partnerToolLinksFor(_user('telecaller')), isEmpty);
      expect(partnerToolLinksFor(null), isEmpty);
    });
  });

  group('autoDialerAvailableFor', () {
    test('shown for telecaller and admin (the /auto-dialer guard)', () {
      expect(autoDialerAvailableFor(_user('telecaller')), isTrue);
      expect(autoDialerAvailableFor(_user('admin')), isTrue);
      expect(autoDialerAvailableFor(_user('super_admin')), isTrue);
    });

    test('hidden for associate, agent, customer and signed-out', () {
      expect(autoDialerAvailableFor(_user('associate')), isFalse);
      expect(autoDialerAvailableFor(_user('franchise_owner')), isFalse);
      expect(autoDialerAvailableFor(_user('agent')), isFalse);
      expect(autoDialerAvailableFor(_user('customer')), isFalse);
      expect(autoDialerAvailableFor(null), isFalse);
    });
  });
}
