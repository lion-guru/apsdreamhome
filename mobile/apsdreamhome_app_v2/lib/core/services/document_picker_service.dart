import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

/// Opens the system document picker (Android Storage Access Framework) and
/// returns a local cached file path, or null when the user cancels.
///
/// No storage permission is required: the user grants access to the single
/// picked document. Implemented natively in MainActivity because the
/// file_picker plugin's current Android module is incompatible with this
/// project's Gradle setup (and older versions conflict with package_info_plus).
class DocumentPickerService {
  static const MethodChannel _channel =
      MethodChannel('apsdreamhome/documents');

  Future<String?> pickDocument() async {
    if (defaultTargetPlatform != TargetPlatform.android) return null;
    return _channel.invokeMethod<String>('pickDocument');
  }
}
