import 'dart:io';
import 'package:url_launcher/url_launcher.dart';

/// Helper to launch Google Maps and Turn-by-Turn GPS navigation
class NavigationHelper {
  /// Opens Google Maps navigation to specific coordinates
  static Future<bool> openGoogleMapsNavigation({
    required double lat,
    required double lng,
    String? label,
  }) async {
    final queryLabel = Uri.encodeComponent(label ?? 'APS Dream Home');
    
    // 1. Try native Google navigation intent on Android
    if (Platform.isAndroid) {
      final nativeNavUri = Uri.parse('google.navigation:q=$lat,$lng&mode=d');
      if (await canLaunchUrl(nativeNavUri)) {
        return await launchUrl(nativeNavUri, mode: LaunchMode.externalApplication);
      }
    }

    // 2. Fallback to standard universal Google Maps URL
    final mapsWebUri = Uri.parse(
      'https://www.google.com/maps/dir/?api=1&destination=$lat,$lng&destination_place_id=&travelmode=driving',
    );
    if (await canLaunchUrl(mapsWebUri)) {
      return await launchUrl(mapsWebUri, mode: LaunchMode.externalApplication);
    }

    // 3. Fallback to geo: URI
    final geoUri = Uri.parse('geo:$lat,$lng?q=$lat,$lng($queryLabel)');
    if (await canLaunchUrl(geoUri)) {
      return await launchUrl(geoUri, mode: LaunchMode.externalApplication);
    }

    return false;
  }

  /// Preset GPS coordinates for Gorakhpur key townships & localities
  static Map<String, dynamic> getGorakhpurCoordinates(String location) {
    final loc = location.toLowerCase();
    if (loc.contains('aiims')) {
      return {'lat': 26.7350, 'lng': 83.4280, 'name': 'AIIMS Gorakhpur Township'};
    } else if (loc.contains('medical') || loc.contains('brd')) {
      return {'lat': 26.7820, 'lng': 83.3880, 'name': 'Medical Road Township'};
    } else if (loc.contains('airport') || loc.contains('ganga')) {
      return {'lat': 26.7410, 'lng': 83.4520, 'name': 'Ganga Township (Airport Road)'};
    } else if (loc.contains('taramandal') || loc.contains('lake')) {
      return {'lat': 26.7320, 'lng': 83.3750, 'name': 'Taramandal Lakeview Enclave'};
    } else if (loc.contains('rapti') || loc.contains('nagar')) {
      return {'lat': 26.7750, 'lng': 83.3650, 'name': 'Rapti Nagar Phase 4'};
    } else if (loc.contains('golghar')) {
      return {'lat': 26.7588, 'lng': 83.3732, 'name': 'Golghar Central'};
    }
    // Default Gorakhpur City Center
    return {'lat': 26.7606, 'lng': 83.3732, 'name': 'Gorakhpur Township'};
  }

  /// One-tap navigate to Gorakhpur landmark
  static Future<bool> navigateToGorakhpurLandmark(String location) async {
    final coords = getGorakhpurCoordinates(location);
    return await openGoogleMapsNavigation(
      lat: (coords['lat'] as num).toDouble(),
      lng: (coords['lng'] as num).toDouble(),
      label: coords['name']?.toString() ?? 'Gorakhpur Township',
    );
  }
}
