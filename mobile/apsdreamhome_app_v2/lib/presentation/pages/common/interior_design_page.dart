import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class InteriorDesignPage extends StatefulWidget {
  const InteriorDesignPage({super.key});

  @override
  State<InteriorDesignPage> createState() => _InteriorDesignPageState();
}

class _InteriorDesignPageState extends State<InteriorDesignPage> {
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _portfolio = [];
  List<Map<String, dynamic>> _testimonials = [];
  bool _loading = true;
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _areaController = TextEditingController();
  final _messageController = TextEditingController();
  String _selectedPropertyType = 'apartment';
  String _selectedBudget = '100000';
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    // No interior services/portfolio/testimonials API exists — the
    // dynamic sections render their honest empty states. (Previously:
    // guaranteed-404 GETs on every visit; the inquiry form below is the
    // live part.)
    if (mounted) {
      setState(() {
        _services = [];
        _portfolio = [];
        _testimonials = [];
        _loading = false;
      });
    }
  }

  Future<void> _submitInquiry() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _submitting = true);

    try {
      AppConstants.initBaseUrl();
      final response = await http
          .post(
            Uri.parse('${AppConstants.baseUrl}/service-interest'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'name': _nameController.text.trim(),
              'phone': _phoneController.text.trim(),
              'email': _emailController.text.trim(),
              'property_type': _selectedPropertyType,
              'area': _areaController.text.trim(),
              'budget': _selectedBudget,
              'message': _messageController.text.trim(),
              'service_type': 'interior',
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (mounted) {
        setState(() => _submitting = false);
        Map<String, dynamic> data = {};
        try {
          final decoded = jsonDecode(response.body);
          if (decoded is Map<String, dynamic>) data = decoded;
        } catch (_) {}
        final l10n = AppLocalizations.of(context);
        final ok = response.statusCode == 200 && data['success'] == true;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(ok
                ? (data['message'] ?? l10n.interiorConsultationSubmitted)
                    .toString()
                : l10n.interiorSubmitFailedCall('9277121112')),
            backgroundColor: ok ? AppTheme.successColor : AppTheme.errorColor,
          ),
        );
        if (ok) {
          _formKey.currentState!.reset();
          _nameController.clear();
          _phoneController.clear();
          _emailController.clear();
          _areaController.clear();
          _messageController.clear();
        }
      }
    } catch (_) {
      if (mounted) {
        setState(() => _submitting = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              AppLocalizations.of(
                context,
              ).interiorSubmitFailedCall('9277121112'),
            ),
            backgroundColor: AppTheme.errorColor,
          ),
        );
      }
    }
  }

  @override
  void dispose() {
    _nameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _areaController.dispose();
    _messageController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF1A237E), Color(0xFF4A148C), Color(0xFF6A1B9A)],
        child: SafeArea(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: Colors.white))
              : SingleChildScrollView(
                  child: Column(
                    children: [
                      _buildHero(),
                      _buildServicesSection(),
                      _buildToolsSection(),
                      _buildPortfolioSection(),
                      _buildTestimonialsSection(),
                      _buildContactForm(),
                      _buildFooterCTA(),
                      const SizedBox(height: 40),
                    ],
                  ),
                ),
        ),
      ),
    );
  }

  Widget _buildHero() {
    final l10n = AppLocalizations.of(context);
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 40, 20, 30),
      child: Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: IconButton(
              tooltip: l10n.back,
              onPressed: () => context.pop(),
              icon: Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.arrow_back, color: Colors.white, size: 22),
              ),
            ),
          ),
          const SizedBox(height: 20),
          Container(
            width: 90,
            height: 90,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFF6A1B9A), Color(0xFF9C27B0)]),
              borderRadius: BorderRadius.circular(22),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF6A1B9A).withValues(alpha: 0.3),
                  blurRadius: 24,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: const Icon(Icons.palette_rounded, size: 44, color: Colors.white),
          ),
          const SizedBox(height: 20),
          ShaderMask(
            shaderCallback: (bounds) => const LinearGradient(
              colors: [Colors.white, Color(0xFFE1BEE7)],
            ).createShader(bounds),
            child: Text(
              l10n.interiorHeroTitle,
              style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                height: 1.1,
              ),
              textAlign: TextAlign.center,
            ),
          ),
          const SizedBox(height: 10),
          Text(
            l10n.interiorHeroSubtitle,
            style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: Colors.white70),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              _statChip('200+', l10n.projectsLink),
              const SizedBox(width: 12),
              _statChip('10+', l10n.interiorStatDesigners),
              const SizedBox(width: 12),
              _statChip('98%', l10n.interiorStatSatisfaction),
            ],
          ),
        ],
      ),
    );
  }

  Widget _statChip(String value, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.black.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
      ),
      child: Column(
        children: [
          Text(value, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 18)),
          Text(label, style: TextStyle(color: Colors.white.withValues(alpha: 0.6), fontSize: 11)),
        ],
      ),
    );
  }

  Widget _buildServicesSection() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.interiorDesignServices, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.interiorDesignServicesHint, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 0.9,
              crossAxisSpacing: 14,
              mainAxisSpacing: 14,
            ),
            itemCount: _services.length,
            itemBuilder: (context, index) {
              final svc = _services[index];
              final colors = [
                const Color(0xFF6A1B9A),
                const Color(0xFFE91E63),
                const Color(0xFF00C853),
                const Color(0xFFFF6F00),
                const Color(0xFF2979FF),
                const Color(0xFF00E676),
              ];
              final color = colors[index % colors.length];
              final icon = _getIcon(svc['icon']?.toString() ?? '');

              return GlassCard(
                padding: const EdgeInsets.all(16),
                opacity: 0.1,
                blur: 8,
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        color: color.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(16),
                      ),
                      child: Icon(icon, color: color, size: 26),
                    ),
                    const SizedBox(height: 12),
                    Text(
                      svc['title']?.toString() ?? l10n.interiorDesignServiceFallback,
                      style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 14),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 8),
                    Text(
                      svc['description']?.toString() ?? '',
                      style: TextStyle(color: Colors.black.withValues(alpha: 0.6), fontSize: 11),
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 10),
                    if ((svc['features'] as List?)?.isNotEmpty == true)
                      Wrap(
                        spacing: 6,
                        runSpacing: 4,
                        alignment: WrapAlignment.center,
                        children: (svc['features'] as List).take(3).map((f) {
                          return Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(
                              color: color.withValues(alpha: 0.15),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              f.toString(),
                              style: TextStyle(color: color, fontSize: 9, fontWeight: FontWeight.w500),
                            ),
                          );
                        }).toList(),
                      ),
                    const SizedBox(height: 10),
                    Text(
                      l10n.interiorEnquireNow,
                      style: TextStyle(color: color, fontSize: 11, fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildToolsSection() {
    final l10n = AppLocalizations.of(context);
    final tools = _designTools(l10n);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.interiorFreeTools, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.interiorFreeToolsHint, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 1.1,
              crossAxisSpacing: 14,
              mainAxisSpacing: 14,
            ),
            itemCount: tools.length,
            itemBuilder: (context, index) {
              final tool = tools[index];
              return InkWell(
                  onTap: tool['onTap'] as void Function()?,
                  borderRadius: BorderRadius.circular(16),
                  child: GlassCard(
                    padding: const EdgeInsets.all(16),
                    opacity: 0.1,
                    blur: 8,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Container(
                          width: 56,
                          height: 56,
                          decoration: BoxDecoration(
                            color: (tool['color'] as Color).withValues(alpha: 0.15),
                            borderRadius: BorderRadius.circular(16),
                          ),
                          child: Icon(tool['icon'] as IconData, color: tool['color'] as Color, size: 28),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          tool['title'] as String,
                          style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                          textAlign: TextAlign.center,
                        ),
                        const SizedBox(height: 4),
                        Text(
                          tool['description'] as String,
                          style: TextStyle(color: Colors.black.withValues(alpha: 0.5), fontSize: 10),
                          textAlign: TextAlign.center,
                        ),
],
                ),
              ),
            );
          },
        ),
      ],
    ),
  );
}

  Widget _buildPortfolioSection() {
    if (_portfolio.isEmpty) return const SizedBox.shrink();

    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.interiorPortfolioTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.interiorPortfolioSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          SizedBox(
            height: 240,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _portfolio.length,
              separatorBuilder: (_, _) => const SizedBox(width: 14),
              itemBuilder: (context, index) {
                final item = _portfolio[index];
                final imgUrl = item['image']?.toString() ?? '';
                final isUrl = imgUrl.startsWith('http');

                return GestureDetector(
                  onTap: () => _showPortfolioDetail(item),
                  child: GlassCard(
                    width: 280,
                    padding: EdgeInsets.zero,
                    opacity: 0.1,
                    blur: 8,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        ClipRRect(
                          borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
                          child: Stack(
                            children: [
                              isUrl
                                  ? Image.network(imgUrl, height: 160, width: double.infinity, fit: BoxFit.cover,
                                      errorBuilder: (_, _, _) => _portfolioPlaceholder())
                                  : _portfolioPlaceholder(),
                              Positioned(
                                bottom: 0,
                                left: 0,
                                right: 0,
                                child: Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    gradient: LinearGradient(
                                      begin: Alignment.bottomCenter,
                                      end: Alignment.topCenter,
                                      colors: [Colors.black.withValues(alpha: 0.8), Colors.transparent],
                                    ),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item['title']?.toString() ?? l10n.interiorDesignProjectFallback,
                                        style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 13),
                                      ),
                                      Text(
                                        item['category']?.toString() ?? '',
                                        style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 10),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _portfolioPlaceholder() {
    return Container(
      height: 160,
      width: double.infinity,
      color: Colors.grey.shade800,
      child: const Center(child: Icon(Icons.image_rounded, size: 40, color: Colors.white30)),
    );
  }

  Widget _buildTestimonialsSection() {
    if (_testimonials.isEmpty) return const SizedBox.shrink();

    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(l10n.interiorTestimonialsTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(l10n.interiorTestimonialsSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              childAspectRatio: 0.95,
              crossAxisSpacing: 14,
              mainAxisSpacing: 14,
            ),
            itemCount: _testimonials.length,
            itemBuilder: (context, index) {
              final t = _testimonials[index];
              return GlassCard(
                padding: const EdgeInsets.all(16),
                opacity: 0.1,
                blur: 8,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.format_quote_rounded, size: 28, color: Colors.black.withValues(alpha: 0.25)),
                    const SizedBox(height: 10),
                    Text(
                      t['content']?.toString() ?? t['message']?.toString() ?? '',
                      style: TextStyle(color: Colors.black.withValues(alpha: 0.85), fontSize: 13, height: 1.4),
                      maxLines: 4,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const Spacer(),
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 16,
                          backgroundColor: AppTheme.accentColor.withValues(alpha: 0.2),
                          child: Text(
                            (t['name']?.toString() ?? 'C')[0].toUpperCase(),
                            style: const TextStyle(color: AppTheme.accentColor, fontWeight: FontWeight.w600, fontSize: 12),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                t['name']?.toString() ?? t['client_name']?.toString() ?? l10n.interiorClientFallback,
                                style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 11),
                              ),
                              Text(
                                t['location']?.toString() ?? '',
                                style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 9),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildContactForm() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
      child: GlassCard(
        padding: const EdgeInsets.all(20),
        opacity: 0.12,
        blur: 12,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.interiorConsultationTitle, style: AppTheme.titleLarge.copyWith(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Text(l10n.interiorConsultationSubtitle, style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 13)),
            const SizedBox(height: 20),
            Form(
              key: _formKey,
              child: Column(
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: _buildField(
                          controller: _nameController,
                          label: l10n.fullNameLabel,
                          icon: Icons.person_outline_rounded,
                          validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildField(
                          controller: _phoneController,
                          label: l10n.phoneRequiredLabel,
                          icon: Icons.phone_outlined,
                          keyboardType: TextInputType.phone,
                          validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: _buildField(
                          controller: _emailController,
                          label: l10n.fieldEmail,
                          icon: Icons.email_outlined,
                          keyboardType: TextInputType.emailAddress,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildDropdown(
                          value: _selectedPropertyType,
                          label: l10n.interiorPropertyTypeLabel,
                          icon: Icons.home_outlined,
                          items: [
                            {'value': 'apartment', 'label': l10n.typeApartment},
                            {'value': 'house', 'label': l10n.typeHouse},
                            {'value': 'villa', 'label': l10n.typeVilla},
                            {'value': 'office', 'label': l10n.typeOffice},
                          ],
                          onChanged: (v) => setState(() => _selectedPropertyType = v!),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: _buildField(
                          controller: _areaController,
                          label: l10n.interiorAreaSqftLabel,
                          icon: Icons.square_foot_rounded,
                          keyboardType: TextInputType.number,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildDropdown(
                          value: _selectedBudget,
                          label: l10n.interiorBudgetRangeLabel,
                          icon: Icons.currency_rupee_rounded,
                          items: [
                            {'value': '50000', 'label': l10n.budgetUnder50k},
                            {'value': '100000', 'label': l10n.budget50kTo1L},
                            {'value': '200000', 'label': l10n.budget1LTo2L},
                            {'value': '500000', 'label': l10n.budget2LTo5L},
                            {'value': '1000000', 'label': l10n.budgetAbove5L},
                          ],
                          onChanged: (v) => setState(() => _selectedBudget = v!),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  _buildField(
                    controller: _messageController,
                    label: l10n.requirementsLabel,
                    icon: Icons.description_outlined,
                    maxLines: 3,
                    validator: (v) => v?.trim().isEmpty == true ? l10n.requiredField : null,
                  ),
                  const SizedBox(height: 20),
                  SizedBox(
                    width: double.infinity,
                    height: 52,
                    child: ElevatedButton(
                      onPressed: _submitting ? null : _submitInquiry,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.accentColor,
                        foregroundColor: AppTheme.primaryColor,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        elevation: 0,
                      ),
                      child: _submitting
                          ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2, color: AppTheme.primaryColor))
                          : Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                const Icon(Icons.send_rounded, size: 20),
                                const SizedBox(width: 8),
                                Text(l10n.interiorBookConsultation, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                              ],
                            ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildField({
    required TextEditingController controller,
    required String label,
    required IconData icon,
    TextInputType? keyboardType,
    int maxLines = 1,
    String? Function(String?)? validator,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      maxLines: maxLines,
      validator: validator,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: TextStyle(color: Colors.black.withValues(alpha: 0.6)),
        prefixIcon: Icon(icon, color: Colors.black.withValues(alpha: 0.5), size: 20),
        filled: true,
        fillColor: Colors.black.withValues(alpha: 0.05),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppTheme.accentColor, width: 1.5)),
        errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppTheme.errorColor)),
      ),
    );
  }

  Widget _buildDropdown({
    required String value,
    required String label,
    required IconData icon,
    required List<Map<String, String>> items,
    required void Function(String?) onChanged,
  }) {
    return DropdownButtonFormField<String>(
      initialValue: value,
      isExpanded: true,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      dropdownColor: const Color(0xFF1A1A2E),
      icon: Icon(Icons.arrow_drop_down_rounded, color: Colors.black.withValues(alpha: 0.5)),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: TextStyle(color: Colors.black.withValues(alpha: 0.6)),
        prefixIcon: Icon(icon, color: Colors.black.withValues(alpha: 0.5), size: 20),
        filled: true,
        fillColor: Colors.black.withValues(alpha: 0.05),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppTheme.accentColor, width: 1.5)),
      ),
      items: items.map((item) {
        return DropdownMenuItem(
          value: item['value'],
          child: Text(item['label']!, style: const TextStyle(color: Colors.white)),
        );
      }).toList(),
      onChanged: onChanged,
      validator: (v) =>
          v == null ? AppLocalizations.of(context).requiredField : null,
    );
  }

  Widget _buildFooterCTA() {
    final l10n = AppLocalizations.of(context);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 20),
      child: GlassCard(
        padding: const EdgeInsets.all(20),
        opacity: 0.15,
        blur: 12,
        child: Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: _contactItem(Icons.phone_rounded, l10n.interiorCallUs, '9277121112', () => _launchPhone()),
                ),
                Container(width: 1, height: 40, color: Colors.black.withValues(alpha: 0.12)),
                Expanded(
                  child: _contactItem(Icons.chat_rounded, l10n.whatsappLabel, '9277121112', () => _launchWhatsApp()),
                ),
                Container(width: 1, height: 40, color: Colors.black.withValues(alpha: 0.12)),
                Expanded(
                  child: _contactItem(Icons.location_on_rounded, l10n.interiorVisitUs, 'Gorakhpur, UP', null),
                ),
              ],
            ),
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              height: 48,
              child: ElevatedButton.icon(
                onPressed: () => _launchPhone(),
                icon: const Icon(Icons.phone_rounded, size: 20),
                label: Text(l10n.interiorCallNow, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.warningColor,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _contactItem(IconData icon, String title, String subtitle, VoidCallback? onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Column(
          children: [
            Icon(icon, color: AppTheme.accentColor, size: 24),
            const SizedBox(height: 6),
            Text(title, style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 12)),
            Text(subtitle, style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 10)),
          ],
        ),
      ),
    );
  }

  Future<void> _launchPhone() async {
    await launchUrl(Uri.parse('tel:9277121112'));
  }


  Future<void> _launchWhatsApp() async {
    await launchUrl(Uri.parse('https://wa.me/919277121112'));
  }

  void _showPortfolioDetail(Map<String, dynamic> item) {
    final l10n = AppLocalizations.of(context);
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => Container(
        height: MediaQuery.of(context).size.height * 0.7,
        decoration: const BoxDecoration(
          color: Color(0xFF1A1A2E),
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
        child: Column(
          children: [
            Container(
              width: 40,
              height: 4,
              margin: const EdgeInsets.only(top: 12),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item['title']?.toString() ?? l10n.interiorProjectDetails, style: AppTheme.titleLarge.copyWith(color: Colors.white)),
                    const SizedBox(height: 8),
                    Text(item['category']?.toString() ?? '', style: const TextStyle(color: AppTheme.accentColor, fontSize: 13)),
                    const SizedBox(height: 16),
                    ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: (item['image']?.toString() ?? '').startsWith('http')
                          ? Image.network(item['image']?.toString() ?? '', height: 200, width: double.infinity, fit: BoxFit.cover)
                          : _portfolioPlaceholder(),
                    ),
                    const SizedBox(height: 16),
                    Text(l10n.interiorProjectDetails, style: AppTheme.titleMedium.copyWith(color: Colors.white, fontWeight: FontWeight.w600)),
                    const SizedBox(height: 12),
                    Text(item['description']?.toString() ?? l10n.noDescriptionAvailable, style: const TextStyle(color: Colors.white70, fontSize: 14, height: 1.5)),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  IconData _getIcon(String name) {
    switch (name.toLowerCase()) {
      case 'fas fa-palette': return Icons.palette_rounded;
      case 'fas fa-paint-brush': return Icons.format_paint_rounded;
      case 'fas fa-couch': return Icons.chair_rounded;
      case 'fas fa-lightbulb': return Icons.lightbulb_rounded;
      case 'fas fa-ruler': return Icons.straighten_rounded;
      case 'fas fa-home': return Icons.home_rounded;
      default: return Icons.design_services_rounded;
    }
  }


  List<Map<String, Object?>> _designTools(AppLocalizations l10n) => [
    {'title': l10n.interiorToolCostEstimator, 'icon': Icons.calculate_rounded, 'color': const Color(0xFF6A1B9A), 'description': l10n.interiorToolCostEstimatorDesc, 'onTap': null},
    {'title': l10n.interiorToolRoomPlanner, 'icon': Icons.straighten_rounded, 'color': const Color(0xFF4CAF50), 'description': l10n.interiorToolRoomPlannerDesc, 'onTap': null},
    {'title': l10n.interiorToolBudgetPlanner, 'icon': Icons.pie_chart_rounded, 'color': const Color(0xFFFF6F00), 'description': l10n.interiorToolBudgetPlannerDesc, 'onTap': null},
    {'title': l10n.interiorToolColorPalette, 'icon': Icons.palette_rounded, 'color': const Color(0xFF2979FF), 'description': l10n.interiorToolColorPaletteDesc, 'onTap': null},
    {'title': l10n.interiorToolFurnitureLayout, 'icon': Icons.chair_rounded, 'color': const Color(0xFF4CAF50), 'description': l10n.interiorToolFurnitureLayoutDesc, 'onTap': null},
    {'title': l10n.interiorToolMaterialSelector, 'icon': Icons.format_paint_rounded, 'color': const Color(0xFFE91E63), 'description': l10n.interiorToolMaterialSelectorDesc, 'onTap': null},
  ];
}