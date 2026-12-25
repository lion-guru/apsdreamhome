import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/colony_service.dart';
import '../../../data/models/colony_model.dart';
import '../../widgets/app_widgets.dart';
import '../../widgets/amenity_chip.dart';

class ColoniesPage extends ConsumerStatefulWidget {
  const ColoniesPage({super.key});

  @override
  ConsumerState<ColoniesPage> createState() => _ColoniesPageState();
}

class _ColoniesPageState extends ConsumerState<ColoniesPage> {
  String _searchQuery = '';
  String? _selectedStatus;
  String? _selectedState;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final coloniesAsync = ref.watch(coloniesProvider);

    return Scaffold(
      backgroundColor: AppTheme.backgroundColor,
      body: Column(
      children: [
        // Search Bar
        Padding(
          padding: const EdgeInsets.all(16),
          child: TextField(
            onChanged: (value) {
              setState(() => _searchQuery = value);
            },
            decoration: InputDecoration(
              hintText: l10n.searchColoniesHint,
              prefixIcon: const Icon(Icons.search),
              filled: true,
              fillColor: AppTheme.surfaceColor,
              suffixIcon: _searchQuery.isNotEmpty
                  ? IconButton(
                      onPressed: () {
                        setState(() => _searchQuery = '');
                      },
                      icon: const Icon(Icons.clear),
                    )
                  : null,
            ),
          ),
        ),

        // Active Filters
        if (_selectedStatus != null || _selectedState != null)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: [
                if (_selectedStatus != null && _selectedStatus != 'All')
                  Chip(
                    label: Text(_selectedStatus!),
                    deleteIcon: const Icon(Icons.clear, size: 18),
                    onDeleted: () {
                      setState(() => _selectedStatus = null);
                    },
                  ),
                const SizedBox(width: 8),
                if (_selectedState != null && _selectedState != 'All')
                  Chip(
                    label: Text(_selectedState!),
                    deleteIcon: const Icon(Icons.clear, size: 18),
                    onDeleted: () {
                      setState(() => _selectedState = null);
                    },
                  ),
              ],
            ),
          ),

        // Colonies List
        Expanded(
          child: RefreshIndicator(
            onRefresh: () async => ref.refresh(coloniesProvider),
            child: coloniesAsync.when(
              data: (colonies) {
                var filteredColonies = colonies;

                if (_searchQuery.isNotEmpty) {
                  filteredColonies = filteredColonies.where((c) {
                    return c.name.toLowerCase().contains(_searchQuery.toLowerCase()) ||
                        c.location.toLowerCase().contains(_searchQuery.toLowerCase()) ||
                        c.district.toLowerCase().contains(_searchQuery.toLowerCase());
                  }).toList();
                }

                if (_selectedStatus != null && _selectedStatus != 'All') {
                  filteredColonies = filteredColonies
                      .where((c) => c.status.toLowerCase() == _selectedStatus!.toLowerCase())
                      .toList();
                }

                if (_selectedState != null && _selectedState != 'All') {
                  filteredColonies = filteredColonies
                      .where((c) => c.state == _selectedState)
                      .toList();
                }

                if (filteredColonies.isEmpty) {
                  if (colonies.isEmpty) {
                    return ListView(
                      children: [
                        const SizedBox(height: 100),
                        AppWidgets.errorWidget(
                          message: l10n.couldNotLoadColoniesHint,
                          onRetry: () => ref.refresh(coloniesProvider),
                        ),
                      ],
                    );
                  }
                  return ListView(
                    children: [
                      const SizedBox(height: 100),
                      AppWidgets.emptyState(
                        title: l10n.noColoniesFound,
                        subtitle: l10n.tryAdjustingFilters,
                        onAction: () {
                          setState(() {
                            _searchQuery = '';
                            _selectedStatus = null;
                            _selectedState = null;
                          });
                        },
                        actionLabel: l10n.clearFilters,
                      ),
                    ],
                  );
                }

                return ListView.builder(
                  padding: const EdgeInsets.fromLTRB(
                    16,
                    16,
                    16,
                    kBottomNavigationBarHeight + 32,
                  ),
                  itemCount: filteredColonies.length,
                  itemBuilder: (context, index) {
                    final colony = filteredColonies[index];
                    return _buildColonyCard(context, colony);
                  },
                );
              },
              loading: () => ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: 5,
                itemBuilder: (context, index) {
                  return AppWidgets.shimmerLoading(
                    child: Container(
                      height: 150,
                      margin: const EdgeInsets.only(bottom: 16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(16),
                      ),
                    ),
                  );
                },
              ),
              error: (error, stack) => ListView(
                children: [
                  const SizedBox(height: 100),
                  AppWidgets.errorWidget(
                    message: l10n.couldNotLoadColoniesHint,
                    onRetry: () => ref.refresh(coloniesProvider),
                  ),
                ],
              ),
            ),
          ),
        ),
      ],
      ),
    );
  }

  Widget _buildColonyCard(BuildContext context, ColonyModel colony) {
    final l10n = AppLocalizations.of(context);
    return AppWidgets.customCard(
      // Card tap opens the rich colony detail page (hero, pricing,
      // amenities — like the website); the interactive plot grid is
      // reached from there via 'View N Plots' / 'View Plot Grid'.
      onTap: () => context.push('/colony-detail/${colony.id}'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Stack(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(12),
                child: Container(
                  width: double.infinity,
                  height: MediaQuery.of(context).size.width > 600 ? 180 : 140,
                  color: Colors.grey.shade200,
                  child: colony.displayImages.isNotEmpty
                      ? Image.network(
                          colony.displayImages.first,
                          fit: BoxFit.cover,
                          errorBuilder: (context, error, stackTrace) {
                            return Center(
                              child: Icon(
                                Icons.landscape_outlined,
                                size: 40,
                                color: Colors.grey.shade400,
                              ),
                            );
                          },
                        )
                      : Center(
                          child: Icon(
                            Icons.landscape_outlined,
                            size: 40,
                            color: Colors.grey.shade400,
                          ),
                        ),
                ),
              ),
              Positioned(
                top: 12,
                left: 12,
                child: AppWidgets.statusBadge(status: colony.status),
              ),
              Positioned(
                top: 12,
                right: 12,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(color: Colors.black.withValues(alpha: 0.1), blurRadius: 10),
                    ],
                  ),
                  child: Text(
                    l10n.availableCount(colony.availablePlots),
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppTheme.successColor),
                  ),
                ),
              ),
              Positioned(
                bottom: 12,
                left: 12,
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: Colors.black.withValues(alpha: 0.70),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: const Color(0xFFE5A93C), width: 0.8),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.verified, size: 12, color: Color(0xFFE5A93C)),
                      const SizedBox(width: 4),
                      Text(
                        l10n.reraVerificationOnRequest,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                          letterSpacing: 0.4,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      colony.name,
                      style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.bold),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Row(
                      children: [
                        Icon(Icons.location_on_outlined, size: 16, color: Colors.grey.shade500),
                        const SizedBox(width: 4),
                        Expanded(
                          child: Text(
                            [
                              if (colony.district.isNotEmpty) colony.district,
                              if (colony.state.isNotEmpty) colony.state,
                            ].join(', '),
                            style: TextStyle(fontSize: 13, color: Colors.grey.shade600),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    if (colony.amenities != null && colony.amenities!.isNotEmpty)
                      Wrap(
                        spacing: 6,
                        runSpacing: 4,
                        children: colony.amenities!
                            .take(3)
                            .map((amenity) =>
                                AmenityChip(name: amenity, compact: true))
                            .toList(),
                      ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 120),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(l10n.startingFrom, style: TextStyle(fontSize: 11, color: Colors.grey.shade500), maxLines: 1, overflow: TextOverflow.ellipsis),
                    const SizedBox(height: 4),
                    AppWidgets.priceTag(
                      amount: colony.pricePerSqft,
                      prefix: '₹',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: AppTheme.primaryColor),
                    ),
                    const SizedBox(height: 4),
                    Text(l10n.perSqftLabel, style: TextStyle(fontSize: 11, color: Colors.grey.shade500), maxLines: 1, overflow: TextOverflow.ellipsis),
                  ],
                ),
              ),
            ],
          ),
          // Block-wise starting rates (from actual plot rows) on their own
          // full-width wrapping row so long rate lists never overflow.
          if (colony.blockWisePricing != null &&
              colony.blockWisePricing!.length > 1) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 4,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                ...colony.blockWisePricing!.entries.map(
                  (e) => Text(
                    '${prettyBlockLabel(e.key)} ₹${e.value.toStringAsFixed(0)}',
                    style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Colors.grey.shade700),
                  ),
                ),
                Text(l10n.perBlockSqftLabel, style: TextStyle(fontSize: 9, color: Colors.grey.shade500)),
              ],
            ),
          ],
          const SizedBox(height: 16),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(l10n.soldOfTotal(colony.soldPlots, colony.totalPlots), style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
                  Text(
                    '${colony.progressPercentage.toStringAsFixed(1)}%',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: AppTheme.primaryColor),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              ClipRRect(
                borderRadius: BorderRadius.circular(4),
                child: LinearProgressIndicator(
                  value: colony.progressPercentage / 100,
                  backgroundColor: Colors.grey.shade200,
                  valueColor: AlwaysStoppedAnimation<Color>(
                    colony.isSoldOut ? AppTheme.errorColor : AppTheme.successColor,
                  ),
                  minHeight: 6,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: () => context.push('/colony-detail/${colony.id}'),
              child: Text(l10n.viewDetails),
            ),
          ),
        ],
      ),
    );
  }
}
