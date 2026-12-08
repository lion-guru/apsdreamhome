/// Safe numeric parsing for backend JSON money/count fields.
///
/// MySQL DECIMAL/SUM/COUNT values frequently arrive as JSON *strings*
/// (PDO without emulated prepares returns column values as strings), so
/// `(value as num?)` casts crash the page with
/// "type 'String' is not a subtype of type 'num' in type cast".
/// These helpers accept num, String, or null and never throw.
double parseDouble(dynamic value) {
  if (value is num) return value.toDouble();
  if (value == null) return 0;
  return double.tryParse(value.toString()) ?? 0;
}

int parseInt(dynamic value) {
  if (value is num) return value.toInt();
  if (value == null) return 0;
  final text = value.toString();
  return int.tryParse(text) ?? double.tryParse(text)?.toInt() ?? 0;
}

num parseNum(dynamic value) {
  if (value is num) return value;
  if (value == null) return 0;
  return num.tryParse(value.toString()) ?? 0;
}
