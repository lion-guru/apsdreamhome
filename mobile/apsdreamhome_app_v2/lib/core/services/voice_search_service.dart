import 'package:flutter/material.dart';
import 'package:speech_to_text/speech_to_text.dart';

/// Service for Hindi & English Voice Search
class VoiceSearchService {
  static final VoiceSearchService _instance = VoiceSearchService._internal();
  factory VoiceSearchService() => _instance;
  VoiceSearchService._internal();

  final SpeechToText _speech = SpeechToText();
  bool _isInitialized = false;

  Future<bool> init() async {
    if (_isInitialized) return true;
    try {
      _isInitialized = await _speech.initialize(
        onError: (err) {},
        onStatus: (status) {},
      );
      return _isInitialized;
    } catch (_) {
      return false;
    }
  }

  bool get isListening => _speech.isListening;

  Future<void> listen({
    required Function(String recognizedWords) onResult,
    required BuildContext context,
  }) async {
    final available = await init();
    if (!available) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('माइक उपलब्ध नहीं है या परमिशन नहीं मिली'),
            duration: Duration(seconds: 2),
          ),
        );
      }
      return;
    }

    if (_speech.isListening) {
      await _speech.stop();
      return;
    }

    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Row(
            children: [
              Icon(Icons.mic, color: Colors.white, size: 20),
              SizedBox(width: 8),
              Expanded(
                child: Text('बोलिए... (जैसे: 2 BHK या एम्स के पास)'),
              ),
            ],
          ),
          backgroundColor: Color(0xFF0D6EFD),
          duration: Duration(seconds: 4),
        ),
      );
    }

    try {
      await _speech.listen(
        onResult: (result) {
          if (result.recognizedWords.isNotEmpty) {
            onResult(result.recognizedWords);
          }
        },
        listenOptions: SpeechListenOptions(
          listenMode: ListenMode.search,
          partialResults: true,
          localeId: 'hi_IN',
          listenFor: const Duration(seconds: 8),
          pauseFor: const Duration(seconds: 3),
        ),
      );
    } catch (_) {}
  }

  Future<void> stop() async {
    if (_speech.isListening) {
      await _speech.stop();
    }
  }
}
