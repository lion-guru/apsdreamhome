import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/services/api_service.dart';
import '../../widgets/glass_card.dart';

class AgreementPage extends ConsumerStatefulWidget {
  const AgreementPage({super.key});

  @override
  ConsumerState<AgreementPage> createState() => _AgreementPageState();
}

class _AgreementPageState extends ConsumerState<AgreementPage> {
  final _api = ApiService();
  List<Map<String, dynamic>> _documents = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _loadDocuments();
  }

  Future<void> _loadDocuments() async {
    try {
      final response = await _api.get('/legal/documents');
      if (response['success'] == true && response['data'] != null) {
        final data = response['data'];
        final docs = (data is List ? data : data['documents'] ?? []) as List;
        if (mounted) {
          setState(() {
            _documents = docs.cast<Map<String, dynamic>>();
            _isLoading = false;
          });
        }
      } else {
        if (mounted) setState(() => _isLoading = false);
      }
    } catch (_) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  int get _signedCount => _documents.where((d) {
        final s = (d['verification_status'] ?? d['status'] ?? '').toString().toLowerCase();
        return s == 'signed' || s == 'verified' || s == 'active' || s == 'published';
      }).length;

  String _statusFor(Map<String, dynamic> doc) {
    final s = (doc['verification_status'] ?? doc['status'] ?? '').toString().toLowerCase();
    if (s == 'signed' || s == 'verified' || s == 'active' || s == 'published') return 'signed';
    if (s == 'draft') return 'draft';
    return 'pending_signature';
  }

  void _viewDocument(BuildContext context, String title) {
    showDialog(
      context: context,
      builder: (_) => AlertDialog(
        backgroundColor: const Color(0xFF1A237E),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(title, style: const TextStyle(color: Colors.white)),
        content: const Text(
          'View the full document in the Legal Documents section.',
          style: TextStyle(color: Colors.white70),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text(
              'Cancel',
              style: TextStyle(color: Colors.white54),
            ),
          ),
          TextButton(
            onPressed: () {
              Navigator.pop(context);
              context.push('/legal-documents');
            },
            child: const Text(
              'Open Legal Documents',
              style: TextStyle(color: Color(0xFFFFD700)),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final total = _documents.length;
    final signed = _signedCount;
    final pending = total - signed;

    return Scaffold(
      body: MeshGradientBackground(
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildHeader(context),
                const SizedBox(height: 24),
                if (_isLoading)
                  const Center(
                    child: Padding(
                      padding: EdgeInsets.all(20),
                      child: CircularProgressIndicator(color: AppTheme.primaryColor),
                    ),
                  )
                else ...[
                  _buildStatsRow(total, signed, pending),
                  const SizedBox(height: 24),
                  _buildSectionTitle('Your Agreements'),
                  const SizedBox(height: 16),
                  if (_documents.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 16),
                      child: Text(
                        'No agreements issued yet. Documents issued to you will appear here.',
                        style: TextStyle(color: AppTheme.textSecondaryLight),
                      ),
                    )
                  else
                    ..._documents.map(
                      (doc) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _buildAgreementCard(
                          _AgreementData(
                            (doc['document_name'] ?? doc['title'] ?? 'Document').toString(),
                            (doc['document_type'] ?? doc['category_name'] ?? '').toString(),
                            Icons.description_rounded,
                            AppTheme.primaryColor,
                          ),
                          _statusFor(doc),
                          doc['id']?.toString() ?? '',
                        ),
                      ),
                    ),
                ],
                const SizedBox(height: 24),
                _buildSectionTitle('How E-Sign Works'),
                const SizedBox(height: 12),
                ..._esignSteps.map(
                  (s) => Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: _buildESignStep(s),
                  ),
                ),
                const SizedBox(height: 24),
                _buildFAQSection(),
                const SizedBox(height: 24),
                _buildESignDocumentsLink(),
                const SizedBox(height: 40),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(BuildContext context) {
    return Column(
      children: [
        GestureDetector(
          onTap: () => context.pop(),
          child: Align(
            alignment: Alignment.centerLeft,
            child: Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(
                Icons.arrow_back,
                color: AppTheme.primaryColor,
                size: 22,
              ),
            ),
          ),
        ),
        const SizedBox(height: 20),
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF1565C0), Color(0xFF42A5F5)],
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: const Color(0xFF1565C0).withValues(alpha: 0.3),
                blurRadius: 20,
                offset: const Offset(0, 8),
              ),
            ],
          ),
          child: const Icon(
            Icons.auto_stories_rounded,
            size: 40,
            color: Colors.white,
          ),
        ),
        const SizedBox(height: 16),
        ShaderMask(
          shaderCallback: (bounds) => const LinearGradient(
            colors: [AppTheme.primaryColor, Color(0xFF1565C0)],
          ).createShader(bounds),
          child: Text(
            'Agreements & E-Sign',
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          'View, sign, and manage all your property agreements digitally',
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildStatsRow(int total, int signed, int pending) {
    return Row(
      children: [
        Expanded(
          child: _buildStatCard(
            'Total',
            '$total',
            Icons.description_rounded,
            AppTheme.primaryColor,
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: _buildStatCard(
            'Signed',
            '$signed',
            Icons.check_circle_rounded,
            AppTheme.successColor,
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: _buildStatCard(
            'Pending',
            '$pending',
            Icons.pending_rounded,
            AppTheme.warningColor,
          ),
        ),
      ],
    );
  }

  Widget _buildStatCard(
    String label,
    String count,
    IconData icon,
    Color color,
  ) {
    return GlassCard(
      padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 12),
      opacity: 0.1,
      blur: 6,
      child: Column(
        children: [
          Icon(icon, color: color, size: 24),
          const SizedBox(height: 8),
          Text(
            count,
            style: TextStyle(
              color: color,
              fontWeight: FontWeight.w800,
              fontSize: 22,
            ),
          ),
          Text(
            label,
            style: const TextStyle(
              color: AppTheme.textSecondaryLight,
              fontSize: 12,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionTitle(String title) {
    return Text(
      title,
      style: AppTheme.titleLarge.copyWith(
        color: AppTheme.primaryColor,
        fontWeight: FontWeight.w700,
      ),
    );
  }

  Widget _buildAgreementCard(_AgreementData agreement, String status, [String docId = '']) {
    final statusLabel = switch (status) {
      'signed' => 'Signed',
      'draft' => 'Draft',
      'pending_signature' => 'Pending',
      _ => 'Unknown',
    };
    final statusColor = switch (status) {
      'signed' => AppTheme.successColor,
      'draft' => AppTheme.infoColor,
      'pending_signature' => AppTheme.warningColor,
      _ => Colors.grey,
    };

    return GlassCard(
      padding: const EdgeInsets.all(16),
      opacity: 0.1,
      blur: 8,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: agreement.color.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(agreement.icon, color: agreement.color, size: 22),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      agreement.title,
                      style: const TextStyle(
                        color: AppTheme.primaryColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    Text(
                      agreement.description,
                      style: const TextStyle(
                        color: AppTheme.textSecondaryLight,
                        fontSize: 12,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  statusLabel,
                  style: TextStyle(
                    color: statusColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 11,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              if (status == 'pending_signature')
                Expanded(
                  child: SizedBox(
                    height: 44,
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(10),
                        gradient: const LinearGradient(
                          colors: [
                            AppTheme.primaryColor,
                            AppTheme.secondaryColor,
                          ],
                        ),
                      ),
                      child: ElevatedButton(
                        onPressed: () {
                          if (docId.isNotEmpty) {
                            context.push('/document-esign/$docId');
                          } else {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text('E-sign is available for issued documents'),
                              ),
                            );
                          }
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.transparent,
                          shadowColor: Colors.transparent,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: const Text(
                          'E-Sign Now',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w600,
                            fontSize: 12,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              if (status == 'pending_signature') const SizedBox(width: 8),
              Expanded(
                child: SizedBox(
                  height: 44,
                  child: OutlinedButton(
                    onPressed: () => _viewDocument(context, agreement.title),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppTheme.primaryColor,
                      side: BorderSide(
                        color: AppTheme.primaryColor.withValues(alpha: 0.3),
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: Text(
                      status == 'signed' ? 'Download' : 'View',
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildESignStep(_ESignStepData step) {
    return GlassCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      opacity: 0.06,
      blur: 6,
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
              ),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Center(
              child: Text(
                '${step.number}',
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                  fontSize: 14,
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              step.text,
              style: const TextStyle(
                color: AppTheme.textSecondaryLight,
                fontSize: 13,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFAQSection() {
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.15,
      blur: 10,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Frequently Asked Questions',
            style: TextStyle(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
              fontSize: 16,
            ),
          ),
          const SizedBox(height: 12),
          ..._faqItems.map(
            (faq) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    faq.question,
                    style: const TextStyle(
                      color: AppTheme.primaryColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 13,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    faq.answer,
                    style: const TextStyle(
                      color: AppTheme.textSecondaryLight,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

// ─── Data Classes ───

class _AgreementData {
  final String title;
  final String description;
  final IconData icon;
  final Color color;
  const _AgreementData(this.title, this.description, this.icon, this.color);
}

class _ESignStepData {
  final int number;
  final String text;
  const _ESignStepData(this.number, this.text);
}

final _esignSteps = [
  const _ESignStepData(1, 'Review the agreement document carefully'),
  const _ESignStepData(2, 'Authenticate via Aadhaar OTP or mobile OTP'),
  const _ESignStepData(3, 'Apply your digital signature'),
  const _ESignStepData(4, 'Receive signed copy via email & document locker'),
];

class _FAQItem {
  final String question;
  final String answer;
  const _FAQItem(this.question, this.answer);
}

final _faqItems = [
  const _FAQItem(
    'What is E-Sign?',
    'E-Sign is a legally valid digital signature under the IT Act, 2000. It uses Aadhaar-based authentication to sign documents electronically.',
  ),
  const _FAQItem(
    'Is E-Sign legally binding?',
    'Yes, E-Sign documents are legally valid and enforceable in Indian courts under the Information Technology Act.',
  ),
  const _FAQItem(
    'How long does it take?',
    'The entire E-Sign process takes less than 5 minutes once you review the document.',
  ),
  const _FAQItem(
    'Can I download signed agreements?',
    'Yes, all signed agreements are available for download from the document locker section.',
  ),
];

// ─── Sign Documents Link ───

Widget _buildESignDocumentsLink() {
  return Builder(
    builder: (context) => Center(
      child: GestureDetector(
        onTap: () => GoRouter.of(context).go('/document-esign'),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [AppTheme.primaryColor, Color(0xFF1565C0)],
            ),
            borderRadius: BorderRadius.circular(12),
            boxShadow: [
              BoxShadow(
                color: AppTheme.primaryColor.withValues(alpha: 0.4),
                blurRadius: 20,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: const Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                Icons.draw_rounded,
                color: Colors.white,
                size: 20,
              ),
              SizedBox(width: 8),
              Text(
                'Sign Documents Online →',
                style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                  fontSize: 14,
                ),
              ),
            ],
          ),
        ),
      ),
    ),
  );
}
