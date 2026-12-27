import 'package:flutter/material.dart';

import '../../../../core/constants/app_constants.dart';
import '../../../../core/theme/app_theme.dart';
import 'self_service_common.dart';
import '../../../../core/localization/app_localizations.dart';

/// Training: course catalogue, detail, enrollment, progress and module
/// completion.
/// APIs: GET /self-service/training, GET /self-service/training/{id},
/// POST /self-service/training/{id}/enroll,
/// GET /self-service/training/{id}/progress,
/// POST /self-service/training/{id}/complete.
class EmployeeTrainingPage extends StatefulWidget {
  const EmployeeTrainingPage({super.key, this.api});

  final SelfServiceApi? api;

  @override
  State<EmployeeTrainingPage> createState() => _EmployeeTrainingPageState();
}

class _EmployeeTrainingPageState extends State<EmployeeTrainingPage> {
  late final SelfServiceApi _api = widget.api ?? SelfServiceApi();
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _courses = [];
  List<Map<String, dynamic>> _progress = [];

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
      // {id} is ignored by the progress endpoint (it returns the signed-in
      // employee's assignments), so 0 is a valid placeholder.
      final results = await Future.wait([
        _api.get(AppConstants.trainingEndpoint),
        _api.get('${AppConstants.trainingEndpoint}/0/progress'),
      ]);
      if (!mounted) return;
      setState(() {
        _courses = asMapList(results[0]['data'] ?? results[0]);
        _progress = asMapList(results[1]['data'] ?? results[1]);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = AppLocalizations.current.couldNotLoadTraining;
        _loading = false;
      });
    }
  }

  String _courseTitle(Map<String, dynamic> c) =>
      firstValue(c, const ['course_title', 'title'], fallback: AppLocalizations.current.courseFallbackLabel);

  Future<void> _openCourse(Map<String, dynamic> course) async {
    final id = int.tryParse('${course['id'] ?? ''}');
    if (id == null) return;
    Map<String, dynamic> detail = course;
    try {
      final res = await _api.get('${AppConstants.trainingEndpoint}/$id');
      final data = asMap(res['data']);
      if (data.isNotEmpty) detail = data;
    } catch (_) {
      // Detail unavailable: show the list row.
    }
    if (!mounted) return;
    List<Map<String, dynamic>> contents;
    try {
      final res =
          await _api.get('${AppConstants.trainingEndpoint}/$id/contents');
      contents = ((res['data'] as List?) ?? const [])
          .whereType<Map<String, dynamic>>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    } catch (_) {
      contents = [];
    }
    if (!mounted) return;

    await showSelfServiceSheet(
      context,
      title: _courseTitle(detail),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          bool busy = false;

          Future<void> enroll() async {
            if (busy) return;
            setSheetState(() => busy = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                '${AppConstants.trainingEndpoint}/$id/enroll',
                data: {'course_id': id},
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text('${res['message'] ?? AppLocalizations.current.enrolledMessage}'),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotEnroll('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          Future<void> completeModule(int contentId) async {
            if (busy) return;
            setSheetState(() => busy = true);
            final messenger = ScaffoldMessenger.of(context);
            final navigator = Navigator.of(ctx);
            try {
              final res = await _api.post(
                '${AppConstants.trainingEndpoint}/$id/complete',
                data: {'content_id': contentId},
              );
              if (!mounted) return;
              navigator.pop();
              messenger.showSnackBar(
                SnackBar(
                  content: Text('${res['message'] ?? AppLocalizations.current.moduleMarkedComplete}'),
                  backgroundColor: AppTheme.successColor,
                ),
              );
              _load();
            } catch (e) {
              if (!mounted) return;
              setSheetState(() => busy = false);
              messenger.showSnackBar(
                SnackBar(
                  content: Text(AppLocalizations.current.couldNotMarkModuleComplete('$e')),
                  backgroundColor: AppTheme.errorColor,
                ),
              );
            }
          }

          final description =
              firstValue(detail, const ['description', 'course_description']);
          final category =
              firstValue(detail, const ['category', 'course_category']);
          final duration =
              firstValue(detail, const ['duration_hours', 'course_duration_hours']);
          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (category.isNotEmpty || duration.isNotEmpty)
                Text(
                  [
                    titleCase(category),
                    if (duration.isNotEmpty) AppLocalizations.of(context).durationHoursLabel(duration),
                  ].where((e) => e.isNotEmpty).join(' • '),
                  style: const TextStyle(
                      fontSize: 11, color: AppTheme.textSecondaryLight),
                ),
              const SizedBox(height: 8),
              Text(
                description.isEmpty ? AppLocalizations.of(context).noCourseDescription : description,
                style: const TextStyle(
                    fontSize: 12.5, color: AppTheme.textPrimaryLight),
              ),
              const SizedBox(height: 16),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: busy ? null : enroll,
                  icon: const Icon(Icons.school_outlined, size: 18),
                  label: Text(AppLocalizations.current.enrollInThisCourse),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppTheme.primaryColor,
                    foregroundColor: Colors.white,
                  ),
                ),
              ),
              const Divider(height: 28),
              Text(
                AppLocalizations.of(context).courseModulesTitle,
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w700,
                  color: AppTheme.textPrimaryLight,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                AppLocalizations.of(context).courseModulesHint,
                style: const TextStyle(
                    fontSize: 11, color: AppTheme.textSecondaryLight),
              ),
              const SizedBox(height: 8),
              if (contents.isEmpty)
                Text(
                  AppLocalizations.of(context).noModuleContentInCourse,
                  style: const TextStyle(
                      fontSize: 12, color: AppTheme.textSecondaryLight),
                )
              else
                for (final item in contents)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 6),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            firstValue(item,
                                const ['title', 'content_title', 'name'],
                                fallback: AppLocalizations.of(context).moduleFallbackLabel('${item['id'] ?? ''}')),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                                fontSize: 12.5,
                                color: AppTheme.textPrimaryLight),
                          ),
                        ),
                        TextButton(
                          onPressed: busy
                              ? null
                              : () => completeModule(
                                  int.tryParse('${item['id'] ?? ''}') ?? 0),
                          child: Text(AppLocalizations.current.completeAction),
                        ),
                      ],
                    ),
                  ),
            ],
          );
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
          if (_progress.isNotEmpty) ...[
            Text(
              AppLocalizations.of(context).myLearningTitle,
              style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryLight,
              ),
            ),
            const SizedBox(height: 8),
            ..._progress.map((p) {
              final progress =
                  (double.tryParse('${p['progress'] ?? ''}') ?? 0).clamp(0, 100);
              return SelfServiceCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            firstValue(p, const ['course_title'],
                                fallback: AppLocalizations.of(context).courseFallbackLabel),
                            style: const TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryLight,
                            ),
                          ),
                        ),
                        StatusChip(status: firstValue(p, const ['status'])),
                      ],
                    ),
                    const SizedBox(height: 8),
                    LinearProgressIndicator(
                      value: progress / 100,
                      minHeight: 6,
                      backgroundColor: Colors.black.withValues(alpha: 0.08),
                      valueColor: const AlwaysStoppedAnimation<Color>(
                          AppTheme.primaryColor),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      AppLocalizations.of(context).percentComplete(progress.toStringAsFixed(0)) +
                          ('${p['due_date'] ?? ''}'.isEmpty ? '' : ' • ${AppLocalizations.of(context).trainingDueLabel(formatDay(p['due_date']))}'),
                      style: const TextStyle(
                          fontSize: 11, color: AppTheme.textSecondaryLight),
                    ),
                  ],
                ),
              );
            }),
            const SizedBox(height: 12),
          ],
          Text(
            AppLocalizations.of(context).availableCoursesTitle,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w700,
              color: AppTheme.textPrimaryLight,
            ),
          ),
          const SizedBox(height: 8),
          if (_courses.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                AppLocalizations.of(context).noTrainingCoursesPublished,
                style: const TextStyle(color: AppTheme.textSecondaryLight),
              ),
            )
          else
            ..._courses.map((c) {
              final category =
                  firstValue(c, const ['category', 'course_category']);
              final duration =
                  firstValue(c, const ['duration_hours', 'course_duration_hours']);
              return SelfServiceCard(
                onTap: () => _openCourse(c),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: AppTheme.successColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(Icons.school_outlined,
                          color: AppTheme.successColor, size: 20),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _courseTitle(c),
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
                            [
                              titleCase(category),
                              if (duration.isNotEmpty) AppLocalizations.of(context).durationHoursLabel(duration),
                            ].where((e) => e.isNotEmpty).join(' • '),
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondaryLight,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Icon(Icons.chevron_right,
                        size: 20, color: Color(0xFF8D8578)),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
