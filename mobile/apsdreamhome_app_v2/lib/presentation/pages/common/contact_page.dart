import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../widgets/glass_card.dart';

class ContactPage extends StatefulWidget {
  const ContactPage({super.key});

  @override
  State<ContactPage> createState() => _ContactPageState();
}

class _ContactPageState extends State<ContactPage> {
  final _nameCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _phoneCtrl = TextEditingController();
  final _subjectCtrl = TextEditingController();
  final _messageCtrl = TextEditingController();
  bool _submitting = false;

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _subjectCtrl.dispose();
    _messageCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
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
                _buildContactInfo(),
                const SizedBox(height: 24),
                _buildContactForm(context),
                const SizedBox(height: 24),
                _buildOfficeLocations(),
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
            Icons.contact_mail_rounded,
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
            'Contact Us',
            style: Theme.of(context).textTheme.headlineLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
            ),
          ),
        ),
        const SizedBox(height: 8),
        Text(
          'We\'d love to hear from you. Send us a message and we\'ll respond as soon as possible.',
          style: Theme.of(
            context,
          ).textTheme.bodyMedium?.copyWith(color: AppTheme.textSecondaryLight),
          textAlign: TextAlign.center,
        ),
      ],
    );
  }

  Widget _buildContactInfo() {
    final contacts = [
      const _ContactItem(
        Icons.phone_rounded,
        'Call Us',
        '+91 92771 21112',
        'Mon-Sat 9AM-7PM',
        AppTheme.primaryColor,
      ),
      const _ContactItem(
        Icons.email_rounded,
        'Email Us',
        'info@apsdreamhome.com',
        '24hr response time',
        AppTheme.successColor,
      ),
      const _ContactItem(
        Icons.location_on_rounded,
        'Visit Office',
        'Gorakhpur, Uttar Pradesh',
        'Get directions',
        AppTheme.warningColor,
      ),
      const _ContactItem(
        Icons.chat_rounded,
        'WhatsApp',
        '+91 92771 21112',
        'Instant chat support',
        Color(0xFF25D366),
      ),
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Get in Touch',
          style: AppTheme.titleLarge.copyWith(
            color: AppTheme.primaryColor,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 16),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            childAspectRatio: 1.2,
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
          ),
          itemCount: contacts.length,
          itemBuilder: (context, index) => GlassCard(
            padding: const EdgeInsets.all(16),
            opacity: 0.1,
            blur: 8,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Container(
                  width: 48,
                  height: 48,
                  decoration: BoxDecoration(
                    color: contacts[index].color.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    contacts[index].icon,
                    color: contacts[index].color,
                    size: 24,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  contacts[index].title,
                  style: const TextStyle(
                    color: AppTheme.primaryColor,
                    fontWeight: FontWeight.w600,
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  contacts[index].value,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 12,
                  ),
                  textAlign: TextAlign.center,
                ),
                Text(
                  contacts[index].subtitle,
                  style: const TextStyle(
                    color: AppTheme.textSecondaryLight,
                    fontSize: 10,
                  ),
                  textAlign: TextAlign.center,
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildContactForm(BuildContext context) {
    return GlassCard(
      padding: const EdgeInsets.all(20),
      opacity: 0.1,
      blur: 10,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Send us a Message',
            style: AppTheme.titleLarge.copyWith(
              color: AppTheme.primaryColor,
              fontWeight: FontWeight.w700,
            ),
          ),
          const SizedBox(height: 20),
          _buildFormField('Name', Icons.person_rounded, TextInputType.name, _nameCtrl),
          const SizedBox(height: 14),
          _buildFormField(
            'Email',
            Icons.email_rounded,
            TextInputType.emailAddress,
            _emailCtrl,
          ),
          const SizedBox(height: 14),
          _buildFormField('Phone', Icons.phone_rounded, TextInputType.phone, _phoneCtrl),
          const SizedBox(height: 14),
          _buildFormField('Subject', Icons.subject_rounded, TextInputType.text, _subjectCtrl),
          const SizedBox(height: 14),
          _buildTextArea('Message', _messageCtrl),
          const SizedBox(height: 20),
          SizedBox(
            width: double.infinity,
            height: 50,
            child: DecoratedBox(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(14),
                gradient: const LinearGradient(
                  colors: [AppTheme.primaryColor, AppTheme.secondaryColor],
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppTheme.primaryColor.withValues(alpha: 0.4),
                    blurRadius: 12,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: ElevatedButton(
                onPressed: _submitting ? null : _submitForm,
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.transparent,
                  shadowColor: Colors.transparent,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: Text(
                  _submitting ? 'Sending…' : 'Send Message',
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.w600,
                    fontSize: 15,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFormField(String label, IconData icon, TextInputType type, TextEditingController controller) {
    return TextField(
      controller: controller,
      keyboardType: type,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: const TextStyle(color: AppTheme.textSecondaryLight),
        prefixIcon: Icon(icon, color: const Color(0xFF9E9E9E)),
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppTheme.textSecondaryLight.withValues(alpha: 0.4)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppTheme.textSecondaryLight.withValues(alpha: 0.4)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppTheme.accentColor, width: 2),
        ),
      ),
    );
  }

  Widget _buildTextArea(String label, TextEditingController controller) {
    return TextField(
      controller: controller,
      maxLines: 5,
      style: const TextStyle(color: AppTheme.textPrimaryLight),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: const TextStyle(color: AppTheme.textSecondaryLight),
        prefixIcon: const Padding(
          padding: EdgeInsets.only(bottom: 60),
          child: Icon(Icons.message_rounded, color: Color(0xFF9E9E9E)),
        ),
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppTheme.textSecondaryLight.withValues(alpha: 0.4)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: AppTheme.textSecondaryLight.withValues(alpha: 0.4)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppTheme.accentColor, width: 2),
        ),
      ),
    );
  }

  Widget _buildOfficeLocations() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Our Offices',
          style: AppTheme.titleLarge.copyWith(
            color: AppTheme.primaryColor,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 16),
        ..._offices.map(
          (office) => Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: GlassCard(
              padding: const EdgeInsets.all(16),
              opacity: 0.08,
              blur: 6,
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: office.color.withValues(alpha: 0.2),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(office.icon, color: office.color, size: 22),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          office.name,
                          style: const TextStyle(
                            color: AppTheme.primaryColor,
                            fontWeight: FontWeight.w600,
                            fontSize: 14,
                          ),
                        ),
                        Text(
                          office.address,
                          style: const TextStyle(
                            color: AppTheme.textSecondaryLight,
                            fontSize: 12,
                          ),
                        ),
                        Text(
                          office.phone,
                          style: const TextStyle(
                            color: AppTheme.textSecondaryLight,
                            fontSize: 11,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _submitForm() async {
    final name = _nameCtrl.text.trim();
    final email = _emailCtrl.text.trim();
    final phone = _phoneCtrl.text.trim();
    final message = _messageCtrl.text.trim();
    String? error;
    if (name.isEmpty) {
      error = 'Please enter your name';
    } else if (email.isEmpty || !email.contains('@')) {
      error = 'Please enter a valid email';
    } else if (phone.isEmpty) {
      error = 'Please enter your phone number';
    } else if (message.isEmpty) {
      error = 'Please write a message';
    }
    if (error != null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(error), backgroundColor: AppTheme.errorColor),
      );
      return;
    }
    setState(() => _submitting = true);
    final messenger = ScaffoldMessenger.of(context);
    try {
      final api = ApiService();
      final response = await api.post('/contact', data: {
        'name': name,
        'email': email,
        'phone': phone,
        'subject': _subjectCtrl.text.trim(),
        'message': message,
      });
      if (response['success'] == true) {
        _nameCtrl.clear();
        _emailCtrl.clear();
        _phoneCtrl.clear();
        _subjectCtrl.clear();
        _messageCtrl.clear();
        messenger.showSnackBar(
          const SnackBar(
            content: Text('Message sent successfully! We\'ll get back to you soon.'),
            backgroundColor: AppTheme.successColor,
            behavior: SnackBarBehavior.floating,
          ),
        );
      } else {
        messenger.showSnackBar(
          SnackBar(
            content: Text((response['error'] ?? 'Could not send your message. Please try again.').toString()),
            backgroundColor: AppTheme.errorColor,
          ),
        );
      }
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(content: Text('Could not send your message: $e'), backgroundColor: AppTheme.errorColor),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }
}

class _ContactItem {
  final IconData icon;
  final String title;
  final String value;
  final String subtitle;
  final Color color;
  const _ContactItem(
    this.icon,
    this.title,
    this.value,
    this.subtitle,
    this.color,
  );
}

final _offices = [
  const _OfficeData(
    'Head Office',
    'Gorakhpur, Uttar Pradesh\nNear Medical College',
    '+91 92771 21112',
    Icons.business_rounded,
    AppTheme.primaryColor,
  ),
  const _OfficeData(
    'Site Office - Suryoday',
    'Suryoday Heights, Gorakhpur',
    '+91 92771 21112',
    Icons.location_city_rounded,
    AppTheme.successColor,
  ),
  const _OfficeData(
    'Site Office - Braj Radha',
    'Braj Radha Colony, Gorakhpur',
    '+91 92771 21112',
    Icons.location_city_rounded,
    Color(0xFFFF9800),
  ),
  const _OfficeData(
    'Site Office - Raghunath',
    'Raghunath Nagri, Gorakhpur',
    '+91 92771 21112',
    Icons.location_city_rounded,
    Color(0xFF9C27B0),
  ),
];

class _OfficeData {
  final String name;
  final String address;
  final String phone;
  final IconData icon;
  final Color color;
  const _OfficeData(this.name, this.address, this.phone, this.icon, this.color);
}
