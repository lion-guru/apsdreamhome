import 'package:flutter/material.dart';

import '../../../core/theme/app_theme.dart';

/// Indicative PMAY-Urban income band - exactly the web rules
/// (`CustomerCalcController::pmayChecker`). NOT an eligibility decision.
String pmayCategory(double income) {
  if (income <= 300000) return 'EWS (indicative)';
  if (income <= 600000) return 'LIG (indicative)';
  if (income <= 900000) return 'MIG (indicative)';
  return 'Above the commonly published PMAY-Urban income bands (indicative)';
}

const List<String> pmayDocuments = [
  'Aadhaar cards of household members',
  'PAN card (if available)',
  'Income proof / salary slips or income certificate',
  'Bank passbook or cancelled cheque',
  'Property documents (agreement / registry / allotment letter, as applicable)',
  'Caste/category certificate (only where a category benefit is claimed)',
];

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
        const SnackBar(
          content: Text('Income aur "pucca house" dono bharein'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }
    setState(() => _category = pmayCategory(income));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('PMAY Subsidy Checker'),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const Text(
            'Pradhan Mantri Awas Yojana (Urban) ka indicative band aur required documents. Final eligibility bank aur official PMAY guidelines se confirm hoti hai.',
            style: TextStyle(fontSize: 12, color: Colors.black54),
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _income,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(
              labelText: 'Annual household income (₹)',
              isDense: true,
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 12),
          const Text('Do you own a pucca house?',
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
          const SizedBox(height: 6),
          Row(
            children: [
              for (final option in const ['no', 'yes'])
                Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(option == 'yes' ? 'Yes' : 'No'),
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
              label: const Text('Check indicative band'),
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
                  const Text('Indicative category',
                      style: TextStyle(fontSize: 11, color: Colors.black54)),
                  const SizedBox(height: 2),
                  Text(_category!,
                      style: const TextStyle(
                          fontSize: 15, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 10),
                  const Text('Documents usually needed',
                      style:
                          TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 4),
                  for (final doc in pmayDocuments)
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
