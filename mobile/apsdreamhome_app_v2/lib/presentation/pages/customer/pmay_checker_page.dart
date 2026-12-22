import 'package:flutter/material.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';

/// Indicative PMAY-Urban income band - exactly the web rules
/// (`CustomerCalcController::pmayChecker`). NOT an eligibility decision.
String pmayCategory(double income) {
  final l10n = AppLocalizations.current;
  if (income <= 300000) return l10n.pmayBandEws;
  if (income <= 600000) return l10n.pmayBandLig;
  if (income <= 900000) return l10n.pmayBandMig;
  return l10n.pmayBandAbove;
}

List<String> pmayDocuments() {
  final l10n = AppLocalizations.current;
  return [
    l10n.pmayDocAadhaar,
    l10n.pmayDocPan,
    l10n.pmayDocIncome,
    l10n.pmayDocBank,
    l10n.pmayDocProperty,
    l10n.pmayDocCaste,
  ];
}

/// Mirrors the web /user/pmay-checker: a local indicative calculator.
class PmayCheckerPage extends StatefulWidget {
  const PmayCheckerPage({super.key});

  @override
  State<PmayCheckerPage> createState() => _PmayCheckerPageState();
}

class _PmayCheckerPageState extends State<PmayCheckerPage> {
  final _income = TextEditingController();
  String? _ownsPucca;
  String? _category;

  @override
  void dispose() {
    _income.dispose();
    super.dispose();
  }

  void _check() {
    final income = double.tryParse(_income.text.trim()) ?? 0;
    if (income <= 0 || _ownsPucca == null) {
      setState(() => _category = null);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context).pmayFillBoth),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }
    setState(() => _category = pmayCategory(income));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.pmayTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            l10n.pmayIntro,
            style: const TextStyle(fontSize: 12, color: Colors.black54),
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _income,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: InputDecoration(
              labelText: l10n.pmayIncomeLabel,
              isDense: true,
              border: const OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 12),
          Text(l10n.pmayOwnPuccaQuestion,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
          const SizedBox(height: 6),
          Row(
            children: [
              for (final option in const ['no', 'yes'])
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(option == 'yes' ? l10n.yesLabel : l10n.noLabel),
                    selected: _ownsPucca == option,
                    onSelected: (_) => setState(() => _ownsPucca = option),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _check,
              icon: const Icon(Icons.search, size: 18),
              label: Text(l10n.pmayCheckBand),
            ),
          ),
          if (_category != null) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFEFF6FF),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFBFDBFE)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l10n.pmayIndicativeCategory,
                      style: const TextStyle(
                          fontSize: 11, color: Colors.black54)),
                  const SizedBox(height: 2),
                  Text(_category!,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 10),
                  Text(l10n.pmayDocumentsNeeded,
                      style: const TextStyle(
                          fontSize: 12, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 4),
                  for (final doc in pmayDocuments())
                    Padding(
                      padding: const EdgeInsets.only(bottom: 3),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(Icons.check, size: 14, color: Color(0xFF15803D)),
                          const SizedBox(width: 6),
                          Expanded(
                            child: Text(doc,
                                style: const TextStyle(fontSize: 11.5)),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}
