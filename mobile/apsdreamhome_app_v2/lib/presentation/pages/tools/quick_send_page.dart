import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

/// QuickSendPage — user-confirmed, one-tap hand-off to the phone's own apps.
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

  static const _templates = <MapEntry<String, String>>[
    MapEntry('EMI reminder',
        'Namaste! Aapki EMI ka due date nazdeek hai. Kripya apne passbook me dekh kar samay par bhugatan karein. Dhanyavaad. - APS Dream Home'),
    MapEntry('Site visit',
        'Namaste! Aapke liye free site visit confirm kar di gayi hai. Hum Saturday/Sunday available hain. Aapka convenience kya hai? - APS Dream Home'),
    MapEntry('Follow-up',
        'Namaste! Aapki property inquiry par maine follow-up karna tha. Kya aap aaj baat kar sakte hain? - APS Dream Home'),
    MapEntry('Payment received',
        'Dhanyavaad! Aapka bhugatan prapt ho gaya hai. Receipt aapke passbook me uplabdh hai. - APS Dream Home'),
  ];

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
    final digits = _digits;
    if (digits.length < 10) {
      _snack('Pehle valid 10-digit mobile number daalein');
      return;
    }
    final uri = Uri(scheme: 'sms', path: digits, queryParameters: {'body': _msgCtrl.text});
    try {
      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      } else {
        _snack('Is device par SMS app uplabdh nahi hai');
      }
    } catch (e) {
      _snack('SMS app kholne me samasya: $e');
    }
  }

  Future<void> _openWhatsApp() async {
    final digits = _digits;
    if (digits.length < 10) {
      _snack('Pehle valid 10-digit mobile number daalein');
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
        _snack('WhatsApp uplabdh nahi hai');
      }
    } catch (e) {
      _snack('WhatsApp kholne me samasya: $e');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Quick Send')),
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
              child: const Text(
                'Ye app khud message nahi bhejta. Text phone ke SMS/WhatsApp app me taiyar ho kar khulega — aapko bas "Send" dabana hai. Isse aapka apna number use hota hai aur carrier/Play limits bhi safe rehti hain.',
                style: TextStyle(fontSize: 12),
              ),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _phoneCtrl,
              keyboardType: TextInputType.phone,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              maxLength: 15,
              decoration: const InputDecoration(
                labelText: 'Customer / Lead mobile',
                prefixIcon: Icon(Icons.phone),
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _msgCtrl,
              maxLines: 5,
              maxLength: 500,
              decoration: const InputDecoration(
                labelText: 'Message',
                alignLabelWithHint: true,
                border: OutlineInputBorder(),
              ),
            ),
            const SizedBox(height: 8),
            const Text('Ready templates', style: TextStyle(fontWeight: FontWeight.bold)),
            Wrap(
              spacing: 8,
              children: _templates.map((t) => ActionChip(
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
                    label: const Text('Open SMS app'),
                    style: ElevatedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _openWhatsApp,
                    icon: const Icon(Icons.chat),
                    label: const Text('Open WhatsApp'),
                    style: ElevatedButton.styleFrom(minimumSize: const Size.fromHeight(48)),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: _msgCtrl.text));
                _snack('Message copy ho gaya');
              },
              icon: const Icon(Icons.copy),
              label: const Text('Copy message'),
            ),
          ],
        ),
      ),
    );
  }
}
