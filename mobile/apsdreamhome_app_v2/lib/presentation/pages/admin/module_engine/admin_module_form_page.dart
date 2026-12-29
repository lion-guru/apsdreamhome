import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/localization/app_localizations.dart';
import '../../../../data/models/admin_module_models.dart';
import '../../../../data/services/admin_module_service.dart';
import 'admin_module_widgets.dart';

/// Create/edit form for one Admin Module Engine record.
///
/// Create mode renders every descriptor field; edit mode renders only the
/// server's `edit_fields`, prefilled from [initialRow] (the detail row the
/// caller already has) or from a detail fetch. On success the page shows the
/// server message and pops `true`, so the caller refreshes its data.
class AdminModuleFormPage extends StatefulWidget {
  final String slug;

  /// Null = create mode; otherwise the record id being edited.
  final int? id;

  /// Test hook: inject a fake client. Production uses the singleton.
  final AdminModuleService? service;

  /// Optional edit-mode prefill row (routed here as `extra` by the detail
  /// screen). When null, the record is fetched before the form renders.
  final Map<String, dynamic>? initialRow;

  const AdminModuleFormPage({
    super.key,
    required this.slug,
    this.id,
    this.service,
    this.initialRow,
  });

  bool get isEdit => id != null;

  @override
  State<AdminModuleFormPage> createState() => _AdminModuleFormPageState();
}

class _AdminModuleFormPageState extends State<AdminModuleFormPage> {
  final _formKey = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  final Map<String, String?> _selectValues = {};

  AdminModuleService get _service =>
      widget.service ?? AdminModuleService.instance;

  AdminModuleForm? _form;
  List<AdminModuleFormField> _visibleFields = const [];
  Object? _error;
  bool _loading = true;
  bool _submitting = false;
  Map<String, String> _fieldErrors = const {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final form = await _service.fetchForm(widget.slug);
      var row = widget.initialRow ?? const <String, dynamic>{};
      if (widget.isEdit && widget.initialRow == null) {
        row = (await _service.fetchDetail(widget.slug, widget.id!)).row;
      }
      if (!mounted) return;
      setState(() {
        _form = form;
        _visibleFields =
            widget.isEdit ? form.editableFields : form.fields;
        _seedControllers(row);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  /// Builds one controller (or select value) per visible field: server value
  /// in edit mode, schema default in create mode.
  void _seedControllers(Map<String, dynamic> row) {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    _controllers.clear();
    _selectValues.clear();
    for (final field in _visibleFields) {
      final raw = widget.isEdit ? row[field.name] : field.defaultValue;
      if (field.isSelect) {
        final value = raw?.toString();
        _selectValues[field.name] =
            value != null && field.options.containsKey(value) ? value : null;
      } else {
        _controllers[field.name] =
            TextEditingController(text: _initialText(field, raw));
      }
    }
  }

  String _initialText(AdminModuleFormField field, dynamic raw) {
    if (raw == null) return '';
    var text = raw.toString();
    if (text == 'null') return '';
    if (field.type == 'int' && raw is num) {
      text = raw.toInt().toString();
    } else if (field.type == 'date' && text.length > 10) {
      // Detail rows carry datetimes ("2026-01-31 10:00:00"); the form wants
      // the date part.
      text = text.substring(0, 10);
    }
    return text;
  }

  /// Mirrors the API rules: required, int range, string length, email shape.
  String? _validateField(AdminModuleFormField field, String? raw) {
    final value = (raw ?? '').trim();
    if (field.required && value.isEmpty) {
      return AppLocalizations.current.fieldIsRequired(field.label);
    }
    if (value.isNotEmpty) {
      switch (field.type) {
        case 'email':
          if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(value)) {
            return AppLocalizations.current.enterValidEmail;
          }
        case 'int':
          final number = int.tryParse(value);
          if (number == null) return AppLocalizations.current.enterNumberLabel;
          if (field.min != null && number < field.min!) {
            return AppLocalizations.current.minimumValueLabel('${field.min}');
          }
          if (field.max != null && number > field.max!) {
            return AppLocalizations.current.maximumValueLabel('${field.max}');
          }
        case 'date':
          if (!RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(value)) {
            return AppLocalizations.current.dateFormatYmdHint;
          }
        default:
          if (field.min != null && value.length < field.min!) {
            return AppLocalizations.current.minimumCharactersLabel('${field.min}');
          }
          if (field.max != null && value.length > field.max!) {
            return AppLocalizations.current.maximumCharactersLabel('${field.max}');
          }
      }
    }
    // Server-side field error (from field_errors) wins after local rules.
    return _fieldErrors[field.name];
  }

  void _clearServerError(String name) {
    if (!_fieldErrors.containsKey(name)) return;
    setState(() {
      _fieldErrors = Map.of(_fieldErrors)..remove(name);
    });
  }

  Future<void> _submit() async {
    if (_submitting || _form == null) return;
    // Stale server errors must not outlive this attempt.
    if (_fieldErrors.isNotEmpty) {
      setState(() => _fieldErrors = const {});
    }
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final payload = <String, dynamic>{};
    for (final field in _visibleFields) {
      if (field.isSelect) {
        final value = _selectValues[field.name];
        if (value != null && value.isNotEmpty) payload[field.name] = value;
        continue;
      }
      final text = _controllers[field.name]?.text.trim() ?? '';
      // Optional empty fields are omitted so the server default applies;
      // required ones were already blocked by validation.
      if (text.isEmpty) continue;
      payload[field.name] =
          field.type == 'int' ? int.tryParse(text) ?? text : text;
    }

    setState(() => _submitting = true);
    try {
      final res = widget.isEdit
          ? await _service.updateRecord(widget.slug, widget.id!, payload)
          : await _service.createRecord(widget.slug, payload);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            res['message']?.toString() ??
                (widget.isEdit ? 'Updated' : 'Created'),
          ),
          backgroundColor: const Color(0xFF15803D),
        ),
      );
      Navigator.of(context).pop(true);
    } on AdminModuleFormException catch (e) {
      if (!mounted) return;
      setState(() {
        _fieldErrors = e.fieldErrors;
        _submitting = false;
      });
      final known = {for (final field in _visibleFields) field.name};
      final unmatched = e.fieldErrors.entries
          .where((entry) => !known.contains(entry.key))
          .map((entry) => entry.value)
          .toList();
      if (e.fieldErrors.isEmpty || unmatched.isNotEmpty) {
        final message = unmatched.isEmpty
            ? e.message
            : '${e.message}: ${unmatched.join(' · ')}';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(message), backgroundColor: Colors.red),
        );
      }
      // Surface the inline errors right away instead of on the next tap.
      _formKey.currentState?.validate();
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.current.saveFailedWithError('$e')),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Future<void> _pickDate(AdminModuleFormField field) async {
    final controller = _controllers[field.name];
    if (controller == null) return;
    final now = DateTime.now();
    final initial = DateTime.tryParse(controller.text.trim()) ?? now;
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(2000),
      lastDate: DateTime(now.year + 10, 12, 31),
    );
    if (picked == null || !mounted) return;
    controller.text = '${picked.year.toString().padLeft(4, '0')}-'
        '${picked.month.toString().padLeft(2, '0')}-'
        '${picked.day.toString().padLeft(2, '0')}';
  }

  @override
  Widget build(BuildContext context) {
    final label = _form?.label ?? '';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AdminModuleHeader(
          title: label.isNotEmpty ? label : widget.slug.replaceAll('-', ' '),
          subtitle: widget.isEdit
              ? AppLocalizations.of(context).editRecordNumber('${widget.id}')
              : AppLocalizations.of(context).createRecordTitle,
          onBack: () => context.pop(),
        ),
        Expanded(child: _body()),
      ],
    );
  }

  Widget _body() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return AdminModuleErrorState(error: _error!, onRetry: _load);
    }
    final form = _form;
    if (form == null) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).formNotFoundTitle,
        message: AppLocalizations.of(context).formNotFoundMessage,
        icon: Icons.search_off,
      );
    }
    final allowed = widget.isEdit ? form.canEdit : form.canCreate;
    if (!allowed) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).noPermissionTitle,
        message: widget.isEdit
            ? AppLocalizations.of(context).noEditPermissionForModule
            : AppLocalizations.of(context).noCreatePermissionForModule,
        icon: Icons.lock_outline,
      );
    }
    if (_visibleFields.isEmpty) {
      return AdminModuleEmptyState(
        title: AppLocalizations.of(context).noEditableFieldTitle,
        message: AppLocalizations.of(context).noEditableFieldMessage,
        icon: Icons.tune,
      );
    }
    return Form(
      key: _formKey,
      autovalidateMode: AutovalidateMode.onUserInteraction,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        children: [
          for (final field in _visibleFields) ...[
            _fieldWidget(field),
            const SizedBox(height: 12),
          ],
          const SizedBox(height: 4),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _submitting ? null : _submit,
              child: _submitting
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(widget.isEdit ? 'Update' : 'Create'),
            ),
          ),
        ],
      ),
    );
  }

  Widget _fieldWidget(AdminModuleFormField field) {
    final key = ValueKey('field-${field.name}');
    final decoration = InputDecoration(
      labelText: field.required ? '${field.label} *' : field.label,
      helperText: field.help,
      helperMaxLines: 2,
      border: const OutlineInputBorder(),
      isDense: true,
    );

    switch (field.type) {
      case 'select':
        return DropdownButtonFormField<String>(
          key: key,
          initialValue: _selectValues[field.name],
          isExpanded: true,
          decoration: decoration,
          items: [
            for (final option in field.options.entries)
              DropdownMenuItem(
                value: option.key,
                child: Text(option.value, overflow: TextOverflow.ellipsis),
              ),
          ],
          onChanged: (value) {
            _selectValues[field.name] = value;
            _clearServerError(field.name);
          },
          validator: (value) {
            if (field.required && (value == null || value.isEmpty)) {
              return '${field.label} is required';
            }
            return _fieldErrors[field.name];
          },
        );
      case 'textarea':
        return TextFormField(
          key: key,
          controller: _controllers[field.name],
          minLines: 2,
          maxLines: 5,
          keyboardType: TextInputType.multiline,
          textInputAction: TextInputAction.newline,
          decoration: decoration,
          validator: (value) => _validateField(field, value),
          onChanged: (_) => _clearServerError(field.name),
        );
      case 'int':
        return TextFormField(
          key: key,
          controller: _controllers[field.name],
          keyboardType: TextInputType.number,
          inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9-]'))],
          decoration: decoration,
          validator: (value) => _validateField(field, value),
          onChanged: (_) => _clearServerError(field.name),
        );
      case 'email':
        return TextFormField(
          key: key,
          controller: _controllers[field.name],
          keyboardType: TextInputType.emailAddress,
          decoration: decoration,
          validator: (value) => _validateField(field, value),
          onChanged: (_) => _clearServerError(field.name),
        );
      case 'date':
        return TextFormField(
          key: key,
          controller: _controllers[field.name],
          keyboardType: TextInputType.datetime,
          decoration: decoration.copyWith(
            hintText: AppLocalizations.of(context).dateFormatYyyyMmDd,
            suffixIcon: IconButton(
              tooltip: AppLocalizations.of(context).pickDateTooltip,
              icon: const Icon(Icons.calendar_today_outlined, size: 18),
              onPressed: () => _pickDate(field),
            ),
          ),
          validator: (value) => _validateField(field, value),
          onChanged: (_) => _clearServerError(field.name),
        );
      default: // text
        return TextFormField(
          key: key,
          controller: _controllers[field.name],
          decoration: decoration,
          validator: (value) => _validateField(field, value),
          onChanged: (_) => _clearServerError(field.name),
        );
    }
  }
}
