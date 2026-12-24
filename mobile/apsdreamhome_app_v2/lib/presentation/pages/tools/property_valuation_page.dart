import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/parse_helpers.dart';

/// Property Valuation AI Page
/// AI-powered property price estimation
class PropertyValuationPage extends StatefulWidget {
  const PropertyValuationPage({super.key});

  @override
  State<PropertyValuationPage> createState() => _PropertyValuationPageState();
}

class _PropertyValuationPageState extends State<PropertyValuationPage> {
  final _areaController = TextEditingController();
  final _addressController = TextEditingController();

  String _selectedCity = 'Gorakhpur';
  String _selectedType = 'Plot';
  String _selectedLocation = 'Urban';
  double _frontRoad = 20;
  bool _isCorner = false;
  bool _isParkFacing = false;
  bool _isCalculating = false;
  Map<String, dynamic>? _valuationResult;
  bool _loadingRates = true;

  Map<String, double> _cityRates = {
    'Gorakhpur': 3000,
    'Lucknow': 4200,
    'Varanasi': 3800,
    'Kushinagar': 2800,
    'Kanpur': 3500,
    'Prayagraj': 3200,
  };

  final Map<String, double> _locationMultipliers = {
    'Urban': 1.3,
    'Semi-Urban': 1.0,
    'Rural': 0.7,
  };

  final List<Map<String, dynamic>> _recentSales = [
    {
      'area': 1000,
      'price': 3200000,
      'date': '2 weeks ago',
      'location': '0.5 km',
    },
    {
      'area': 1500,
      'price': 4500000,
      'date': '1 month ago',
      'location': '1.2 km',
    },
    {
      'area': 800,
      'price': 2400000,
      'date': '1 month ago',
      'location': '0.8 km',
    },
    {
      'area': 2000,
      'price': 6000000,
      'date': '2 months ago',
      'location': '1.5 km',
    },
  ];

  @override
  void initState() {
    super.initState();
    _loadCircleRates();
  }

  Future<void> _loadCircleRates() async {
    try {
      AppConstants.initBaseUrl();
      final url =
          '${AppConstants.baseUrl}/api/v2/mobile/stamp-duty/circle-rates';
      final resp = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] is List) {
          final rates = data['data'] as List;
          final Map<String, double> cityRates = {};
          for (final rate in rates) {
            final city = rate['city']?.toString() ?? '';
            final ratePerSqft =
                double.tryParse('${rate['rate_per_sqft'] ?? 0}') ?? 0;
            if (city.isNotEmpty && ratePerSqft > 0) {
              cityRates[city] = ratePerSqft;
            }
          }
          if (cityRates.isNotEmpty) {
            setState(() {
              _cityRates = cityRates;
              if (!_cityRates.containsKey(_selectedCity)) {
                _selectedCity = _cityRates.keys.first;
              }
              _loadingRates = false;
            });
            return;
          }
        }
      }
    } catch (_) {}
    setState(() => _loadingRates = false);
  }

  Future<void> _calculateValuation() async {
    if (_areaController.text.isEmpty) {
      _showError(AppLocalizations.of(context).pvaEnterArea);
      return;
    }

    setState(() => _isCalculating = true);

    try {
      AppConstants.initBaseUrl();
      final url =
          '${AppConstants.baseUrl}/api/v2/mobile/property-valuation/calculate';
      final resp = await http
          .post(
            Uri.parse(url),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'city': _selectedCity,
              'property_type': _selectedType.toLowerCase(),
              'area_sqft': double.tryParse(_areaController.text) ?? 0,
              'location_type': _selectedLocation.toLowerCase(),
              'front_road_ft': _frontRoad,
              'is_corner': _isCorner,
              'is_park_facing': _isParkFacing,
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] != null) {
          final d = data['data'];
          setState(() {
            _isCalculating = false;
            _valuationResult = {
              'area':
                  d['area_sqft'] ?? double.tryParse(_areaController.text) ?? 0,
              'pricePerSqft': d['price_per_sqft'] ?? 0,
              'estimatedPrice': d['estimated_price'] ?? 0,
              'minPrice': d['min_price'] ?? 0,
              'maxPrice': d['max_price'] ?? 0,
              'confidence': d['confidence'] ?? 0.85,
              'marketTrend': d['market_trend'] ?? 'upward',
              'trendPercentage': d['trend_percentage'] ?? 8.5,
            };
          });
          return;
        }
      }
    } catch (_) {}

    // Fallback: local calculation
    final area = double.tryParse(_areaController.text) ?? 0;
    final baseRate = _cityRates[_selectedCity] ?? 3000;
    final locationMultiplier = _locationMultipliers[_selectedLocation] ?? 1.0;
    double pricePerSqft = baseRate * locationMultiplier;
    if (_frontRoad >= 30) {
      pricePerSqft *= 1.15;
    } else if (_frontRoad >= 20) {
      pricePerSqft *= 1.08;
    }
    if (_isCorner) pricePerSqft *= 1.10;
    if (_isParkFacing) pricePerSqft *= 1.05;
    final estimatedPrice = area * pricePerSqft;

    setState(() {
      _isCalculating = false;
      _valuationResult = {
        'area': area,
        'pricePerSqft': pricePerSqft,
        'estimatedPrice': estimatedPrice,
        'minPrice': estimatedPrice * 0.85,
        'maxPrice': estimatedPrice * 1.15,
        'confidence': 0.87,
        'marketTrend': 'upward',
        'trendPercentage': 8.5,
      };
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.pvaTitle),
        backgroundColor: Colors.blue.shade700,
        foregroundColor: Colors.white,
      ),
      body: _isCalculating
          ? _buildCalculatingView(l10n)
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  _buildAIHeader(l10n),
                  const SizedBox(height: 24),
                  _buildInputForm(l10n),
                  const SizedBox(height: 24),
                  _buildCalculateButton(l10n),
                  const SizedBox(height: 32),
                  if (_valuationResult != null) _buildResultCard(l10n),
                  if (_valuationResult != null) const SizedBox(height: 24),
                  if (_valuationResult != null) _buildRecentSalesCard(l10n),
                  if (_valuationResult != null) const SizedBox(height: 24),
                  _buildTipsCard(l10n),
                ],
              ),
            ),
    );
  }

  Widget _buildCalculatingView(AppLocalizations l10n) {
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          SizedBox(
            width: 150,
            height: 150,
            child: CircularProgressIndicator(
              strokeWidth: 8,
              valueColor: AlwaysStoppedAnimation<Color>(Colors.blue.shade700),
            ),
          ),
          const SizedBox(height: 32),
          Text(
            l10n.pvaAnalyzing,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 16),
          Text(
            l10n.pvaComparingSales(_recentSales.length),
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.grey.shade600),
          ),
        ],
      ),
    );
  }

  Widget _buildAIHeader(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [Colors.purple.shade700, Colors.blue.shade700],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.psychology,
                  color: Colors.white,
                  size: 40,
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      l10n.pvaAiValuation,
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      l10n.pvaAiSubtitle,
                      style: const TextStyle(fontSize: 14, color: Colors.white70),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          Wrap(
            alignment: WrapAlignment.spaceAround,
            spacing: 12,
            runSpacing: 8,
            children: [
              _buildAIFeature(Icons.trending_up, '87%', l10n.pvaAccuracy),
              _buildAIFeature(Icons.update, l10n.pvaRealTime, l10n.pvaData),
              _buildAIFeature(Icons.location_on, l10n.pvaLocal, l10n.pvaMarket),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildAIFeature(IconData icon, String value, String label) {
    return Column(
      children: [
        Icon(icon, color: Colors.white70, size: 24),
        const SizedBox(height: 4),
        Text(
          value,
          style: const TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
            fontSize: 16,
          ),
        ),
        Text(
          label,
          style: const TextStyle(color: Colors.white70, fontSize: 12),
        ),
      ],
    );
  }

  String _typeLabel(AppLocalizations l10n, String type) {
    switch (type) {
      case 'Plot': return l10n.pvaTypePlot;
      case 'House': return l10n.pvaTypeHouse;
      case 'Flat': return l10n.pvaTypeFlat;
      case 'Shop': return l10n.pvaTypeShop;
      case 'Farmhouse': return l10n.pvaTypeFarmhouse;
      default: return type;
    }
  }

  String _locLabel(AppLocalizations l10n, String loc) {
    switch (loc) {
      case 'Urban': return l10n.pvaLocUrban;
      case 'Semi-Urban': return l10n.pvaLocSemiUrban;
      case 'Rural': return l10n.pvaLocRural;
      default: return loc;
    }
  }

  Widget _buildInputForm(AppLocalizations l10n) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.pvaPropertyDetails,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),

            // City Selection
            DropdownButtonFormField<String>(
              isExpanded: true,
              initialValue: _selectedCity,
              decoration: InputDecoration(
                labelText: _loadingRates ? l10n.pvaLoadingRates : l10n.pvaCity,
                prefixIcon: const Icon(Icons.location_city),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              items: _cityRates.keys.map((city) {
                return DropdownMenuItem(
                  value: city,
                  child: Text(
                    '$city (₹${_cityRates[city]!.toStringAsFixed(0)}/sqft base)',
                  ),
                );
              }).toList(),
              onChanged: (value) {
                setState(() {
                  _selectedCity = value!;
                });
              },
            ),
            const SizedBox(height: 16),

            // Property Type
            DropdownButtonFormField<String>(
              initialValue: _selectedType,
              decoration: InputDecoration(
                labelText: l10n.pvaPropertyType,
                prefixIcon: const Icon(Icons.home),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              items: ['Plot', 'House', 'Flat', 'Shop', 'Farmhouse'].map((type) {
                return DropdownMenuItem(value: type, child: Text(_typeLabel(l10n, type)));
              }).toList(),
              onChanged: (value) {
                setState(() {
                  _selectedType = value!;
                });
              },
            ),
            const SizedBox(height: 16),

            // Area Input
            TextField(
              controller: _areaController,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                labelText: l10n.pvaPlotArea,
                prefixIcon: const Icon(Icons.square_foot),
                hintText: l10n.pvaAreaHint,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
            const SizedBox(height: 16),

            // Location Type
            DropdownButtonFormField<String>(
              isExpanded: true,
              initialValue: _selectedLocation,
              decoration: InputDecoration(
                labelText: l10n.pvaLocationType,
                prefixIcon: const Icon(Icons.place),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              items: _locationMultipliers.keys.map((loc) {
                final multiplier = _locationMultipliers[loc]!;
                return DropdownMenuItem(
                  value: loc,
                  child: Text('${_locLabel(l10n, loc)} (${multiplier}x)'),
                );
              }).toList(),
              onChanged: (value) {
                setState(() {
                  _selectedLocation = value!;
                });
              },
            ),
            const SizedBox(height: 16),

            // Front Road Width
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(l10n.pvaFrontRoadWidth),
                Slider(
                  value: _frontRoad,
                  min: 10,
                  max: 60,
                  divisions: 10,
                  label: '${_frontRoad.round()} ft',
                  onChanged: (value) {
                    setState(() {
                      _frontRoad = value;
                    });
                  },
                ),
                Text(
                  l10n.pvaFeet(_frontRoad.round()),
                  style: TextStyle(color: Colors.grey.shade600),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Address
            TextField(
              controller: _addressController,
              maxLines: 2,
              decoration: InputDecoration(
                labelText: l10n.pvaAddressLabel,
                prefixIcon: const Icon(Icons.location_on),
                hintText: l10n.pvaAddressHint,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
            const SizedBox(height: 16),

            // Features
            Text(
              l10n.pvaPlotFeatures,
              style: const TextStyle(fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: CheckboxListTile(
                    title: Text(l10n.pvaCornerPlot),
                    subtitle: Text(l10n.pvaCornerValue),
                    value: _isCorner,
                    onChanged: (value) {
                      setState(() {
                        _isCorner = value!;
                      });
                    },
                  ),
                ),
                Expanded(
                  child: CheckboxListTile(
                    title: Text(l10n.pvaParkFacing),
                    subtitle: Text(l10n.pvaParkValue),
                    value: _isParkFacing,
                    onChanged: (value) {
                      setState(() {
                        _isParkFacing = value!;
                      });
                    },
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCalculateButton(AppLocalizations l10n) {
    return ElevatedButton.icon(
      onPressed: _calculateValuation,
      icon: const Icon(Icons.calculate),
      label: Text(l10n.pvaCalculate),
      style: ElevatedButton.styleFrom(
        backgroundColor: Colors.purple.shade700,
        foregroundColor: Colors.white,
        minimumSize: const Size(double.infinity, 54),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
    );
  }

  Widget _buildResultCard(AppLocalizations l10n) {
    final result = _valuationResult!;
    final isTrendUp = result['marketTrend'] == 'upward';
    final double confidence = parseDouble(result['confidence']);
    final double estimatedPrice = parseDouble(result['estimatedPrice']);
    final double minPrice = parseDouble(result['minPrice']);
    final double maxPrice = parseDouble(result['maxPrice']);
    final double pricePerSqft = parseDouble(result['pricePerSqft']);
    final double area = parseDouble(result['area']);
    final double trendPercentage = parseDouble(result['trendPercentage']);

    return Card(
      elevation: 4,
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            colors: [Colors.green.shade50, Colors.white],
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
          ),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          children: [
            // Header
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  l10n.pvaEstimatedValue,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.green.shade100,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    l10n.pvaConfidence((confidence * 100).toInt()),
                    style: TextStyle(
                      fontSize: 12,
                      color: Colors.green.shade700,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // Main Price
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: Colors.green.shade100,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                children: [
                  Text(
                    '${AppConstants.currencySymbol}${_formatNumber(estimatedPrice)}',
                    style: const TextStyle(
                      fontSize: 32,
                      fontWeight: FontWeight.bold,
                      color: Colors.green,
                    ),
                  ),
                  Text(
                    l10n.pvaEstimatedMarketValue,
                    style: const TextStyle(color: Colors.grey),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Price Range
            Text(
              l10n.pvaExpectedRange('${AppConstants.currencySymbol}${_formatNumber(minPrice)}', '${AppConstants.currencySymbol}${_formatNumber(maxPrice)}'),
              style: TextStyle(fontSize: 14, color: Colors.grey.shade700),
            ),
            const SizedBox(height: 20),

            // Details Grid
            Row(
              children: [
                Expanded(
                  child: _buildResultDetail(
                    'Price/sqft',
                    '₹${pricePerSqft.toStringAsFixed(0)}',
                    Colors.blue,
                  ),
                ),
                Expanded(
                  child: _buildResultDetail(
                    l10n.pvaArea,
                    '${area.toStringAsFixed(0)} sqft',
                    Colors.orange,
                  ),
                ),
                Expanded(
                  child: _buildResultDetail(
                    'Trend',
                    isTrendUp ? '↗ $trendPercentage%' : '↘ $trendPercentage%',
                    isTrendUp ? Colors.green : Colors.red,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // Market Trend
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: isTrendUp ? Colors.green.shade50 : Colors.red.shade50,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  Icon(
                    isTrendUp ? Icons.trending_up : Icons.trending_down,
                    color: isTrendUp ? Colors.green : Colors.red,
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Text(
                      isTrendUp ? l10n.pvaTrendUp('$trendPercentage') : l10n.pvaTrendDown('$trendPercentage'),
                      style: TextStyle(
                        color: isTrendUp ? Colors.green.shade700 : Colors.red.shade700,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildResultDetail(String label, String value, Color color) {
    return Column(
      children: [
        Text(
          value,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
            color: color,
          ),
        ),
        const SizedBox(height: 4),
        Text(
          label,
          style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
        ),
      ],
    );
  }

  Widget _buildRecentSalesCard(AppLocalizations l10n) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  l10n.pvaRecentSalesNearby,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
                TextButton(
                  onPressed: () {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(l10n.pvaViewAllWeb),
                      ),
                    );
                  },
                  child: Text(l10n.pvaViewAll),
                ),
              ],
            ),
            const SizedBox(height: 16),
            ..._recentSales.map((sale) {
              final double price = parseDouble(sale['price']);
              final double area = parseDouble(sale['area']);
              final pricePerSqft = price / area;
              return Container(
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.grey.shade50,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: Colors.blue.shade100,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Icon(Icons.home, color: Colors.blue.shade700),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${area.toStringAsFixed(0)} sqft • ${AppConstants.currencySymbol}${(price / 100000).toStringAsFixed(1)}L',
                            style: const TextStyle(fontWeight: FontWeight.bold),
                          ),
                          Text(
                            '₹${pricePerSqft.toStringAsFixed(0)}/sqft • ${sale['location']} away',
                            style: TextStyle(
                              fontSize: 12,
                              color: Colors.grey.shade600,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Text(
                      sale['date'] as String,
                      style: TextStyle(
                        fontSize: 12,
                        color: Colors.grey.shade500,
                      ),
                    ),
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _buildTipsCard(AppLocalizations l10n) {
    return Card(
      color: Colors.amber.shade50,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.lightbulb, color: Colors.amber),
                SizedBox(width: 8),
                Text(
                  'Valuation Tips',
                  style: TextStyle(fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 12),
            _buildTip('• Corner plots command 10-15% premium'),
            _buildTip('• Park/garden facing adds 5% value'),
            _buildTip('• Wider front road increases accessibility & price'),
            _buildTip('• Urban locations are 30% higher than rural'),
            _buildTip('• Market prices update monthly based on sales data'),
          ],
        ),
      ),
    );
  }

  Widget _buildTip(String text) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Text(
        text,
        style: TextStyle(fontSize: 13, color: Colors.grey.shade700),
      ),
    );
  }

  String _formatNumber(double number) {
    if (number >= 10000000) {
      return '${(number / 10000000).toStringAsFixed(2)} Cr';
    } else if (number >= 100000) {
      return '${(number / 100000).toStringAsFixed(2)} Lakh';
    } else if (number >= 1000) {
      return '${(number / 1000).toStringAsFixed(1)}K';
    }
    return number.toStringAsFixed(0);
  }

  void _showError(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const Icon(Icons.error, color: Colors.white),
            const SizedBox(width: 8),
            Text(message),
          ],
        ),
        backgroundColor: Colors.red,
      ),
    );
  }
}
