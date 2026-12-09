import 'package:apsdreamhome_app_v2/data/models/colony_model.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('ColonyModel.fromJson (real API detail payload shapes)', () {
    test('colony_documents objects + nearby_places objects do not throw', () {
      final colony = ColonyModel.fromJson({
        'id': 3,
        'name': 'Braj Radha Nagri',
        'total_plots': 172,
        'available_plots': 172,
        'starting_price': '1250.00',
        'latitude': 26.759065,
        'longitude': 83.4810698,
        'is_active': 1,
        'is_featured': 1,
        'amenities': '["Parks & Green Spaces","Club House"]',
        'gallery_images': '["assets/images/projects/gorakhpur/braj-radha-nagri.jpg"]',
        'nearby_places':
            '[{"name":"Gorakhpur Airport","distance":"Near site (Kushinagar Road)"},{"name":"AIIMS Gorakhpur","distance":"12 km"}]',
        'colony_documents':
            '[{"type":"layout_pdf","label":"Layout map","path":"assets/images/projects/gorakhpur/braj-radha-nagri-layout.pdf"}]',
        'block_wise_pricing': {'A': 1500, 'B': 1300, 'C': 1250},
      });

      expect(colony.name, 'Braj Radha Nagri');
      expect(colony.pricePerSqft, 1250);
      expect(colony.colonyDocuments, [
        'assets/images/projects/gorakhpur/braj-radha-nagri-layout.pdf',
      ]);
      expect(colony.nearbyPlacesList, [
        'Gorakhpur Airport · Near site (Kushinagar Road)',
        'AIIMS Gorakhpur · 12 km',
      ]);
      expect(colony.galleryImagesData, [
        'assets/images/projects/gorakhpur/braj-radha-nagri.jpg',
      ]);
      expect(colony.blockWisePricing, {'A': 1500.0, 'B': 1300.0, 'C': 1250.0});
    });

    test('minimal payload still parses with defaults', () {
      final colony = ColonyModel.fromJson({'id': 4, 'name': 'Lakeview'});
      expect(colony.totalPlots, 0);
      expect(colony.nearbyPlacesList, isEmpty);
    });
  });
}
