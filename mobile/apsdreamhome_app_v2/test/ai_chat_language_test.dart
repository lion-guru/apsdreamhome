import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

import 'package:apsdreamhome_app_v2/core/localization/locale_controller.dart';

void main() {
  tearDown(() async {
    await LocaleController.instance.setLanguage('en');
  });

  test('LocaleController tracks the selected UI language', () async {
    await LocaleController.instance.setLanguage('hi');
    expect(LocaleController.instance.value.languageCode, 'hi');
    await LocaleController.instance.setLanguage('en');
    expect(LocaleController.instance.value.languageCode, 'en');
  });

  test('every AI chat caller sends the active language to the server', () {
    const callers = <String>[
      'lib/presentation/widgets/ai/ai_chatbot_widget.dart',
      'lib/presentation/pages/ai/ai_chatbot_page.dart',
      'lib/presentation/pages/ai/rag_chat_page.dart',
    ];
    for (final path in callers) {
      final source = File(path).readAsStringSync();
      expect(
        source,
        contains("'language': LocaleController.instance.value.languageCode"),
        reason: '$path must forward the active UI language to the chat API',
      );
    }
  });
}
