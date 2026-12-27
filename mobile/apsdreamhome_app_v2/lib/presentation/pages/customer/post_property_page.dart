import 'dart:io';
import 'package:dio/dio.dart' show FormData, MultipartFile, Options;
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../data/repositories/kyc_repository_provider.dart';

class PostPropertyPage extends ConsumerStatefulWidget {
  /// When set, the form edits this existing listing (PUT) instead of
  /// creating a new one (POST).
  final Map<String, dynamic>? listing;

  const PostPropertyPage({super.key, this.listing});

  @override
  ConsumerState<PostPropertyPage> createState() => _PostPropertyPageState();
}

class _PostPropertyPageState extends ConsumerState<PostPropertyPage> {
  final _formKey = GlobalKey<FormState>();
  final _titleController = TextEditingController();
  final _descriptionController = TextEditingController();
  final _priceController = TextEditingController();
  final _locationController = TextEditingController();
  final _areaController = TextEditingController();
  final _bedroomsController = TextEditingController();
  final _bathroomsController = TextEditingController();

  String _propertyType = 'Plot';
  String _listingType = 'Sell';
  String _furnishing = 'Unfurnished';
  bool _isSubmitting = false;
  List<File> _selectedImages = [];

  final _propertyTypes = ['Plot', 'House', 'Flat', 'Shop', 'Farmhouse', 'Commercial'];
  final _listingTypes = ['Sell', 'Rent'];
  final _furnishingTypes = ['Unfurnished', 'Semi-Furnished', 'Fully-Furnished'];

  /// Furnishing only applies to built properties, not plots/commercial land.
  bool get _showFurnishing => const [
        'House',
        'Flat',
        'Farmhouse',
        'Shop',
      ].contains(_propertyType);

  @override
  void initState() {
    super.initState();
    final l = widget.listing;
    if (l != null) {
      _titleController.text = (l['name'] ?? '').toString();
      _descriptionController.text = (l['description'] ?? '').toString();
      _priceController.text = (l['price'] ?? '').toString();
      _locationController.text =
          (l['location'] ?? l['address'] ?? '').toString();
      _areaController.text = (l['area_sqft'] ?? '').toString();
      _bedroomsController.text = (l['bedrooms'] ?? '').toString();
      _bathroomsController.text = (l['bathrooms'] ?? '').toString();
      final pt = (l['property_type'] ?? '').toString().toLowerCase();
      _propertyType = _propertyTypes.firstWhere(
        (t) => t.toLowerCase() == pt ||
            (pt == 'apartment' && t == 'Flat') ||
            (pt == 'land' && t == 'Plot'),
        orElse: () => 'Plot',
      );
      final lt = (l['listing_type'] ?? '').toString().toLowerCase();
      _listingType = lt == 'rent' ? 'Rent' : 'Sell';
      final fn = (l['furnished'] ?? '').toString().toLowerCase();
      _furnishing = fn.contains('fully')
          ? 'Fully-Furnished'
          : fn.contains('semi')
              ? 'Semi-Furnished'
              : 'Unfurnished';
    }
  }

  @override
  void dispose() {
    _titleController.dispose();
    _descriptionController.dispose();
    _priceController.dispose();
    _locationController.dispose();
    _areaController.dispose();
    _bedroomsController.dispose();
    _bathroomsController.dispose();
    super.dispose();
  }

  Future<void> _pickImages() async {
    final picker = ImagePicker();
    final images = await picker.pickMultiImage(
      maxWidth: 1200,
      maxHeight: 1200,
      imageQuality: 85,
    );
    if (images.isNotEmpty) {
      setState(() {
        _selectedImages.addAll(images.map((x) => File(x.path)));
        if (_selectedImages.length > 10) {
          _selectedImages = _selectedImages.sublist(0, 10);
        }
      });
    }
  }

  void _removeImage(int index) {
    setState(() => _selectedImages.removeAt(index));
  }

  Future<void> _submitProperty() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);

    try {
      final api = ref.read(apiServiceProvider);
      final isEdit = widget.listing != null;
      final fields = <String, dynamic>{
        'name': _titleController.text.trim(),
        'description': _descriptionController.text.trim(),
        'price': double.tryParse(_priceController.text.trim()) ?? 0,
        'property_type': _propertyType.toLowerCase(),
        'listing_type': _listingType.toLowerCase(),
        'location': _locationController.text.trim(),
        'address': _locationController.text.trim(),
        'area_sqft': int.tryParse(_areaController.text.trim()) ?? 0,
        'bedrooms': int.tryParse(_bedroomsController.text.trim()) ?? 0,
        'bathrooms': int.tryParse(_bathroomsController.text.trim()) ?? 0,
        'furnished': _furnishing.toLowerCase().replaceAll('-', '_'),
        'year_built': 0,
      };

      Map<String, dynamic> result;
      if (_selectedImages.isNotEmpty) {
        // Multipart so the first photo actually uploads (previously
        // picked images were silently dropped and the placeholder used).
        final formData = FormData.fromMap({
          ...fields.map((k, v) => MapEntry(k, v.toString())),
          'image': await MultipartFile.fromFile(
            _selectedImages.first.path,
            filename: _selectedImages.first.path.split('/').last,
          ),
        });
        if (isEdit) {
          result = await api.request(
            method: 'PUT',
            endpoint: '/properties/owner-listing/${widget.listing!['id']}',
            data: formData,
            options: Options(headers: {'Content-Type': 'multipart/form-data'}),
          );
        } else {
          result = await api.request(
            method: 'POST',
            endpoint: '/properties/owner-listings',
            data: formData,
            options: Options(headers: {'Content-Type': 'multipart/form-data'}),
          );
        }
      } else if (isEdit) {
        result = await api.put(
          '/properties/owner-listing/${widget.listing!['id']}',
          data: fields,
        );
      } else {
        result = await api.post('/properties/owner-listings', data: fields);
      }

      if (!mounted) return;

      if (result['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text((result['message'] as String?) ??
                AppLocalizations.current.postPropSubmitted),
            backgroundColor: AppTheme.successColor,
            behavior: SnackBarBehavior.floating,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
        );
        context.pop();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text((result['message'] as String?) ??
                AppLocalizations.current.postPropSubmitFailed),
            backgroundColor: AppTheme.errorColor,
            behavior: SnackBarBehavior.floating,
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.current.postPropErrorWith(e.toString())),
          backgroundColor: AppTheme.errorColor,
          behavior: SnackBarBehavior.floating,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
        ),
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.listing != null
            ? l10n.postPropertyEditTitle
            : l10n.postPropertyTitle),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
        elevation: 0,
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildSectionTitle(l10n.postPropSectionDetails),
              const SizedBox(height: 12),
              _buildTextField(
                controller: _titleController,
                label: l10n.postPropTitleLabel,
                hint: l10n.postPropTitleHint,
                icon: Icons.title,
                validator: (v) => v == null || v.trim().isEmpty ? l10n.postPropTitleRequired : null,
              ),
              const SizedBox(height: 12),
              _buildTextField(
                controller: _descriptionController,
                label: l10n.descriptionLabel,
                hint: l10n.postPropDescHint,
                icon: Icons.description,
                maxLines: 3,
                validator: (v) => v == null || v.trim().isEmpty ? l10n.postPropDescRequired : null,
              ),
              const SizedBox(height: 20),

              _buildSectionTitle(l10n.postPropSectionTypePrice),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(child: _buildDropdown(l10n.postPropPropertyType, _propertyType, _propertyTypes, (v) => setState(() => _propertyType = v!))),
                  const SizedBox(width: 12),
                  Expanded(child: _buildDropdown(l10n.postPropListingLabel, _listingType, _listingTypes, (v) => setState(() => _listingType = v!))),
                ],
              ),
              const SizedBox(height: 12),
              _buildTextField(
                controller: _priceController,
                label: l10n.postPropPriceLabel,
                hint: l10n.exampleValue('2500000'),
                icon: Icons.currency_rupee,
                keyboardType: TextInputType.number,
                validator: (v) {
                  if (v == null || v.trim().isEmpty) return l10n.postPropPriceRequired;
                  if (int.tryParse(v.trim()) == null) return l10n.postPropValidPrice;
                  return null;
                },
              ),
              const SizedBox(height: 20),

              _buildSectionTitle(l10n.postPropSectionLocationSize),
              const SizedBox(height: 12),
              _buildTextField(
                controller: _locationController,
                label: l10n.locationLabel,
                hint: l10n.postPropLocationHint,
                icon: Icons.location_on,
                validator: (v) => v == null || v.trim().isEmpty ? l10n.postPropLocationRequired : null,
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(child: _buildTextField(
                    controller: _areaController,
                    label: l10n.postPropAreaSqft,
                    hint: l10n.exampleValue('1200'),
                    icon: Icons.square_foot,
                    keyboardType: TextInputType.number,
                  )),
                  if (_showFurnishing) ...[
                    const SizedBox(width: 12),
                    Expanded(child: _buildDropdown(l10n.postPropFurnishing, _furnishing, _furnishingTypes, (v) => setState(() => _furnishing = v!))),
                  ],
                ],
              ),
              const SizedBox(height: 12),
              if (_propertyType != 'Plot' && _propertyType != 'Shop') ...[
                Row(
                  children: [
                    Expanded(child: _buildTextField(
                      controller: _bedroomsController,
                      label: l10n.bedroomLabel,
                      hint: l10n.exampleValue('3'),
                      icon: Icons.bed,
                      keyboardType: TextInputType.number,
                    )),
                    const SizedBox(width: 12),
                    Expanded(child: _buildTextField(
                      controller: _bathroomsController,
                      label: l10n.bathroomLabel,
                      hint: l10n.exampleValue('2'),
                      icon: Icons.bathroom,
                      keyboardType: TextInputType.number,
                    )),
                  ],
                ),
                const SizedBox(height: 12),
              ],
              const SizedBox(height: 8),

              _buildSectionTitle(l10n.postPropSectionPhotos),
              const SizedBox(height: 12),
              _buildImagePicker(),
              const SizedBox(height: 24),

              _buildSubmitButton(),
              const SizedBox(height: 24),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSectionTitle(String title) {
    return Text(
      title,
      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: AppTheme.primaryColor),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String label,
    required String hint,
    required IconData icon,
    String? Function(String?)? validator,
    TextInputType? keyboardType,
    int maxLines = 1,
  }) {
    return TextFormField(
      controller: controller,
      validator: validator,
      keyboardType: keyboardType,
      maxLines: maxLines,
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        prefixIcon: Icon(icon, color: AppTheme.primaryColor.withValues(alpha: 0.6)),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
    );
  }

  Widget _buildDropdown(String label, String value, List<String> items, void Function(String?) onChanged) {
    return DropdownButtonFormField<String>(
      isExpanded: true,
      initialValue: value,
      onChanged: onChanged,
      decoration: InputDecoration(
        labelText: label,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: AppTheme.primaryColor, width: 2),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: Colors.grey.shade300),
        ),
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
      items: items
          .map((t) => DropdownMenuItem(value: t, child: Text(_optionLabel(t))))
          .toList(),
    );
  }

  /// Localized display text for a dropdown option. The option's English
  /// value stays the submitted value - only the label is translated.
  String _optionLabel(String value) {
    final l10n = AppLocalizations.of(context);
    switch (value) {
      case 'Plot':
        return l10n.plotLabel;
      case 'House':
        return l10n.typeHouse;
      case 'Flat':
        return l10n.typeFlat;
      case 'Shop':
        return l10n.typeShop;
      case 'Farmhouse':
        return l10n.postPropTypeFarmhouse;
      case 'Commercial':
        return l10n.postPropTypeCommercial;
      case 'Sell':
        return l10n.postPropSell;
      case 'Rent':
        return l10n.postPropRent;
      case 'Unfurnished':
        return l10n.furnishingUnfurnished;
      case 'Semi-Furnished':
        return l10n.furnishingSemi;
      case 'Fully-Furnished':
        return l10n.furnishingFully;
      default:
        return value;
    }
  }

  Widget _buildImagePicker() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_selectedImages.isNotEmpty) ...[
          SizedBox(
            height: 100,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _selectedImages.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (context, index) {
                return Stack(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.file(
                        _selectedImages[index],
                        width: 100,
                        height: 100,
                        fit: BoxFit.cover,
                      ),
                    ),
                    Positioned(
                      top: 4,
                      right: 4,
                      child: GestureDetector(
                        onTap: () => _removeImage(index),
                        child: Container(
                          padding: const EdgeInsets.all(4),
                          decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                          child: const Icon(Icons.close, color: Colors.white, size: 16),
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context)
                .postPropPhotosSelected(_selectedImages.length),
            style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
          ),
          const SizedBox(height: 8),
        ],
        OutlinedButton.icon(
          onPressed: _selectedImages.length >= 10 ? null : _pickImages,
          icon: const Icon(Icons.camera_alt, color: AppTheme.primaryColor),
          label: Text(
            _selectedImages.isEmpty
                ? AppLocalizations.of(context).postPropAddPhotos
                : AppLocalizations.of(context).postPropAddMorePhotos,
            style: const TextStyle(color: AppTheme.primaryColor),
          ),
          style: OutlinedButton.styleFrom(
            minimumSize: const Size(double.infinity, 48),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            side: BorderSide(color: AppTheme.primaryColor.withValues(alpha: 0.4)),
          ),
        ),
      ],
    );
  }

  Widget _buildSubmitButton() {
    return SizedBox(
      width: double.infinity,
      height: 50,
      child: ElevatedButton(
        onPressed: _isSubmitting ? null : _submitProperty,
        style: ElevatedButton.styleFrom(
          backgroundColor: AppTheme.primaryColor,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          elevation: 2,
        ),
        child: _isSubmitting
            ? const SizedBox(
                width: 24,
                height: 24,
                child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
              )
            : Text(
                widget.listing != null
                    ? AppLocalizations.of(context).postPropSaveChanges
                    : AppLocalizations.of(context).postPropSubmit,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
              ),
      ),
    );
  }
}
