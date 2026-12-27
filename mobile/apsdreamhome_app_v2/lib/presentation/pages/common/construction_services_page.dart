import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';
import '../../../core/localization/app_localizations.dart';

class ConstructionServicesPage extends StatefulWidget {
  const ConstructionServicesPage({super.key});

  @override
  State<ConstructionServicesPage> createState() => _ConstructionServicesPageState();
}

class _ConstructionServicesPageState extends State<ConstructionServicesPage> {
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _projects = [];
  bool _loading = true;
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _locationController = TextEditingController();
  final _budgetController = TextEditingController();
  final _messageController = TextEditingController();
  String _selectedType = 'residential';
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    // No construction-services/projects API exists — the dynamic sections
    // render their honest empty states. (Previously: guaranteed-404 GETs
    // on every visit; the inquiry form below is the live part.)
    if (mounted) {
      setState(() {
        _services = [];
        _projects = [];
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
            Uri.parse('${AppConstants.baseUrl}/construction-services/inquiry'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'name': _nameController.text.trim(),
              'phone': _phoneController.text.trim(),
              'email': _emailController.text.trim(),
              'project_type': _selectedType,
              'budget': _budgetController.text.trim(),
              'location': _locationController.text.trim(),
              'message': _messageController.text.trim(),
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
        final ok = response.statusCode == 200 && data['success'] == true;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(ok
                ? (data['message'] ?? AppLocalizations.of(context).inquirySubmittedSuccess).toString()
                : AppLocalizations.of(context).inquirySubmitFailedCall('9277121112')),
            backgroundColor: ok ? AppTheme.successColor : AppTheme.errorColor,
          ),
        );
        if (ok) {
          _formKey.currentState!.reset();
          _nameController.clear();
          _phoneController.clear();
          _emailController.clear();
          _locationController.clear();
          _budgetController.clear();
          _messageController.clear();
        }
      }
    } catch (_) {
      if (mounted) {
        setState(() => _submitting = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(AppLocalizations.of(context).inquirySubmitFailedCall('9277121112')),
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
    _locationController.dispose();
    _budgetController.dispose();
    _messageController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: MeshGradientBackground(
        colors: const [Color(0xFF0D9488), Color(0xFF14B8A6), Color(0xFF00695C)],
        child: SafeArea(
          child: _loading
              ? const Center(child: CircularProgressIndicator(color: Colors.white))
              : SingleChildScrollView(
                  child: Column(
                    children: [
                      _buildHero(),
                      _buildServicesSection(),
                      _buildProcessSection(),
                      _buildProjectsSection(),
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
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 40, 20, 30),
      child: Column(
        children: [
          Align(
            alignment: Alignment.centerLeft,
            child: Tooltip(
              message: AppLocalizations.of(context).backLabel,
              child: GestureDetector(
                onTap: () => context.pop(),
                child: Container(
                  constraints: const BoxConstraints(
                    minWidth: 48,
                    minHeight: 48,
                  ),
                  alignment: Alignment.center,
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    Icons.arrow_back,
                    color: Colors.white,
                    size: 22,
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 20),
          Container(
            width: 90,
            height: 90,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFF0D9488), Color(0xFF14B8A6)]),
              borderRadius: BorderRadius.circular(22),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF0D9488).withValues(alpha: 0.3),
                  blurRadius: 24,
                  offset: const Offset(0, 10),
                ),
              ],
            ),
            child: const Icon(Icons.construction_rounded, size: 44, color: Colors.white),
          ),
          const SizedBox(height: 20),
          ShaderMask(
            shaderCallback: (bounds) => const LinearGradient(
              colors: [Colors.white, Color(0xFF5EEAD4)],
            ).createShader(bounds),
            child: Text(
              AppLocalizations.of(context).constructionServicesTitle,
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
            AppLocalizations.of(context).constructionServicesSubtitle,
            style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: Colors.white70),
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: 20),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              _statChip('30+', AppLocalizations.of(context).projectsStatLabel),
              const SizedBox(width: 12),
              _statChip('6', AppLocalizations.of(context).activeColoniesStatLabel),
              const SizedBox(width: 12),
              _statChip('24/7', AppLocalizations.of(context).supportStatLabel),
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
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(AppLocalizations.of(context).ourServicesTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(AppLocalizations.of(context).ourServicesSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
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
            itemCount: _services.length,
            itemBuilder: (context, index) {
              final svc = _services[index];
              final colors = [
                const Color(0xFF0D9488),
                const Color(0xFFFF6F00),
                const Color(0xFF00C853),
                const Color(0xFFD32F2F),
                const Color(0xFF2979FF),
                const Color(0xFF6A1B9A),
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
                      svc['title']?.toString() ?? AppLocalizations.of(context).serviceFallbackLabel,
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
                  ],
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildProcessSection() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(AppLocalizations.of(context).ourProcessTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(AppLocalizations.of(context).ourProcessSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          Row(
            children: [
              _processStep('1', AppLocalizations.of(context).processConsultationTitle, AppLocalizations.of(context).processConsultationDesc),
              _processStep('2', AppLocalizations.of(context).processPlanningTitle, AppLocalizations.of(context).processPlanningDesc),
              _processStep('3', AppLocalizations.of(context).processExecutionTitle, AppLocalizations.of(context).processExecutionDesc),
              _processStep('4', AppLocalizations.of(context).processHandoverTitle, AppLocalizations.of(context).processHandoverDesc),
            ],
          ),
        ],
      ),
    );
  }

  Widget _processStep(String num, String title, String desc) {
    return Expanded(
      child: Column(
        children: [
          Container(
            width: 50,
            height: 50,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [Color(0xFF0D9488), Color(0xFF14B8A6)]),
              borderRadius: BorderRadius.circular(25),
            ),
            child: Center(child: Text(num, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 18))),
          ),
          const SizedBox(height: 10),
          Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w600, fontSize: 13)),
          const SizedBox(height: 4),
          Text(desc, style: const TextStyle(color: Colors.white54, fontSize: 10), textAlign: TextAlign.center, maxLines: 2),
        ],
      ),
    );
  }

  Widget _buildProjectsSection() {
    if (_projects.isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(AppLocalizations.of(context).recentProjectsTitle, style: AppTheme.titleLarge.copyWith(color: Colors.white, fontWeight: FontWeight.w700)),
          const SizedBox(height: 8),
          Text(AppLocalizations.of(context).recentProjectsSubtitle, style: const TextStyle(color: Colors.white70, fontSize: 14)),
          const SizedBox(height: 20),
          SizedBox(
            height: 220,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _projects.length,
              separatorBuilder: (_, _) => const SizedBox(width: 14),
              itemBuilder: (context, index) {
                final p = _projects[index];
                final imgUrl = p['image']?.toString() ?? '';
                final isUrl = imgUrl.startsWith('http');

                return GlassCard(
                  width: 280,
                  padding: EdgeInsets.zero,
                  opacity: 0.1,
                  blur: 8,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      ClipRRect(
                        borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
                        child: isUrl
                            ? Image.network(imgUrl, height: 140, width: double.infinity, fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => _projectPlaceholder())
                            : _projectPlaceholder(),
                      ),
                      Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: (p['status'] == 'completed' ? AppTheme.successColor : AppTheme.warningColor).withValues(alpha: 0.2),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                (p['status']?.toString() ?? AppLocalizations.of(context).inProgressLabel).toUpperCase(),
                                style: TextStyle(
                                  color: p['status'] == 'completed' ? AppTheme.successColor : AppTheme.warningColor,
                                  fontSize: 10,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              p['site_name']?.toString() ?? AppLocalizations.of(context).constructionProjectFallback,
                              style: const TextStyle(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w600, fontSize: 14),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              p['location']?.toString() ?? '',
                              style: const TextStyle(color: Color(0xFF9E9E9E), fontSize: 11),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _projectPlaceholder() {
    return Container(
      height: 140,
      width: double.infinity,
      color: Colors.grey.shade800,
      child: const Center(child: Icon(Icons.construction_rounded, size: 40, color: Colors.white30)),
    );
  }

  Widget _buildContactForm() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
      child: GlassCard(
        padding: const EdgeInsets.all(20),
        opacity: 0.12,
        blur: 12,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(AppLocalizations.of(context).getFreeQuoteTitle, style: AppTheme.titleLarge.copyWith(color: AppTheme.textPrimaryLight, fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Text(AppLocalizations.of(context).getFreeQuoteSubtitle, style: const TextStyle(color: AppTheme.textSecondaryLight, fontSize: 13)),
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
                          label: '${AppLocalizations.of(context).fullNameLabel} *',
                          icon: Icons.person_outline_rounded,
                          validator: (v) => v?.trim().isEmpty == true ? AppLocalizations.of(context).requiredField : null,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildField(
                          controller: _phoneController,
                          label: '${AppLocalizations.of(context).phoneLabel} *',
                          icon: Icons.phone_outlined,
                          keyboardType: TextInputType.phone,
                          validator: (v) => v?.trim().isEmpty == true ? AppLocalizations.of(context).requiredField : null,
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
                          label: AppLocalizations.of(context).emailLabel,
                          icon: Icons.email_outlined,
                          keyboardType: TextInputType.emailAddress,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildField(
                          controller: _locationController,
                          label: '${AppLocalizations.of(context).locationLabel} *',
                          icon: Icons.location_on_outlined,
                          validator: (v) => v?.trim().isEmpty == true ? AppLocalizations.of(context).requiredField : null,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: _buildDropdown(),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: _buildField(
                          controller: _budgetController,
                          label: AppLocalizations.of(context).budgetRupeeLabel,
                          icon: Icons.currency_rupee_rounded,
                          keyboardType: TextInputType.number,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  _buildField(
                    controller: _messageController,
                    label: AppLocalizations.of(context).projectDetailsLabel,
                    icon: Icons.description_outlined,
                    maxLines: 4,
                    validator: (v) => v?.trim().isEmpty == true ? AppLocalizations.of(context).requiredField : null,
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
                                Text(AppLocalizations.of(context).submitInquiryLabel, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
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

  Widget _buildDropdown() {
    return DropdownButtonFormField<String>(
      initialValue: _selectedType,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      dropdownColor: Colors.white,
      icon: Icon(Icons.arrow_drop_down_rounded, color: Colors.black.withValues(alpha: 0.5)),
      decoration: InputDecoration(
        labelText: '${AppLocalizations.of(context).projectTypeLabel} *',
        labelStyle: TextStyle(color: Colors.black.withValues(alpha: 0.6)),
        prefixIcon: Icon(Icons.category_outlined, color: Colors.black.withValues(alpha: 0.5), size: 20),
        filled: true,
        fillColor: Colors.black.withValues(alpha: 0.05),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: Colors.black.withValues(alpha: 0.12))),
        focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: AppTheme.accentColor, width: 1.5)),
      ),
      items: [
        'residential',
        'commercial',
        'renovation',
        'infrastructure',
        'turnkey',
      ].map((type) {
        final l10n = AppLocalizations.of(context);
        final label = switch (type) {
          'residential' => l10n.projectTypeResidential,
          'commercial' => l10n.projectTypeCommercial,
          'renovation' => l10n.projectTypeRenovation,
          'infrastructure' => l10n.projectTypeInfrastructure,
          'turnkey' => l10n.projectTypeTurnkey,
          _ => type.toUpperCase(),
        };
        return DropdownMenuItem(
          value: type,
          child: Text(label, style: const TextStyle(color: AppTheme.textPrimaryLight)),
        );
      }).toList(),
      onChanged: (v) => setState(() => _selectedType = v!),
      validator: (v) => v == null ? AppLocalizations.of(context).requiredField : null,
    );
  }

  Widget _buildFooterCTA() {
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
                  child: _contactItem(Icons.phone_rounded, AppLocalizations.of(context).callUsLabel, '9277121112', () => _launchPhone()),
                ),
                Container(width: 1, height: 40, color: Colors.black.withValues(alpha: 0.12)),
                Expanded(
                  child: _contactItem(Icons.email_rounded, AppLocalizations.of(context).emailLabel, 'info@apsdreamhome.com', () => _launchEmail()),
                ),
                Container(width: 1, height: 40, color: Colors.black.withValues(alpha: 0.12)),
                Expanded(
                  child: _contactItem(Icons.location_on_rounded, AppLocalizations.of(context).officeLabel, 'Gorakhpur, UP', null),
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
                label: Text(AppLocalizations.of(context).callNowLabel, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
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

  Future<void> _launchEmail() async {
    await launchUrl(Uri.parse('mailto:info@apsdreamhome.com'));
  }

  IconData _getIcon(String name) {
    switch (name.toLowerCase()) {
      case 'fas fa-home': return Icons.home_rounded;
      case 'fas fa-building': return Icons.apartment_rounded;
      case 'fas fa-drafting-compass': return Icons.architecture_rounded;
      case 'fas fa-road': return Icons.alt_route_rounded;
      case 'fas fa-tools': return Icons.handyman_rounded;
      case 'fas fa-handshake': return Icons.handshake_rounded;
      default: return Icons.construction_rounded;
    }
  }

}
