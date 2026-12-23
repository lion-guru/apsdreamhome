import 'package:flutter/material.dart';
import 'package:share_plus/share_plus.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

class GstCalculatorPage extends StatefulWidget {
  const GstCalculatorPage({super.key});

  @override
  State<GstCalculatorPage> createState() => _GstCalculatorPageState();
}

class _GstCalculatorPageState extends State<GstCalculatorPage> {
  final _valueController = TextEditingController();

  String _propertyType = 'Affordable';
  String _itcOption = 'Without ITC';
  bool _calculated = false;

  double _gstAmount = 0, _totalWithGst = 0, _gstRate = 0;

  void _calculate() {
    final value = double.tryParse(_valueController.text) ?? 0;
    if (value <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).gstCalcEnterValue),
          backgroundColor: AppTheme.errorColor,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    if (_propertyType == 'Affordable') {
      _gstRate = _itcOption == 'With ITC' ? 1 : 1;
    } else if (_propertyType == 'Under-construction') {
      _gstRate = _itcOption == 'With ITC' ? 1 : 5;
    } else if (_propertyType == 'Commercial') {
      _gstRate = 12;
    } else {
      _gstRate = 0;
    }

    _gstAmount = value * _gstRate / 100;
    _totalWithGst = value + _gstAmount;
    setState(() => _calculated = true);
  }

  void _share() {
    final l10n = AppLocalizations.of(context);
    SharePlus.instance.share(
      ShareParams(
        text: l10n.gstCalcShareText(
          _typeLabel(l10n, _propertyType),
          '$_gstRate',
          _gstAmount.toStringAsFixed(0),
          _totalWithGst.toStringAsFixed(0),
        ),
      ),
    );
  }

  String _typeLabel(AppLocalizations l10n, String type) {
    switch (type) {
      case 'Affordable':
        return l10n.gstCalcAffordable;
      case 'Under-construction':
        return l10n.gstCalcUnderConstruction;
      case 'Commercial':
        return l10n.gstCalcCommercial;
      case 'Ready-to-move':
        return l10n.gstCalcReadyToMove;
      default:
        return type;
    }
  }

  String _itcLabel(AppLocalizations l10n, String option) =>
      option == 'With ITC' ? l10n.gstCalcWithItc : l10n.gstCalcWithoutItc;

  @override
  void dispose() {
    _valueController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).gstCalcTitle),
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
            _buildHeader(),
            const SizedBox(height: 24),
            _buildInputFields(),
            const SizedBox(height: 16),
            _buildOptions(),
            const SizedBox(height: 20),
            _buildCalculateButton(),
            if (_calculated) ...[const SizedBox(height: 24), _buildResults()],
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
          colors: [Color(0xFF7B1FA2), Color(0xFF9C27B0)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.percent_rounded, size: 40, color: Colors.white),
          const SizedBox(height: 12),
          Text(
            l10n.gstCalcTitle,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            l10n.gstCalcHeaderSubtitle,
            style: TextStyle(
              fontSize: 13,
              color: Colors.white.withValues(alpha: 0.85),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildInputFields() {
    final l10n = AppLocalizations.of(context);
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
            l10n.gstCalcPropertyValue,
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
            decoration: InputDecoration(
              labelText: l10n.gstCalcPropertyValueLabel,
              prefixIcon: const Icon(Icons.currency_rupee_rounded),
              border: const OutlineInputBorder(),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildOptions() {
    final l10n = AppLocalizations.of(context);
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
            l10n.gstCalcPropertyType,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w600,
              color: Colors.black87,
            ),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children:
                [
                  'Affordable',
                  'Under-construction',
                  'Commercial',
                  'Ready-to-move',
                ].map((t) {
                  final sel = _propertyType == t;
                  return GestureDetector(
                    onTap: () => setState(() => _propertyType = t),
                    child: Container(
                      constraints: const BoxConstraints(minHeight: 48),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 10,
                      ),
                      decoration: BoxDecoration(
                        color: sel
                            ? AppTheme.primaryColor
                            : Colors.grey.shade100,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        _typeLabel(l10n, t),
                        style: TextStyle(
                          color: sel ? Colors.white : Colors.black54,
                          fontWeight: FontWeight.w600,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  );
                }).toList(),
          ),
          if (_propertyType != 'Ready-to-move') ...[
            const SizedBox(height: 14),
            Text(
              l10n.gstCalcItcOption,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w600,
                color: Colors.black87,
              ),
            ),
            const SizedBox(height: 10),
            Row(
              children: ['With ITC', 'Without ITC'].map((o) {
                final sel = _itcOption == o;
                return Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => _itcOption = o),
                    child: Container(
                      margin: const EdgeInsets.symmetric(horizontal: 4),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      decoration: BoxDecoration(
                        color: sel
                            ? AppTheme.primaryColor
                            : Colors.grey.shade100,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        _itcLabel(l10n, o),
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
          ],
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.blue.shade50,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.blue.shade200),
            ),
            child: Row(
              children: [
                Icon(
                  Icons.info_outline_rounded,
                  size: 16,
                  color: Colors.blue.shade700,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    _propertyType == 'Affordable'
                        ? l10n.gstCalcAffordableInfo
                        : _propertyType == 'Under-construction'
                        ? l10n.gstCalcUnderConstructionInfo
                        : _propertyType == 'Commercial'
                        ? l10n.gstCalcCommercialInfo
                        : l10n.gstCalcReadyToMoveInfo,
                    style: TextStyle(fontSize: 11, color: Colors.blue.shade800),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCalculateButton() {
    return SizedBox(
      width: double.infinity,
      height: 50,
      child: ElevatedButton(
        onPressed: _calculate,
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.primaryColor,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        child: Text(
          AppLocalizations.of(context).gstCalcCalculate,
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
        ),
      ),
    );
  }

  Widget _buildResults() {
    final l10n = AppLocalizations.of(context);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF7B1FA2), Color(0xFF6A1B9A)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(40),
            ),
            child: Center(
              child: Text(
                '$_gstRate%',
                style: const TextStyle(
                  fontSize: 24,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),
          _resultRow(
            l10n.gstCalcAmount,
            '₹${_gstAmount.toStringAsFixed(0)}',
            Colors.amberAccent,
          ),
          const SizedBox(height: 8),
          _resultRow(
            l10n.gstCalcBaseValue,
            '₹${_valueController.text}',
            Colors.white70,
          ),
          const SizedBox(height: 8),
          _resultRow(
            l10n.gstCalcTotalWithGst,
            '₹${_totalWithGst.toStringAsFixed(0)}',
            Colors.white,
          ),
        ],
      ),
    );
  }

  Widget _resultRow(String label, String value, Color color) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(
            color: Colors.white.withValues(alpha: 0.8),
            fontSize: 14,
          ),
        ),
        Text(
          value,
          style: TextStyle(
            color: color,
            fontSize: 16,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}
