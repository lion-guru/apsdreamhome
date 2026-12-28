import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Employee expense claims: list, detail (items + approval trail) and a
/// submit form.
/// APIs: GET /self-service/expenses, GET /self-service/expense-categories,
/// GET /self-service/expenses/{id}, POST /self-service/expenses.
class EmployeeExpensesPage extends StatefulWidget {
  const EmployeeExpensesPage({super.key, this.api});

  /// Injectable for widget tests; defaults to the real API.
  final SelfServiceApi? api;

  @override
  State<EmployeeExpensesPage> createState() => _EmployeeExpensesPageState();
}

class _EmployeeExpensesPageState extends State<EmployeeExpensesPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _claims = [];
  List<Map<String, dynamic>> _categories = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.get(AppConstants.expensesEndpoint);
      if (!mounted) return;
      setState(() {
        _claims = asMapList(res['data'] ?? res);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.couldNotLoadExpenseClaimsRetry;
        _loading = false;
      });
    }
  }

  Future<void> _openDetail(Map<String, dynamic> claim) async {
    final id = int.tryParse('${claim['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = claim;
    var detailLoaded = false;
    try {
      final res = await _api.get('${AppConstants.expensesEndpoint}/$id');
      final data = asMap(res['data']);
      if (data.isNotEmpty) {
        detail = data;
        detailLoaded = true;
      }
    } catch (_) {
      // Detail endpoint failed: show what the list row already carried.
    }
    if (!mounted) return;
    final items = asMapList(detail['items']);
    final workflow = asMapList(detail['workflow']);
    await showSelfServiceSheet(
      context,
      title: firstValue(detail, const ['claim_number'], fallback: 'Claim #$id'),
      builder: (ctx) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              StatusChip(status: firstValue(detail, const ['status'])),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  firstValue(detail, const ['category_name', 'category'],
                      fallback: AppLocalizations.of(context).expenseFallbackLabel),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppTheme.textSecondaryLight,
                  ),
                ),
              ),
              Text(
                moneyInr(detail['total_amount']),
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          DetailRow(label: AppLocalizations.of(context).claimDateLabel, value: formatDay(detail['claim_date'])),
          DetailRow(
              label: AppLocalizations.of(context).submittedOnLabel,
              value: formatDateTime(detail['submitted_at'])),
          DetailRow(
              label: 'GST', value: _positive(detail['gst_amount']) ? moneyInr(detail['gst_amount']) : ''),
          DetailRow(
              label: AppLocalizations.of(context).descriptionLabel,
              value: firstValue(detail, const ['description'])),
          if (!detailLoaded)
            Padding(
              padding: const EdgeInsets.only(bottom: 8),
              child: Text(
                AppLocalizations.of(context).itemsAndApprovalTrailLoadFailed,
                style: const TextStyle(
                    fontSize: 11, color: AppTheme.textSecondaryLight),
              ),
            ),
          const SizedBox(height: 4),
          Text(
            AppLocalizations.of(context).itemsCountLabel('${items.length}'),
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (items.isEmpty)
            Text(
              AppLocalizations.of(context).noItemsOnThisClaim,
              style:
                  const TextStyle(fontSize: 12, color: AppTheme.textSecondaryLight),
            )
          else
            ...items.map(_itemCard),
          if (workflow.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              AppLocalizations.of(context).approvalTrailLabel,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            for (var i = 0; i < workflow.length; i++)
              _workflowStep(workflow[i], i, workflow.length),
          ],
        ],
      ),
    );
  }

  Widget _itemCard(Map<String, dynamic> item) {
    final gst = double.tryParse('${item['gst_amount'] ?? ''}') ?? 0;
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: const Color(0xFFF7F3EC),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  firstValue(item, const ['description'], fallback: 'Expense item'),
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w600,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  formatDay(item['expense_date']),
                  style: const TextStyle(
                      fontSize: 10.5, color: AppTheme.textSecondaryLight),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                moneyInr(item['amount']),
                style: const TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              if (gst > 0)
                Text(
                  AppLocalizations.of(context).gstAmountLabel(moneyInr(gst)),
                  style: const TextStyle(
                      fontSize: 10, color: AppTheme.textSecondaryLight),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _workflowStep(Map<String, dynamic> step, int index, int total) {
    final status = firstValue(step, const ['status']);
    final color = statusColor(status);
    final approver =
        firstValue(step, const ['approver_name'], fallback: AppLocalizations.current.approverFallbackLabel);
    final role = titleCase(firstValue(step, const ['approver_role']));
    final delegated = firstValue(step, const ['delegated_name']);
    final comments = firstValue(step, const ['comments']);
    final acted = formatDateTime(
        step['acted_at'] ?? step['updated_at'] ?? step['created_at']);
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Column(
          children: [
            Container(
              width: 22,
              height: 22,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.15),
                shape: BoxShape.circle,
              ),
              child: Center(
                child: Text(
                  '${step['level'] ?? index + 1}',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    color: color,
                  ),
                ),
              ),
            ),
            if (index != total - 1)
              Container(width: 2, height: 34, color: const Color(0xFFE8DFD0)),
          ],
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        role.isEmpty ? approver : '$approver · $role',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textPrimaryLight,
                        ),
                      ),
                    ),
                    StatusChip(status: status),
                  ],
                ),
                if (delegated.isNotEmpty)
                  Text(
                    AppLocalizations.of(context).delegatedToLabel(delegated),
                    style: const TextStyle(
                        fontSize: 10.5, color: AppTheme.textSecondaryLight),
                  ),
                if (comments.isNotEmpty)
                  Text(
                    comments,
                    style: const TextStyle(
                        fontSize: 11, color: AppTheme.textPrimaryLight),
                  ),
                if (acted.isNotEmpty)
                  Text(
                    acted,
                    style: const TextStyle(
                        fontSize: 10, color: AppTheme.textSecondaryLight),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _openSubmitSheet() async {
    if (_categories.isEmpty) {
      try {
        final res = await _api.get(AppConstants.expenseCategoriesEndpoint);
        _categories = asMapList(res['data'] ?? res);
      } catch (_) {
        if (!mounted) return;
        showSelfServiceSnack(
          context,
          AppLocalizations.of(context).couldNotLoadExpenseCategoriesRetry,
          success: false,
        );
        return;
      }
    }
    if (!mounted) return;
    if (_categories.isEmpty) {
      showSelfServiceSnack(
        context,
        AppLocalizations.of(context).noExpenseCategoriesAvailable,
        success: false,
      );
      return;
    }
    await showSelfServiceSheet(
      context,
      title: AppLocalizations.of(context).newExpenseClaim,
      builder: (ctx) => _ExpenseClaimForm(
        api: _api,
        categories: _categories,
        onSubmitted: (message) {
          showSelfServiceSnack(context, message);
          _load();
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) {
      return const Center(
        child: CircularProgressIndicator(color: AppTheme.primaryColor),
      );
    }
    if (_error != null) {
      return SelfServiceErrorView(message: _error!, onRetry: _load);
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          SizedBox(
            width: double.infinity,
            child: ElevatedButton.icon(
              onPressed: _openSubmitSheet,
              icon: const Icon(Icons.add_circle_outline, size: 18),
              label: Text(AppLocalizations.current.newExpenseClaim),
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 16),
          if (_claims.isEmpty)
            SelfServiceEmptyView(
              icon: Icons.receipt_long_outlined,
              title: AppLocalizations.of(context).noExpenseClaimsTitle,
              message: AppLocalizations.of(context).noExpenseClaimsMessage,
            )
          else ...[
            Text(
              AppLocalizations.of(context).myClaimsCount('${_claims.length}'),
              style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            ..._claims.map(_claimCard),
          ],
        ],
      ),
    );
  }

  Widget _claimCard(Map<String, dynamic> claim) {
    final id = claim['id'];
    return SelfServiceCard(
      onTap: () => _openDetail(claim),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppTheme.infoColor.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(Icons.receipt_long_outlined,
                color: AppTheme.infoColor, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  firstValue(claim, const ['claim_number'],
                      fallback: 'Claim #${id ?? ''}'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  '${firstValue(claim, const ['category_name', 'category'], fallback: AppLocalizations.of(context).expenseFallbackLabel)}'
                  ' • ${formatDay(claim['claim_date'] ?? claim['created_at'])}',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppTheme.textSecondaryLight,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                moneyInr(claim['total_amount']),
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              const SizedBox(height: 4),
              StatusChip(status: firstValue(claim, const ['status'])),
            ],
          ),
        ],
      ),
    );
  }
}

bool _positive(dynamic value) {
  final n = double.tryParse('${value ?? ''}') ?? 0;
  return n > 0;
}

String _apiDate(DateTime date) => DateFormat('yyyy-MM-dd').format(date);

/// One editable expense line inside the submit form.
class _ExpenseItemDraft {
  _ExpenseItemDraft(DateTime date)
      : date = date,
        dateCtrl = TextEditingController(text: _apiDate(date)),
        descriptionCtrl = TextEditingController(),
        amountCtrl = TextEditingController();

  DateTime date;
  final TextEditingController dateCtrl;
  final TextEditingController descriptionCtrl;
  final TextEditingController amountCtrl;

  void dispose() {
    dateCtrl.dispose();
    descriptionCtrl.dispose();
    amountCtrl.dispose();
  }
}

class _ExpenseClaimForm extends StatefulWidget {
  const _ExpenseClaimForm({
    required this.api,
    required this.categories,
    required this.onSubmitted,
  });

  final SelfServiceApi api;
  final List<Map<String, dynamic>> categories;
  final ValueChanged<String> onSubmitted;

  @override
  State<_ExpenseClaimForm> createState() => _ExpenseClaimFormState();
}

class _ExpenseClaimFormState extends State<_ExpenseClaimForm> {
  final _formKey = GlobalKey<FormState>();
  final _claimDateCtrl = TextEditingController();
  final _descriptionCtrl = TextEditingController();
  late final List<_ExpenseItemDraft> _items = [_ExpenseItemDraft(_claimDate)];
  DateTime _claimDate = DateTime.now();
  int? _categoryId;
  bool _submitting = false;
  String? _serverError;

  @override
  void initState() {
    super.initState();
    _claimDateCtrl.text = _apiDate(_claimDate);
  }

  @override
  void dispose() {
    _claimDateCtrl.dispose();
    _descriptionCtrl.dispose();
    for (final item in _items) {
      item.dispose();
    }
    super.dispose();
  }

  Future<void> _pickDate({
    required DateTime initial,
    required ValueChanged<DateTime> onPicked,
  }) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 1)),
    );
    if (picked != null) onPicked(picked);
  }

  void _addItem() {
    setState(() => _items.add(_ExpenseItemDraft(_claimDate)));
  }

  void _removeItem(int index) {
    final removed = _items.removeAt(index);
    removed.dispose();
    setState(() {});
  }

  Future<void> _submit() async {
    setState(() => _serverError = null);
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_items.isEmpty) {
      setState(() => _serverError = AppLocalizations.current.addAtLeastOneExpenseItem);
      return;
    }
    setState(() => _submitting = true);
    final payload = <String, dynamic>{
      'category_id': _categoryId,
      'claim_date': _apiDate(_claimDate),
      'description': _descriptionCtrl.text.trim(),
      'items': _items
          .map((item) => <String, dynamic>{
                'expense_date': _apiDate(item.date),
                'description': item.descriptionCtrl.text.trim(),
                'amount': double.tryParse(item.amountCtrl.text.trim()) ?? 0,
              })
          .toList(),
    };
    try {
      final res =
          await widget.api.post(AppConstants.expensesEndpoint, data: payload);
      if (!mounted) return;
      if (res['success'] == true) {
        Navigator.of(context).pop();
        final claimNumber = '${res['claim_number'] ?? ''}';
        widget.onSubmitted(
          '${res['message'] ?? AppLocalizations.current.expenseClaimSubmitted}'
          '${claimNumber.isEmpty ? '' : ' - $claimNumber'}',
        );
      } else {
        setState(() {
          _submitting = false;
          _serverError =
              '${res['error'] ?? res['message'] ?? AppLocalizations.current.couldNotSubmitClaim}';
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _submitting = false;
        _serverError = '$e';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          DropdownButtonFormField<int>(
            key: const Key('expense-category'),
            initialValue: _categoryId,
            decoration: selfServiceFieldDecoration(AppLocalizations.of(context).expenseCategoryRequiredLabel),
            items: widget.categories
                .map(
                  (category) => DropdownMenuItem<int>(
                    value: int.tryParse('${category['id'] ?? ''}'),
                    child: Text(
                      firstValue(category, const ['name'], fallback: AppLocalizations.of(context).categoryFallbackLabel),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                )
                .where((item) => item.value != null)
                .toList(),
            onChanged: (value) => setState(() => _categoryId = value),
            validator: (value) => value == null ? AppLocalizations.of(context).chooseCategoryValidation : null,
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const Key('expense-claim-date'),
            controller: _claimDateCtrl,
            readOnly: true,
            decoration: selfServiceFieldDecoration(AppLocalizations.of(context).claimDateRequiredLabel),
            onTap: () => _pickDate(
              initial: _claimDate,
              onPicked: (picked) => setState(() {
                _claimDate = picked;
                _claimDateCtrl.text = _apiDate(picked);
              }),
            ),
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: const Key('expense-claim-description'),
            controller: _descriptionCtrl,
            maxLines: 2,
            decoration:
                selfServiceFieldDecoration(AppLocalizations.of(context).claimDescriptionOptionalLabel),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: Text(
                  AppLocalizations.of(context).expenseItemsRequiredLabel,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ),
              TextButton.icon(
                onPressed: _addItem,
                icon: const Icon(Icons.add, size: 16),
                label: Text(AppLocalizations.current.addItem),
              ),
            ],
          ),
          const SizedBox(height: 4),
          for (var i = 0; i < _items.length; i++) _itemRow(i),
          const SizedBox(height: 8),
          if (_serverError != null)
            Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: AppTheme.errorColor.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                    color: AppTheme.errorColor.withValues(alpha: 0.35)),
              ),
              child: Text(
                _serverError!,
                style: const TextStyle(
                    fontSize: 12, color: AppTheme.errorColor),
              ),
            ),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _submitting ? null : _submit,
              style: ElevatedButton.styleFrom(
                backgroundColor: AppTheme.primaryColor,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
              child: _submitting
                  ? const SizedBox(
                      height: 18,
                      width: 18,
                      child: CircularProgressIndicator(
                          strokeWidth: 2, color: Colors.white),
                    )
                  : Text(AppLocalizations.current.submitClaim),
            ),
          ),
        ],
      ),
    );
  }

  Widget _itemRow(int index) {
    final item = _items[index];
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(
        color: const Color(0xFFF7F3EC),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  AppLocalizations.of(context).expenseItemNumber('${index + 1}'),
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimaryLight,
                  ),
                ),
              ),
              if (_items.length > 1)
                IconButton(
                  tooltip: AppLocalizations.of(context).removeItemTooltip,
                  onPressed: () => _removeItem(index),
                  icon: const Icon(Icons.delete_outline, size: 18),
                ),
            ],
          ),
          TextFormField(
            key: Key('expense-item-date-$index'),
            controller: item.dateCtrl,
            readOnly: true,
            decoration: selfServiceFieldDecoration(AppLocalizations.of(context).expenseDateRequiredLabel),
            onTap: () => _pickDate(
              initial: item.date,
              onPicked: (picked) => setState(() {
                item.date = picked;
                item.dateCtrl.text = _apiDate(picked);
              }),
            ),
          ),
          const SizedBox(height: 8),
          TextFormField(
            key: Key('expense-item-desc-$index'),
            controller: item.descriptionCtrl,
            decoration: selfServiceFieldDecoration(AppLocalizations.of(context).itemDescriptionRequiredLabel),
            validator: (value) => (value == null || value.trim().isEmpty)
                ? AppLocalizations.of(context).describeExpenseValidation
                : null,
          ),
          const SizedBox(height: 8),
          TextFormField(
            key: Key('expense-item-amount-$index'),
            controller: item.amountCtrl,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: selfServiceFieldDecoration(AppLocalizations.of(context).amountRequiredRupeeLabel),
            validator: (value) {
              final amount = double.tryParse(value ?? '');
              return (amount == null || amount <= 0)
                  ? AppLocalizations.of(context).enterAmountAboveZero
                  : null;
            },
          ),
        ],
      ),
    );
  }
}
