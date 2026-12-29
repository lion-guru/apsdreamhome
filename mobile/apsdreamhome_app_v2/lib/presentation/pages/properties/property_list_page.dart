import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/constants/app_constants.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/models/property_model.dart';
import '../../../core/providers/connectivity_provider.dart';
import '../../providers/property_providers.dart';
import '../../widgets/common_widgets.dart';
import 'property_card.dart';
import 'property_details_sheet.dart';

class PropertyListPage extends ConsumerStatefulWidget {
  const PropertyListPage({super.key});

  @override
  ConsumerState<PropertyListPage> createState() => _PropertyListPageState();
}

class _PropertyListPageState extends ConsumerState<PropertyListPage> {
  final TextEditingController _searchController = TextEditingController();
  String _selectedType = 'All';
  String _selectedStatus = 'All';
  String _sortBy = 'price';

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final propertiesAsync = ref.watch(propertiesProvider(null));
    final isOnline = ref.watch(isOnlineProvider);

    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).propertiesTitle),
        actions: [
          IconButton(
            onPressed: () => context.push('/swipe'),
            icon: const Icon(Icons.auto_awesome, color: Colors.amber),
            tooltip: AppLocalizations.of(context).discoverModeSwipe,
          ),
          IconButton(
            onPressed: () => _showFilterDialog(context),
            icon: const Icon(Icons.filter_list),
            tooltip: AppLocalizations.of(context).filterTooltip,
          ),
          IconButton(
            onPressed: () => _refreshProperties(),
            icon: const Icon(Icons.refresh),
            tooltip: AppLocalizations.of(context).refreshLabel,
          ),
        ],
      ),
      body: Column(
        children: [
          // Search Bar
          Container(
            padding: const EdgeInsets.all(AppConstants.defaultPadding),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: AppLocalizations.of(context).searchProperties,
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        tooltip: AppLocalizations.of(context).clearSearch,
                        onPressed: () {
                          _searchController.clear();
                          setState(() {});
                        },
                        icon: const Icon(Icons.clear),
                      )
                    : null,
              ),
              onChanged: (value) {
                setState(() {});
              },
            ),
          ),

          // Filter Chips
          Container(
            padding: const EdgeInsets.symmetric(
                horizontal: AppConstants.defaultPadding),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _buildFilterChip('All', _selectedType == 'All', (value) {
                    setState(() {
                      _selectedType = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip(
                      'Residential', _selectedType == 'Residential', (value) {
                    setState(() {
                      _selectedType = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip('Commercial', _selectedType == 'Commercial',
                      (value) {
                    setState(() {
                      _selectedType = value;
                    });
                  }),
                  const SizedBox(width: 8),
                  _buildFilterChip('Plot', _selectedType == 'Plot', (value) {
                    setState(() {
                      _selectedType = value;
                    });
                  }),
                ],
              ),
            ),
          ),

          const SizedBox(height: 8),

          // Properties List
          Expanded(
            child: propertiesAsync.when(
              data: (properties) {
                final filteredProperties = _filterProperties(properties);

                if (filteredProperties.isEmpty) {
                  return EmptyStateWidget(
                    title: AppLocalizations.of(context).noPropertiesFoundTitle,
                    subtitle: AppLocalizations.of(context).tryAdjustingFiltersOrSearch,
                  );
                }

                return RefreshIndicator(
                  onRefresh: () => _refreshProperties(),
                  child: ListView.builder(
                    padding: const EdgeInsets.all(AppConstants.defaultPadding),
                    itemCount: filteredProperties.length,
                    itemBuilder: (context, index) {
                      final property = filteredProperties[index];
                      return PropertyCard(
                        property: property,
                        onTap: () => _showPropertyDetails(property),
                        onStatusChange: isOnline
                            ? (newStatus) =>
                                _updatePropertyStatus(property, newStatus)
                            : null,
                      );
                    },
                  ),
                );
              },
              loading: () => Padding(
                padding: const EdgeInsets.all(AppConstants.defaultPadding),
                child: ListView(
                  children: const [
                    ShimmerCard(height: 200),
                    SizedBox(height: 16),
                    ShimmerCard(height: 200),
                    SizedBox(height: 16),
                    ShimmerCard(height: 200),
                  ],
                ),
              ),
              error: (error, stack) => EmptyStateWidget(
                title: AppLocalizations.of(context).errorLoadingProperties,
                subtitle: error.toString(),
                action: ElevatedButton(
                  onPressed: () => _refreshProperties(),
                  child: Text(AppLocalizations.of(context).retry),
                ),
              ),
            ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        tooltip: AppLocalizations.of(context).addProperty,
        onPressed: isOnline ? _addProperty : null,
        child: const Icon(Icons.add),
      ),
    );
  }

  Widget _buildFilterChip(
      String label, bool isSelected, Function(String) onSelected) {
    return FilterChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (selected) {
        if (selected) {
          onSelected(label);
        }
      },
      backgroundColor: Colors.grey.shade200,
      selectedColor: AppTheme.primaryColor.withValues(alpha: 0.2),
      labelStyle: TextStyle(
        color: isSelected ? AppTheme.primaryColor : Colors.black87,
        fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
      ),
    );
  }

  List<PropertyModel> _filterProperties(List<PropertyModel> properties) {
    final filtered = properties.where((property) {
      // Search filter
      final searchQuery = _searchController.text.toLowerCase();
      final matchesSearch = searchQuery.isEmpty ||
          property.title.toLowerCase().contains(searchQuery) ||
          property.location.toLowerCase().contains(searchQuery) ||
          property.description.toLowerCase().contains(searchQuery);

      // Type filter
      final matchesType =
          _selectedType == 'All' || property.type == _selectedType;

      return matchesSearch && matchesType;
    }).toList();

    // Sort
    switch (_sortBy) {
      case 'price':
        filtered.sort((a, b) => a.price.compareTo(b.price));
        break;
      case 'title':
        filtered.sort((a, b) => a.title.compareTo(b.title));
        break;
      case 'location':
        filtered.sort((a, b) => a.location.compareTo(b.location));
        break;
    }

    return filtered;
  }

  void _showFilterDialog(BuildContext context) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(AppLocalizations.of(context).filterAndSort),
        content: StatefulBuilder(
          builder: (context, setDialogState) {
            final loc = AppLocalizations.of(context);
            final statusOptions = <String, String>{
              'All': loc.allLabel,
              'Available': loc.availableStatus,
              'Booked': loc.bookedStatus,
              'Sold': loc.soldStatus,
              'Hold': loc.holdStatus,
            };
            final sortOptions = <String, String>{
              'price': loc.priceLabel,
              'title': loc.titleSortLabel,
              'location': loc.locationLabel,
            };
            return Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                // Status Filter
                Text(loc.statusLabel,
                    style: const TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  children: statusOptions.entries.map((entry) {
                    return ChoiceChip(
                      label: Text(entry.value),
                      selected: _selectedStatus == entry.key,
                      onSelected: (selected) {
                        setDialogState(() {
                          _selectedStatus = entry.key;
                        });
                      },
                    );
                  }).toList(),
                ),

                const SizedBox(height: 16),

                // Sort By
                Text(loc.sortBy,
                    style: const TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  children: sortOptions.entries.map((entry) {
                    return ChoiceChip(
                      label: Text(entry.value),
                      selected: _sortBy == entry.key,
                      onSelected: (selected) {
                        setDialogState(() {
                          _sortBy = entry.key;
                        });
                      },
                    );
                  }).toList(),
                ),
              ],
            );
          },
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(AppLocalizations.of(context).cancel),
          ),
          ElevatedButton(
            onPressed: () {
              setState(() {});
              Navigator.of(context).pop();
            },
            child: Text(AppLocalizations.of(context).applyLabel),
          ),
        ],
      ),
    );
  }

  Future<void> _refreshProperties() async {
    ref.invalidate(propertiesProvider(null));
  }

  void _showPropertyDetails(PropertyModel property) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (context) => PropertyDetailsSheet(property: property),
    );
  }

  void _updatePropertyStatus(PropertyModel property, String newStatus) async {
    // Real update via POST /properties/{id}/status (owner/agent/admin
    // scoped server-side). Previously this only invalidated the list and
    // showed success without calling the API — a fake confirmation.
    try {
      final api = ApiService();
      final response = await api.post(
        '/properties/${property.id}/status',
        data: {'status': newStatus},
      );
      ref.invalidate(propertiesProvider(null));
      if (!mounted) return;
      if (response['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).propertyStatusUpdated)),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text((response['message'] ?? response['error'] ?? AppLocalizations.of(context).statusUpdateFailed).toString())),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).errorWithValue(e.toString()))),
        );
      }
    }
  }

  void _addProperty() {
    context.push('/sell-property');
  }
}

extension StringExtension on String {
  String capitalize() {
    return '${this[0].toUpperCase()}${substring(1)}';
  }
}
