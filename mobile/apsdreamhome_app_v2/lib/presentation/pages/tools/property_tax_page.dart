import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:share_plus/share_plus.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

class PropertyTaxPage extends StatefulWidget {
  const PropertyTaxPage({super.key});

  @override
  State<PropertyTaxPage> createState() => _PropertyTaxPageState();
}

class _PropertyTaxPageState extends State<PropertyTaxPage> {
  final _valueController = TextEditingController();
  final _areaController = TextEditingController();

  String _selectedState = 'Uttar Pradesh';
  String _propertyType = 'Residential';
  String _selectedCity = 'Gorakhpur';
  String _selectedZone = '';
  // States/cities that actually have tax rates (filled from the API;
  // Gorakhpur fallback is a verified rate row, not an invented one).
  Map<String, List<String>> _citiesByState = const {
    'Uttar Pradesh': ['Gorakhpur'],
  };
  List<String> _zones = const [];
  bool _calculated = false;
  bool _loading = false;

  double _taxAmount = 0;
  double _effectiveRate = 0;
  double _ratePerSqft = 0;
  double _baseTax = 0;
  double _rebateAmount = 0;
  double _penaltyAmount = 0;

  List<String> _states = ['Uttar Pradesh'];

  // State name → state code
  static const Map<String, String> _stateCodeMap = {
    'Uttar Pradesh': 'UP',
    'Maharashtra': 'MH',
    'Karnataka': 'KA',
    'Delhi': 'DL',
    'Gujarat': 'GJ',
    'Tamil Nadu': 'TN',
    'Rajasthan': 'RJ',
    'Madhya Pradesh': 'MP',
    'Bihar': 'BR',
    'West Bengal': 'WB',
  };

  // Property types the tax API knows (lowercased when sent).
  static const List<String> _propertyTypes = [
    'Residential',
    'Commercial',
    'Industrial',
  ];

  @override
  void initState() {
    super.initState();
    _fetchStates();
  }

  @override
  void dispose() {
    _valueController.dispose();
    _areaController.dispose();
    super.dispose();
  }

  /// Fetch the states/cities that actually have tax rates in the API.
  Future<void> _fetchStates() async {
    try {
      final url = '${AppConstants.baseUrl}/api/property-tax/states';
      final response = await http.get(Uri.parse(url));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        final statesData = data is Map ? data['data'] : null;
        if (statesData is Map && statesData['states'] is List) {
          final byState = <String, List<String>>{};
          for (final row
              in (statesData['states'] as List).cast<Map<String, dynamic>>()) {
            final name = _stateNameForCode(row['state_code']?.toString() ?? '');
            final city = row['city']?.toString() ?? '';
            if (name != null &&
                city.isNotEmpty &&
                !(byState[name]?.contains(city) ?? false)) {
              (byState[name] ??= []).add(city);
            }
          }
          if (byState.isNotEmpty && mounted) {
            setState(() {
              _citiesByState = byState;
              _states = byState.keys.toList();
              if (!byState.containsKey(_selectedState)) {
                _selectedState = _states.first;
              }
              final cities = byState[_selectedState]!;
              if (!cities.contains(_selectedCity)) {
                _selectedCity = cities.first;
              }
            });
          }
        }
      }
    } catch (e) {
      // Keep the verified Gorakhpur fallback; calculation surfaces any
      // server error honestly instead of inventing local rates.
    }
    _fetchZones();
  }

  String? _stateNameForCode(String code) {
    for (final entry in _stateCodeMap.entries) {
      if (entry.value == code) return entry.key;
    }
    return null;
  }

  /// Zones that have a rate for the current state/city/type (from API).
  Future<void> _fetchZones() async {
    final code = _stateCodeMap[_selectedState] ?? 'UP';
    try {
      final url =
          '${AppConstants.baseUrl}/api/property-tax/rates?state_code=$code'
          '&city=${Uri.encodeQueryComponent(_selectedCity)}'
          '&property_type=${_propertyType.toLowerCase()}';
      final response = await http.get(Uri.parse(url));
      if (response.statusCode != 200 || !mounted) return;
      final data = json.decode(response.body);
      final rates = data is Map && data['data'] is Map
          ? (data['data']['rates'] as List?)?.cast<Map<String, dynamic>>()
          : null;
      if (rates == null) return;
      final zones = <String>{};
      for (final r in rates) {
        final z = r['zone']?.toString() ?? '';
        if (z.isNotEmpty) zones.add(z);
      }
      final sorted = zones.toList()..sort();
      setState(() {
        _zones = sorted;
        _selectedZone = sorted.contains(_selectedZone)
            ? _selectedZone
            : (sorted.isNotEmpty ? sorted.first : '');
      });
    } catch (e) {
      // Zones stay empty; calculate() surfaces the server error honestly.
    }
  }

  /// Calculate property tax via API (server rates only — the previous
  /// local fallback invented per-category rates and showed them as the
  /// official result whenever the API was unreachable or the requested
  /// city category did not exist in the rates table).
  Future<void> _calculate() async {
    final l10n = AppLocalizations.of(context);
    final propertyValue = double.tryParse(_valueController.text) ?? 0;
    if (propertyValue <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.propTaxEnterValue),
          backgroundColor: AppTheme.errorColor,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    final area = double.tryParse(_areaController.text) ?? 0;
    if (area <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.propTaxEnterArea),
          backgroundColor: AppTheme.errorColor,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    final stateCode = _stateCodeMap[_selectedState] ?? 'UP';

    setState(() => _loading = true);

    try {
      final url = '${AppConstants.baseUrl}/api/property-tax/calculate';
      final response = await http.post(
        Uri.parse(url),
        headers: {'Content-Type': 'application/json'},
        body: json.encode({
          'state_code': stateCode,
          'city': _selectedCity,
          'zone': _selectedZone,
          'property_type': _propertyType.toLowerCase(),
          'built_up_area_sqft': area.round(),
          'assessment_year': DateTime.now().year,
        }),
      );

      if (!mounted) return;

      final data = response.statusCode == 200 ? json.decode(response.body) : null;
      if (data is Map && data['success'] == true) {
        final result = data['data'] ?? data;
        setState(() {
          _taxAmount = double.tryParse('${result['annual_tax'] ?? 0}') ?? 0;
          _ratePerSqft =
              double.tryParse('${result['rate_per_sqft'] ?? 0}') ?? 0;
          _baseTax = double.tryParse('${result['base_tax'] ?? 0}') ?? 0;
          _rebateAmount =
              double.tryParse('${result['rebate_amount'] ?? 0}') ?? 0;
          _penaltyAmount =
              double.tryParse('${result['penalty_amount'] ?? 0}') ?? 0;
          _effectiveRate = _ratePerSqft;
          _calculated = true;
        });
      } else {
        final msg = (data is Map
                ? (data['error'] ?? data['message'])?.toString()
                : null) ??
            'Calculation failed. Please try again.';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(msg),
            backgroundColor: AppTheme.errorColor,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.propTaxConnectionError),
            backgroundColor: AppTheme.errorColor,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

    void _share() {
    final l10n = AppLocalizations.of(context);
    final city = '$_selectedCity${_selectedZone.isNotEmpty ? ' ($_selectedZone)' : ''}';
    SharePlus.instance.share(ShareParams(
      text: l10n.propertyTaxShareText(
        state: _selectedState,
        type: _propertyType,
        city: city,
        annualTax: _taxAmount.toStringAsFixed(0),
        rate: _ratePerSqft.toStringAsFixed(2),
        effectiveRate: _effectiveRate.toStringAsFixed(2),
      ),
    ));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.propTaxTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        actions: [
          _calculated
              ? IconButton(icon: const Icon(Icons.share), onPressed: _share)
              : const SizedBox(),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHeader(l10n),
            const SizedBox(height: 24),
            _buildInputFields(l10n),
            const SizedBox(height: 16),
            _buildOptions(l10n),
            const SizedBox(height: 20),
            _buildCalculateButton(l10n),
            if (_calculated) ...[const SizedBox(height: 24), _buildResults()],
          ],
        ),
      ),
    );
  }

  Widget _buildHeader(AppLocalizations l10n) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF5C6BC0), Color(0xFF7986CB)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.receipt_long_rounded, size: 40, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.propTaxHeader,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.propTaxSubtitle,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInputFields(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            l10n.propTaxPropertyValue,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _valueController,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            decoration: InputDecoration(
              labelText: AppLocalizations.of(context).propTaxPropertyValueLabel,
              prefixIcon: const Icon(Icons.currency_rupee_rounded),
              border: const OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            l10n.propTaxBuiltUpArea,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _areaController,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            decoration: InputDecoration(
              labelText: l10n.propTaxAreaLabel,
              prefixIcon: const Icon(Icons.square_foot),
              border: const OutlineInputBorder(),
              hintText: l10n.propTaxAreaHint,
              hintStyle: TextStyle(color: Colors.grey.shade400),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOptions(AppLocalizations l10n) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // State selector
          Text(
            l10n.propTaxState,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 10),
          DropdownButtonFormField<String>(
            initialValue: _selectedState,
            isExpanded: true,
            decoration: const InputDecoration(
              border: OutlineInputBorder(),
              contentPadding: EdgeInsets.symmetric(
                horizontal: 12,
                vertical: 14,
              ),
            ),
            items: _states.map((String state) {
              return DropdownMenuItem<String>(value: state, child: Text(state));
            }).toList(),
            onChanged: (val) {
              setState(() {
                _selectedState = val!;
                final cities =
                    _citiesByState[_selectedState] ?? const ['Gorakhpur'];
                if (!cities.contains(_selectedCity)) {
                  _selectedCity = cities.first;
                }
                _selectedZone = '';
              });
              _fetchZones();
            },
          ),
          const SizedBox(height: 14),

          // Property type selector
          Text(
            l10n.propTaxPropertyType,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: _propertyTypes.map((t) {
              final sel = _propertyType == t;
              return Expanded(
                child: GestureDetector(
                  onTap: () {
                    setState(() => _propertyType = t);
                    _fetchZones();
                  },
                  child: Container(
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    decoration: BoxDecoration(
                      color: sel ? AppTheme.primaryColor : Colors.grey.shade100,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      t,
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        color: sel ? Colors.white : Colors.black54,
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
          const SizedBox(height: 14),

          // City selector — cities that actually have rates in the API
          // (previously Metro/City/Town categories that exist nowhere in
          // the rates table, so every calculation fell back to invented
          // local rates).
          Text(
            l10n.propTaxCity,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 10),
          DropdownButtonFormField<String>(
            key: ValueKey(
                'city-$_selectedState-${(_citiesByState[_selectedState] ?? const []).join()}'),
            initialValue: _selectedCity,
            isExpanded: true,
            decoration: const InputDecoration(
              border: OutlineInputBorder(),
              contentPadding: EdgeInsets.symmetric(
                horizontal: 12,
                vertical: 14,
              ),
            ),
            items: (_citiesByState[_selectedState] ?? const ['Gorakhpur'])
                .map((String city) {
              return DropdownMenuItem<String>(value: city, child: Text(city));
            }).toList(),
            onChanged: (val) {
              setState(() {
                _selectedCity = val!;
                _selectedZone = '';
              });
              _fetchZones();
            },
          ),
          if (_zones.isNotEmpty) ...[
            const SizedBox(height: 14),
            Text(
              l10n.propTaxZone,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: Colors.black87,
              ),
            ),
            const SizedBox(height: 10),
            DropdownButtonFormField<String>(
              key: ValueKey('zone-${_zones.join()}'),
              initialValue:
                  _zones.contains(_selectedZone) ? _selectedZone : _zones.first,
              isExpanded: true,
              decoration: const InputDecoration(
                border: OutlineInputBorder(),
                contentPadding: EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 14,
                ),
              ),
              items: _zones.map((String zone) {
                return DropdownMenuItem<String>(value: zone, child: Text(zone));
              }).toList(),
              onChanged: (val) => setState(() => _selectedZone = val!),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildCalculateButton(AppLocalizations l10n) {
    return SizedBox(
      width: double.infinity,
      height: 50,
      child: ElevatedButton(
        onPressed: _loading ? null : _calculate,
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.primaryColor,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        child: _loading
            ? const SizedBox(
                width: 22,
                height: 22,
                child: CircularProgressIndicator(
                  strokeWidth: 2.5,
                  color: Colors.white,
                ),
              )
            : Text(
                l10n.propTaxCalculateTax,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
              ),
      ),
    );
  }

  Widget _buildResults() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF5C6BC0), Color(0xFF3F51B5)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          const Icon(
            Icons.check_circle_rounded,
            size: 48,
            color: Colors.greenAccent,
          ),
          const SizedBox(height: 12),
          const Text(
            'Annual Property Tax',
            style: TextStyle(color: Colors.white70, fontSize: 14),
          ),
          const SizedBox(height: 4),
          Text(
            '₹${_taxAmount.toStringAsFixed(0)}',
            style: const TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w800,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Rate: ₹${_ratePerSqft.toStringAsFixed(2)}/sqft | Base: ₹${_baseTax.toStringAsFixed(0)}',
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.7),
              fontSize: 12,
            ),
          ),
          if (_rebateAmount > 0) ...[
            const SizedBox(height: 4),
            Text(
              'Early payment rebate: -₹${_rebateAmount.toStringAsFixed(0)}',
              style: TextStyle(
                color: Colors.greenAccent.withValues(alpha: 0.9),
                fontSize: 12,
              ),
            ),
          ],
          if (_penaltyAmount > 0) ...[
            const SizedBox(height: 4),
            Text(
              'Late payment penalty: +₹${_penaltyAmount.toStringAsFixed(0)}',
              style: TextStyle(
                color: Colors.orangeAccent.withValues(alpha: 0.9),
                fontSize: 12,
              ),
            ),
          ],
        ],
      ),
    );
  }
}
