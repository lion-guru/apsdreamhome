import 'dart:convert';

import 'package:freezed_annotation/freezed_annotation.dart';
import '../../core/utils/parse_helpers.dart';

part 'colony_model.freezed.dart';
part 'colony_model.g.dart';

/// Colony Model - maps directly to PHP API snake_case response
@freezed
abstract class ColonyModel with _$ColonyModel {
  const factory ColonyModel({
    @Default(0) int id,
    @Default('') String name,
    String? slug,
    String? description,

    // Plot statistics (API: total_plots, available_plots)
    @JsonKey(name: 'total_plots') @Default(0) int totalPlots,
    @JsonKey(name: 'available_plots') @Default(0) int availablePlots,

    // Pricing (API: starting_price)
    @JsonKey(name: 'starting_price') @Default(0.0) double pricePerSqft,

    // Location (API: district_name, district_id)
    @JsonKey(name: 'district_name') @Default('') String district,
    @JsonKey(name: 'district_id') @Default(0) int districtId,

    // Images (API: image_path, image_url)
    @JsonKey(name: 'image_path') String? imagePath,
    @JsonKey(name: 'image_url') String? imageUrl,

    // Status (API: is_active, is_featured)
    @JsonKey(name: 'is_active') @Default(true) bool isActive,
    @JsonKey(name: 'is_featured') @Default(false) bool isFeatured,

    // Layout & Gallery (API: layout_image, gallery_images_data)
    @JsonKey(name: 'layout_image') String? layoutImage,
    @JsonKey(name: 'layout_image_url') String? layoutImageUrl,
    @JsonKey(name: 'gallery_images_data') List<String>? galleryImagesData,

    // Video & Virtual Tour (API: youtube_video_url, virtual_tour_url)
    @JsonKey(name: 'youtube_video_url') String? youtubeVideoUrl,
    @JsonKey(name: 'virtual_tour_url') String? virtualTourUrl,

    // Documents (API: brochure_path, colony_documents)
    @JsonKey(name: 'brochure_path') String? brochurePath,
    @JsonKey(name: 'colony_documents') List<String>? colonyDocuments,

    // Map & Location (API: map_link, latitude, longitude)
    @JsonKey(name: 'map_link') String? mapLinkApi,
    double? latitude,
    double? longitude,

    // Nearby Places (API: nearby_places)
    @JsonKey(name: 'nearby_places') String? nearbyPlacesRaw,

    // Compatibility fields (computed from API data)
    @Default('') String location,
    @Default('') String state,
    List<String>? images,
    String? masterPlanImage,
    String? videoUrl,

    // Extended plot stats
    @Default(0) int holdPlots,
    @Default(0) int bookedPlots,
    @Default(0) int soldPlots,

    // Extended pricing
    double? tokenAmount,
    double? bookingPercentage,
    Map<String, double>? blockWisePricing,

    // Amenities
    List<String>? amenities,

    // Dates
    String? launchDate,
    String? completionDate,
    String? createdAt,
    String? updatedAt,

    // Additional
    String? createdBy,
    String? reraNumber,
    String? legalStatus,
    List<String>? nearbyLandmarks,
    Map<String, dynamic>? additionalInfo,
    String? layoutMap,
    String? rateList,
    String? handbill,
  }) = _ColonyModel;

  factory ColonyModel.fromJson(Map<String, dynamic> raw) =>
      _$ColonyModelFromJson(_preprocessColonyJson(raw));

  const ColonyModel._();

  /// Computed status string from isActive flag
  String get status => isActive ? 'active' : 'upcoming';

  double get progressPercentage =>
      totalPlots > 0 ? (soldPlots / totalPlots) * 100 : 0;

  bool get isUpcoming => status == 'upcoming';
  bool get isLaunching => status == 'launching';
  bool get isActiveStatus => status == 'active';
  bool get isCompleted => status == 'completed';
  bool get isSoldOut => status == 'sold_out';

  /// Hero image for this colony: only the colony's own API image.
  /// (Previously a per-id map of Unsplash stock photos presented as
  /// each colony's photography — several belonging to colony names
  /// that do not exist in the database. Stock is gone; empty = none.)
  String get luxuryHeroImage {
    if (imageUrl != null &&
        imageUrl!.startsWith('http') &&
        !imageUrl!.contains('127.0.0.1') &&
        !imageUrl!.contains('localhost')) {
      return imageUrl!;
    }
    return '';
  }

  /// Get display image URL (only the colony's own image; '' when none)
  String get displayImage => luxuryHeroImage;

  /// Get display images list (prefers valid API images, with curated high-res gallery)
  List<String> get displayImages {
    final list = <String>[];
    if (galleryImagesData != null && galleryImagesData!.isNotEmpty) {
      for (final img in galleryImagesData!) {
        if (img.startsWith('http') &&
            !img.contains('127.0.0.1') &&
            !img.contains('localhost')) {
          list.add(img);
        }
      }
    }
    if (imageUrl != null &&
        imageUrl!.startsWith('http') &&
        !imageUrl!.contains('127.0.0.1') &&
        !imageUrl!.contains('localhost')) {
      if (!list.contains(imageUrl)) list.add(imageUrl!);
    }
    return list;
  }

  /// Get layout/master plan image URL
  String? get displayLayoutImage => layoutImageUrl ?? layoutImage;

  /// Cheapest available plot price (0 when the API did not send one).
  /// colonies.starting_price is a per-sqft rate - never show it as a
  /// total "starting from" price.
  double get minPlotPrice {
    final v = additionalInfo?['min_plot_price'];
    return v is num ? v.toDouble() : 0.0;
  }

  /// Get Google Maps directions URL
  String? get directionsUrl {
    final lat = latitude;
    final lng = longitude;
    if (lat != null && lng != null) {
      return 'https://www.google.com/maps/dir/?api=1&destination=$lat,$lng';
    }
    if (mapLinkApi != null && mapLinkApi!.isNotEmpty) return mapLinkApi;
    return null;
  }

  /// Get nearby places as list
  List<String> get nearbyPlacesList {
    if (nearbyLandmarks != null && nearbyLandmarks!.isNotEmpty) {
      return nearbyLandmarks!;
    }
    if (nearbyPlacesRaw != null && nearbyPlacesRaw!.isNotEmpty) {
      try {
        final decoded = jsonDecode(nearbyPlacesRaw!);
        if (decoded is List) {
          // API sends objects {name, distance} — map to display strings
          // (a raw cast<String> threw during build).
          return decoded.map((e) {
            if (e is Map) {
              final name = (e['name'] ?? '').toString();
              final dist = (e['distance'] ?? '').toString();
              return dist.isNotEmpty ? '$name · $dist' : name;
            }
            return e.toString();
          }).where((s) => s.isNotEmpty).toList();
        }
      } catch (_) {}
    }
    return [];
  }
}

/// Humanise a raw plots.block key for display: COMMERCIAL_CORNER ->
/// "Commercial Corner", CORNER_C -> "Corner C", A -> "A". Display-only;
/// the underlying DB key is unchanged.
String prettyBlockLabel(String raw) {
  final s = raw.replaceAll('_', ' ').trim();
  if (s.isEmpty) return raw;
  return s.split(RegExp(r'\s+')).map((w) {
    if (w.length == 1) return w.toUpperCase();
    return w[0].toUpperCase() + w.substring(1).toLowerCase();
  }).join(' ');
}

/// Preprocess raw API JSON before [ColonyModel] deserialization.
/// API detail endpoint returns different types than list endpoint:
/// - starting_price: string "17050000.00" vs number 1400
/// - amenities/gallery_images/colony_documents: stringified JSON arrays vs null/actual arrays
/// - is_active/is_featured: int 1 vs boolean true
Map<String, dynamic> _preprocessColonyJson(Map<String, dynamic> raw) {
  final json = Map<String, dynamic>.from(raw);

  // starting_price: ensure numeric
  if (json['starting_price'] is String) {
    json['starting_price'] =
        double.tryParse(json['starting_price'] as String) ?? 0.0;
  }

  // min_plot_price (cheapest available plot) rides in additionalInfo so
  // the honest "Starting from" can prefer it without codegen churn.
  // NOTE: the generated field reads the camelCase key 'additionalInfo'
  // (no @JsonKey on the field) - writing 'additional_info' silently never
  // reached minPlotPrice (caught by colony_min_price_test).
  final minPlot = json['min_plot_price'];
  if (minPlot is num && minPlot > 0) {
    final existing = json['additionalInfo'] ?? json['additional_info'];
    final merged = <String, dynamic>{};
    if (existing is Map) {
      merged.addAll(Map<String, dynamic>.from(existing));
    }
    merged['min_plot_price'] = minPlot.toDouble();
    json['additionalInfo'] = merged;
  }

  // Block pricing: the freezed field reads the camelCase key
  // 'blockWisePricing' while the API sends snake_case
  // 'block_wise_pricing' (map) and/or 'block_pricing' (rows).
  // Normalize both into the generated key without codegen churn.
  final bpMap = json['block_wise_pricing'];
  if (bpMap is Map) {
    json['blockWisePricing'] = bpMap.map(
      (k, v) => MapEntry(k.toString(), double.tryParse(v.toString()) ?? 0.0),
    );
  } else if (json['block_pricing'] is List) {
    final m = <String, double>{};
    for (final row in json['block_pricing'] as List) {
      if (row is Map && row['block'] != null) {
        m[row['block'].toString()] =
            double.tryParse(row['min_price_per_sqft'].toString()) ?? 0.0;
      }
    }
    json['blockWisePricing'] = m.isEmpty ? null : m;
  }

  // Plot status counters: API sends snake_case hold/booked/sold_plots,
  // generated fields read camelCase. Without this mapping the detail
  // availability cards always showed 0/0/0.
  int? asInt(dynamic v) => v is num ? v.toInt() : int.tryParse(v?.toString() ?? '');
  if (asInt(json['hold_plots']) != null) json['holdPlots'] = asInt(json['hold_plots']);
  if (asInt(json['booked_plots']) != null) {
    json['bookedPlots'] = asInt(json['booked_plots']);
  }
  if (asInt(json['sold_plots']) != null) json['soldPlots'] = asInt(json['sold_plots']);

  // amenities: stringified JSON array -> actual list
  if (json['amenities'] is String) {
    try {
      final decoded = jsonDecode(json['amenities'] as String);
      json['amenities'] = decoded is List ? decoded : null;
    } catch (_) {
      json['amenities'] = null;
    }
  }

  // gallery_images_data: ensure list of strings
  if (json['gallery_images_data'] is String) {
    try {
      final decoded = jsonDecode(json['gallery_images_data'] as String);
      json['gallery_images_data'] =
          decoded is List ? decoded.map((e) => e.toString()).toList() : null;
    } catch (_) {
      json['gallery_images_data'] = null;
    }
  }

  // gallery_images: JSON array from DB -> list of strings (fallback)
  if (json['gallery_images'] is String && json['gallery_images_data'] == null) {
    try {
      final decoded = jsonDecode(json['gallery_images'] as String);
      if (decoded is List) {
        json['gallery_images_data'] =
            decoded.map((e) => e.toString()).toList();
      }
    } catch (_) {}
  }

  // colony_documents: stringified JSON -> list of document paths.
  // API sends objects {type,label,path}; the model field is List<String>
  // — casting the raw list threw and the whole detail page fell back
  // to "Colony Not Found".
  if (json['colony_documents'] is String) {
    try {
      final decoded = jsonDecode(json['colony_documents'] as String);
      if (decoded is List) {
        json['colony_documents'] = decoded.map((e) {
          if (e is Map) return (e['path'] ?? '').toString();
          return e.toString();
        }).where((s) => s.isNotEmpty).toList();
      } else {
        json['colony_documents'] = null;
      }
    } catch (_) {
      json['colony_documents'] = null;
    }
  }

  // is_active / is_featured: int -> bool
  if (json['is_active'] is int) {
    json['is_active'] = parseInt(json['is_active']) == 1;
  }
  if (json['is_featured'] is int) {
    json['is_featured'] = parseInt(json['is_featured']) == 1;
  }

  return json;
}
