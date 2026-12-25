import 'package:flutter/material.dart';

/// Lightweight inline markdown renderer for assistant chat bubbles:
/// headings (`### ...`), bullet lines (`* ...` / `- ...`), and `**bold**`
/// spans. Shared by the full AI pages and the mini chat widget so raw
/// asterisks never reach the user. No external markdown packages needed.
class ChatMarkdownText extends StatelessWidget {
  final String text;
  final Color color;

  const ChatMarkdownText(this.text, {super.key, this.color = const Color(0xFF1E293B)});

  static const _weight = FontWeight.w700;

  @override
  Widget build(BuildContext context) {
    final baseStyle = TextStyle(fontSize: 14, height: 1.5, color: color);
    final lines = text.replaceAll('\r\n', '\n').split('\n');
    final spans = <InlineSpan>[];

    for (var i = 0; i < lines.length; i++) {
      var line = lines[i];
      final heading = RegExp(r'^\s*#{1,6}\s+').firstMatch(line);
      final bullet = RegExp(r'^\s*[-*•]\s+').firstMatch(line);
      var style = baseStyle;
      var prefix = '';

      if (heading != null) {
        line = line.substring(heading.end);
        style = baseStyle.copyWith(
          fontSize: 15,
          fontWeight: _weight,
          color: const Color(0xFF0B194C),
        );
      } else if (bullet != null) {
        prefix = '\u2022 ';
        line = line.substring(bullet.end);
      }

      if (line.trim().isEmpty) {
        if (i < lines.length - 1 && spans.isNotEmpty) {
          spans.add(const TextSpan(text: '\n\n'));
        }
        continue;
      }

      if (prefix.isNotEmpty) {
        spans.add(TextSpan(text: prefix, style: style));
      }
      spans.addAll(_inlineSpans(line, style));
      if (i < lines.length - 1) {
        spans.add(const TextSpan(text: '\n'));
      }
    }

    return RichText(text: TextSpan(style: baseStyle, children: spans));
  }

  static List<InlineSpan> _inlineSpans(String line, TextStyle style) {
    final boldStyle = style.copyWith(fontWeight: _weight);
    final spans = <InlineSpan>[];
    var cursor = 0;
    for (final match in RegExp(r'\*\*(.+?)\*\*').allMatches(line)) {
      if (match.start > cursor) {
        spans.add(TextSpan(
          text: line.substring(cursor, match.start),
          style: style,
        ));
      }
      spans.add(TextSpan(text: match.group(1), style: boldStyle));
      cursor = match.end;
    }
    if (cursor < line.length) {
      spans.add(TextSpan(text: line.substring(cursor), style: style));
    }
    return spans.isEmpty ? [TextSpan(text: line, style: style)] : spans;
  }
}
