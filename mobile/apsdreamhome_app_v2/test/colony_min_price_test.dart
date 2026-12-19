import 'package:flutter_test/flutter_test.dart';
import 'package:apsdreamhome_app_v2/data/models/colony_model.dart';

void main() {
  test('min_plot_price rides through the preprocess into minPlotPrice', () {
    final colony = ColonyModel.fromJson(<String, dynamic>{
      'id': 2,
      'name': 'Suryoday Colony',
      'slug': 'suryoday',
      'description': 'd',
      'total_plots': 309,
      'available_plots': 246,
      'starting_price': 999.0,
      'min_plot_price': 750000.0,
      'district_name': 'Gorakhpur',
      'district_id': 1,
      'location': 'Gorakhpur',
      'state': 'Uttar Pradesh',
      'is_active': true,
    });
    expect(colony.pricePerSqft, 999.0);
    expect(colony.minPlotPrice, 750000.0,
        reason: 'min_plot_price must reach additional_info -> minPlotPrice');
  });
}
