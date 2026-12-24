import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/localization/app_localizations.dart';

/// QuickSendPage - user-confirmed, one-tap hand-off to the phone's own apps.
///
/// HONEST CONTRACT (do not change): this page NEVER sends anything itself.
/// It opens the native SMS app or WhatsApp with the text already typed; the
/// user presses Send in that app. Consumer SIMs have no auto-send API, and a
/// silent sender would break Play policy / carrier limits anyway.
class QuickSendPage extends StatefulWidget {
  final String? initialPhone;
  final String? initialMessage;

  const QuickSendPage({super.key, this.initialPhone, this.initialMessage});

  @override
  State<QuickSendPage> createState() => _QuickSendPageState();
}

class _QuickSendPageState extends State<QuickSendPage> {
  final _phoneCtrl = TextEditingController();
  final _msgCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _phoneCtrl.text = widget.initialPhone ?? '';
    _msgCtrl.text = widget.initialMessage ?? '';
  }

  @override
  void dispose() {
    _phoneCtrl.dispose();
    _msgCtrl.dispose();
    super.dispose();
  }

  String get _digits => _phoneCtrl.text.replaceAll(RegExp(r'\D'), '');

  void _snack(String text) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _openSms() async {
    final l10n = AppLocalizations.of(context);
    final digits = _digits;
    if (digits.length < 10) {
      _snack(l10n.qsInvalidPhone);
      return;
    }
    final uri = Uri(scheme: 'sms', path: digits, queryParameters: {'body': _msgCtrl.text});
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      } else {
        _snack(l10n.qsNoSmsApp);
      }
    } catch (e) {
      _snack(l10n.qsSmsError('$e'));
    }
  }

  Future<void> _openWhatsApp() async {
    final l10n = AppLocalizations.of(context);
    final digits = _digits;
    if (digits.length < 10) {
      _snack(l10n.qsInvalidPhone);
      return;
    }
    final text = Uri.encodeComponent(_msgCtrl.text);
    final app = Uri.parse('whatsapp://send?phone=$digits&text=$text');
    final web = Uri.parse('https://wa.me/$digits?text=$text');
    try {
      if (await canLaunchUrl(app)) {
        await launchUrl(app, mode: LaunchMode.externalApplication);
      } else if (await canLaunchUrl(web)) {
        await launchUrl(web, mode: LaunchMode.externalApplication);
      } else {
        _snack(l10n.qsNoWhatsApp);
      }
    } catch (e) {
      _snack(l10n.qsWhatsAppError('$e'));
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final templates = <MapEntry<String, String>>[
      MapEntry(l10n.qsTemplateEmi, l10n.qsTplEmiBody),
      MapEntry(l10n.qsTemplateSiteVisit, l10n.qsTplSiteVisitBody),
      MapEntry(l10n.qsTemplateFollowUp, l10n.qsTplFollowUpBody),
      MapEntry(l10n.qsTemplatePayment, l10n.qsTplPaymentBody),
    ];
    return Scaffold(
      appBar: AppBar(title: Text(l10n.qsTitle)),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: Colors.amber.shade50,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: Colors.amber.shade300),
              ),
              child: Text(
                l10n.qsDisclaimer,
                style: const TextStyle(fontSize: 12),
              ),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _phoneCtrl,
              keyboardType: TextInputType.phone,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              maxLength: 15,
              decoration: InputDecoration(
                labelText: l10n.qsPhoneLabel,
                prefixIcon: const Icon(Icons.phone),
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _msgCtrl,
              maxLines: 5,
              maxLength: 500,
              decoration: InputDecoration(
                labelText: l10n.qsMessageLabel,
                alignLabelWithHint: true,
                border: const OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 8),
            Text(l10n.qsTemplates, style: const TextStyle(fontWeight: FontWeight.bold)),
            Wrap(
              spacing: 8,
              children: templates.map((t) => ActionChip(
                label: Text(t.key),
                onPressed: () => setState(() => _msgCtrl.text = t.value),
              )).toList(),
            ),
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _openSms,
                    icon: const Icon(Icons.sms),
                    label: Text(l10n.qsOpenSms),
                    style: ElevatedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _openWhatsApp,
                    icon: const Icon(Icons.chat),
                    label: Text(l10n.qsOpenWhatsApp),
                    style: ElevatedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: _msgCtrl.text));
                _snack(l10n.qsCopied);
              },
              icon: const Icon(Icons.copy),
              label: Text(l10n.qsCopyMessage),
            ),
          ],
        ),
      ),
    );
  }
}
