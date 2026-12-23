import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

class PlotConverterPage extends StatefulWidget {
  const PlotConverterPage({super.key});

  @override
  State<PlotConverterPage> createState() => _PlotConverterPageState();
}

class _PlotConverterPageState extends State<PlotConverterPage>
    with SingleTickerProviderStateMixin {
  final _inputController = TextEditingController();
  String _fromUnit = 'Square Feet';
  String _toUnit = 'Square Yard (Gaj)';
  String _region = 'UP';
  late AnimationController _swapAnimController;
  late Animation<double> _swapRotation;

  static const List<String> _units = [
    'Square Feet',
    'Square Meter',
    'Square Yard (Gaj)',
    'Bigha',
    'Katha',
    'Dhur',
    'Decimal',
    'Marla',
    'Acre',
    'Hectare',
  ];

  static const List<String> _regions = ['UP', 'Bihar', 'Bengal'];

  static const Map<String, double> _toSqFt = {
    'Square Feet': 1.0,
    'Square Meter': 10.7639,
    'Square Yard (Gaj)': 9.0,
    'Decimal': 435.6,
    'Acre': 43560.0,
    'Hectare': 107639.0,
  };

  static const Map<String, Map<String, double>> _regionBasedToSqFt = {
    'Katha': {
      'UP': 1361.25,
      'Bihar': 1361.25,
      'Bengal': 720.0,
    },
    'Dhur': {
      'UP': 68.0625,
      'Bihar': 68.0625,
      'Bengal': 36.0,
    },
    'Marla': {
      'UP': 272.25,
      'Bihar': 272.25,
      'Bengal': 272.25,
    },
    'Bigha': {
      'UP': 27225.0,
      'Bihar': 27225.0,
      'Bengal': 14400.0,
    },
  };

  List<Map<String, String>> _quickRefRows(AppLocalizations l10n) => [
    {'label': l10n.plotRefBighaUpLabel, 'value': l10n.plotRefBighaUpValue},
    {'label': l10n.plotRefKathaUpLabel, 'value': l10n.plotRefKathaUpValue},
    {'label': l10n.plotRefDhurLabel, 'value': l10n.plotRefDhurValue},
    {'label': l10n.plotRefDecimalLabel, 'value': l10n.plotRefDecimalValue},
    {'label': l10n.plotRefGajLabel, 'value': l10n.plotRefGajValue},
    {'label': l10n.plotRefBighaLabel, 'value': l10n.plotRefBighaValue},
    {'label': l10n.plotRefAcreLabel, 'value': l10n.plotRefAcreValue},
    {'label': l10n.plotRefHectareLabel, 'value': l10n.plotRefHectareValue},
    {'label': l10n.plotRefMarlaLabel, 'value': l10n.plotRefMarlaValue},
  ];

  String _unitLabel(AppLocalizations l10n, String unit) {
    switch (unit) {
      case 'Square Feet':
        return l10n.plotUnitSquareFeet;
      case 'Square Meter':
        return l10n.plotUnitSquareMeter;
      case 'Square Yard (Gaj)':
        return l10n.plotUnitSquareYard;
      case 'Bigha':
        return l10n.plotUnitBigha;
      case 'Katha':
        return l10n.plotUnitKatha;
      case 'Dhur':
        return l10n.plotUnitDhur;
      case 'Decimal':
        return l10n.plotUnitDecimal;
      case 'Marla':
        return l10n.plotUnitMarla;
      case 'Acre':
        return l10n.plotUnitAcre;
      case 'Hectare':
        return l10n.plotUnitHectare;
      default:
        return unit;
    }
  }

  String _regionLabel(AppLocalizations l10n, String region) {
    switch (region) {
      case 'UP':
        return l10n.plotRegionUp;
      case 'Bihar':
        return l10n.plotRegionBihar;
      case 'Bengal':
        return l10n.plotRegionBengal;
      default:
        return region;
    }
  }

  @override
  void initState() {
    super.initState();
    _swapAnimController = AnimationController(
      duration: const Duration(milliseconds: 300),
      vsync: this,
    );
    _swapRotation = Tween<double>(begin: 0, end: 3.14159).animate(
      CurvedAnimation(parent: _swapAnimController, curve: Curves.easeInOut),
    );
  }

  @override
  void dispose() {
    _inputController.dispose();
    _swapAnimController.dispose();
    super.dispose();
  }

  double _getConversionFactor(String unit) {
    if (_regionBasedToSqFt.containsKey(unit)) {
      return _regionBasedToSqFt[unit]![_region]!;
    }
    return _toSqFt[unit]!;
  }

  double _convert(double value) {
    if (value <= 0) return 0;
    final fromFactor = _getConversionFactor(_fromUnit);
    final toFactor = _getConversionFactor(_toUnit);
    final inSqFt = value * fromFactor;
    return inSqFt / toFactor;
  }

  void _swapUnits() {
    _swapAnimController.forward().then((_) {
      _swapAnimController.reset();
    });
    setState(() {
      final temp = _fromUnit;
      _fromUnit = _toUnit;
      _toUnit = temp;
    });
  }

  String _formatResult(double value) {
    if (value == 0) return '0';
    if (value >= 10000000) {
      return '${(value / 10000000).toStringAsFixed(2)} Cr';
    } else if (value >= 100000) {
      return '${(value / 100000).toStringAsFixed(2)} Lakh';
    } else if (value >= 1000) {
      return value.toStringAsFixed(2);
    } else if (value == value.roundToDouble() && value < 1000) {
      return value.toStringAsFixed(0);
    }
    return value.toStringAsFixed(4);
  }

  @override
  Widget build(BuildContext context) {
    final inputValue = double.tryParse(_inputController.text) ?? 0;
    final result = _convert(inputValue);

    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).plotConvTitle),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildHeader(),
            const SizedBox(height: 24),
            _buildConverterCard(inputValue, result),
            const SizedBox(height: 24),
            _buildRegionSelector(),
            const SizedBox(height: 24),
            _buildQuickReference(),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader() {
    final l10n = AppLocalizations.of(context);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.swap_horiz, size: 40, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.plotConvTitle,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.plotConvSubtitle,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildConverterCard(double inputValue, double result) {
    final l10n = AppLocalizations.of(context);
    return Card(
      elevation: 4,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          children: [
            _buildUnitDropdown(
              label: l10n.plotConvFrom,
              value: _fromUnit,
              excludeUnit: _toUnit,
              onChanged: (val) => setState(() => _fromUnit = val!),
            ),
            const SizedBox(height: 16),
            Center(
              child: AnimatedBuilder(
                animation: _swapRotation,
                builder: (context, child) {
                  return Transform.rotate(
                    angle: _swapRotation.value,
                    child: child,
                  );
                },
                child: Semantics(
                  label: l10n.plotConvSwap,
                  button: true,
                  child: GestureDetector(
                    onTap: _swapUnits,
                    child: Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: AppTheme.primaryColor.withValues(alpha: 0.1),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.swap_vert,
                        color: AppTheme.primaryColor,
                        size: 28,
                      ),
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 16),
            _buildUnitDropdown(
              label: l10n.plotConvTo,
              value: _toUnit,
              excludeUnit: _fromUnit,
              onChanged: (val) => setState(() => _toUnit = val!),
            ),
            const SizedBox(height: 24),
            TextField(
              controller: _inputController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              inputFormatters: [
                FilteringTextInputFormatter.allow(RegExp(r'^\d*\.?\d{0,4}')),
              ],
              onChanged: (_) => setState(() {}),
              style: const TextStyle(
                fontSize: 18,
                fontWeight: FontWeight.w600,
              ),
              decoration: InputDecoration(
                labelText: l10n.plotConvEnterValue,
                prefixIcon: const Icon(Icons.numbers,
                    size: 20, color: AppTheme.primaryColor),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                focusedBorder: const OutlineInputBorder(
                  borderSide:
                      BorderSide(color: AppTheme.primaryColor, width: 2),
                ),
              ),
            ),
            const SizedBox(height: 24),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(
                color: AppTheme.primaryColor.withValues(alpha: 0.06),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color: AppTheme.primaryColor.withValues(alpha: 0.2),
                ),
              ),
              child: Column(
                children: [
                  Text(
                    _formatResult(result),
                    style: const TextStyle(
                      fontSize: 36,
                      fontWeight: FontWeight.bold,
                      color: AppTheme.primaryColor,
                    ),
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 4),
                  Text(
                    _unitLabel(l10n, _toUnit),
                    style: TextStyle(
                      fontSize: 14,
                      color: Colors.grey.shade600,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    '$inputValue ${_unitLabel(l10n, _fromUnit)} = '
                    '${_formatResult(result)} ${_unitLabel(l10n, _toUnit)}',
                    style: TextStyle(
                      fontSize: 13,
                      color: Colors.grey.shade500,
                    ),
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildUnitDropdown({
    required String label,
    required String value,
    required String excludeUnit,
    required ValueChanged<String?> onChanged,
  }) {
    final filteredUnits =
        _units.where((u) => u != excludeUnit).toList();
    final l10n = AppLocalizations.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: AppTheme.textPrimaryLight,
          ),
        ),
        const SizedBox(height: 8),
        DropdownButtonFormField<String>(
          initialValue: filteredUnits.contains(value) ? value : filteredUnits.first,
          isExpanded: true,
          icon:
              const Icon(Icons.keyboard_arrow_down, color: AppTheme.primaryColor),
          decoration: InputDecoration(
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(10),
            ),
            focusedBorder: const OutlineInputBorder(
              borderSide: BorderSide(color: AppTheme.primaryColor, width: 2),
            ),
            contentPadding:
                const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          ),
          items: filteredUnits.map((String unit) {
            return DropdownMenuItem<String>(
              value: unit,
              child: Text(_unitLabel(l10n, unit)),
            );
          }).toList(),
          onChanged: onChanged,
        ),
      ],
    );
  }

  Widget _buildRegionSelector() {
    final l10n = AppLocalizations.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.map_outlined,
                    size: 20, color: AppTheme.primaryColor),
                const SizedBox(width: 8),
                Text(
                  l10n.plotConvRegion,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              l10n.plotConvRegionHint,
              style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
            ),
            const SizedBox(height: 12),
            Row(
              children: _regions.map((region) {
                final isSelected = _region == region;
                return Expanded(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 4),
                    child: GestureDetector(
                      onTap: () => setState(() => _region = region),
                      child: Container(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        decoration: BoxDecoration(
                          color: isSelected
                              ? AppTheme.primaryColor
                              : Colors.transparent,
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color: isSelected
                                ? AppTheme.primaryColor
                                : Colors.grey.shade300,
                          ),
                        ),
                        child: Center(
                          child: Text(
                            _regionLabel(l10n, region),
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w600,
                              color: isSelected
                                  ? Colors.white
                                  : AppTheme.textPrimaryLight,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                );
              }).toList(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickReference() {
    final l10n = AppLocalizations.of(context);
    final rows = _quickRefRows(l10n);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.info_outline,
                    size: 20, color: AppTheme.primaryColor),
                const SizedBox(width: 8),
                Text(
                  l10n.plotConvQuickReference,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            ...List.generate(rows.length, (index) {
              final item = rows[index];
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                decoration: BoxDecoration(
                  color: index.isEven
                      ? AppTheme.primaryColor.withValues(alpha: 0.04)
                      : Colors.transparent,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        item['label']!,
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                    ),
                    Flexible(
                      child: Text(
                        item['value']!,
                        textAlign: TextAlign.right,
                        style: const TextStyle(
                          fontSize: 13,
                          color: AppTheme.primaryColor,
                          fontWeight: FontWeight.w500,
                        ),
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
}
