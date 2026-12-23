import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class DisclaimerPage extends StatelessWidget {
  const DisclaimerPage({super.key});

  List<_LegalSection> _sections(AppLocalizations l10n) => [
    _LegalSection(
      l10n.disclaimerGeneralTitle,
      l10n.disclaimerGeneralBody,
    ),
    _LegalSection(
      l10n.disclaimerPropertyTitle,
      l10n.disclaimerPropertyBody,
    ),
    _LegalSection(
      l10n.disclaimerCalculatorsTitle,
      l10n.disclaimerCalculatorsBody,
    ),
    _LegalSection(
      l10n.disclaimerLegalTitle,
      l10n.disclaimerLegalBody,
    ),
    _LegalSection(
      l10n.disclaimerThirdPartyTitle,
      l10n.disclaimerThirdPartyBody,
    ),
    _LegalSection(
      l10n.disclaimerNoAdviceTitle,
      l10n.disclaimerNoAdviceBody,
    ),
    _LegalSection(
      l10n.termsLimitationTitle,
      l10n.disclaimerLiabilityBody,
    ),
    _LegalSection(
      l10n.disclaimerChangesTitle,
      l10n.disclaimerChangesBody,
    ),
    _LegalSection(
      l10n.contactUsTitle,
      l10n.disclaimerContactBody,
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final sections = _sections(l10n);
    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: CustomScrollView(
            slivers: [
              SliverToBoxAdapter(child: _buildHeader(context)),
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 40),
                sliver: SliverList.separated(
                  itemCount: sections.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 16),
                  itemBuilder: (context, index) => GlassCard(
                    padding: const EdgeInsets.all(20),
                    opacity: 0.08,
                    blur: 8,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          sections[index].title,
                          style: AppTheme.titleLarge.copyWith(
                            color: AppTheme.accentColor,
                            fontWeight: FontWeight.w700,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          sections[index].content,
                          style: TextStyle(
                            color: Colors.black.withValues(alpha: 0.8),
                            fontSize: 14,
                            height: 1.6,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.all(20),
      child: Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: Container(
              decoration: BoxDecoration(
                color: Colors.black.withValues(alpha: 0.06),
                borderRadius: BorderRadius.circular(10),
              ),
              child: IconButton(
                tooltip: l10n.back,
                onPressed: () => context.pop(),
                icon: const Icon(
                  Icons.arrow_back,
                  color: AppTheme.primaryColor,
                  size: 22,
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Container(
            width: 80,
            height: 80,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
              ),
              borderRadius: BorderRadius.circular(20),
              boxShadow: [
                BoxShadow(
                  color: AppTheme.primaryColor.withValues(alpha: 0.3),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: const Icon(
              Icons.warning_amber_rounded,
              size: 40,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 16),
          ShaderMask(
            shaderCallback: (bounds) => const LinearGradient(
              colors: [AppTheme.primaryColor, AppTheme.accentColor],
            ).createShader(bounds),
            child: Text(
              l10n.disclaimerTitle,
              style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.disclaimerHeaderSubtitle,
            style: Theme.of(
              context,
            ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}

class _LegalSection {
  final String title;
  final String content;
  const _LegalSection(this.title, this.content);
}