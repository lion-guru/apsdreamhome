import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';

/// Offline Cache Service for storing properties, rentals, and marketing data
class CacheService {
  static final CacheService _instance = CacheService._internal();
  factory CacheService() => _instance;
  CacheService._internal();

  static const String _keyRentals = 'cached_rentals_data';
  static const String _keyColonies = 'cached_colonies_data';
  static const String _keyPosters = 'cached_posters_data';
  static const String _keyTimestamp = 'cache_timestamp_';

  /// Save JSON data to cache
  Future<void> saveJson(String key, dynamic data) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final str = jsonEncode(data);
      await prefs.setString(key, str);
      await prefs.setInt('$_keyTimestamp$key', DateTime.now().millisecondsSinceEpoch);
    } catch (_) {}
  }

  /// Read JSON data from cache
  Future<dynamic> getJson(String key) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final str = prefs.getString(key);
      if (str != null && str.isNotEmpty) {
        return jsonDecode(str);
      }
    } catch (_) {}
    return null;
  }

  /// Specific helpers for key features
  Future<void> cacheRentals(List<dynamic> list) => saveJson(_keyRentals, list);
  Future<List<dynamic>?> getCachedRentals() async {
    final res = await getJson(_keyRentals);
    return res is List ? res : null;
  }

  Future<void> cacheColonies(List<dynamic> list) => saveJson(_keyColonies, list);
  Future<List<dynamic>?> getCachedColonies() async {
    final res = await getJson(_keyColonies);
    return res is List ? res : null;
  }

  Future<void> cachePosters(List<dynamic> list) => saveJson(_keyPosters, list);
  Future<List<dynamic>?> getCachedPosters() async {
    final res = await getJson(_keyPosters);
    return res is List ? res : null;
  }
}
