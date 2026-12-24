import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/utils/parse_helpers.dart';

class MapViewPage extends StatefulWidget {
  const MapViewPage({super.key});

  @override
  State<MapViewPage> createState() => _MapViewPageState();
}

class _MapViewPageState extends State<MapViewPage> {
  List<Map<String, dynamic>> _colonies = [];
  bool _loading = true;
  String? _selectedColonyId;
  String _filter = 'all';
  bool _showList = false;

  @override
  void initState() {
    super.initState();
    _loadColonies();
  }

  Future<void> _loadColonies() async {
    try {
      AppConstants.initBaseUrl();
      final url = '${AppConstants.baseUrl}/api/v2/mobile/colonies';
      final resp = await http
          .get(Uri.parse(url))
          .timeout(const Duration(seconds: 10));
      if (resp.statusCode == 200) {
        final data = jsonDecode(resp.body);
        if (data['success'] == true && data['data'] is List) {
          final colonies = List<Map<String, dynamic>>.from(
            data['data'] as List,
          );
          setState(() {
            _colonies = colonies.map((c) {
              final int plots = c['total_plots'] is int
                  ? parseInt(c['total_plots'])
                  : int.tryParse('${c['total_plots']}') ?? 0;
              final int available = c['available_plots'] is int
                  ? parseInt(c['available_plots'])
                  : int.tryParse('${c['available_plots']}') ?? 0;
              final double price = c['starting_price'] is double
                  ? parseDouble(c['starting_price'])
                  : double.tryParse('${c['starting_price']}') ?? 0;
              return {
                'id': (c['id'] ?? '').toString(),
                'name': c['name'] ?? '',
                'location': c['district_name'] ?? '',
                'plots': plots,
                'available_plots': available,
                'price': price > 0
                    ? '₹${(price / 100000).toStringAsFixed(1)}L+'
                    : 'Contact',
                'status': c['is_active'] == true ? 'active' : 'upcoming',
                'featured': c['is_featured'] == true,
                'image_url': c['image_url'],
                'lat': double.tryParse('${c['latitude'] ?? ''}'),
                'lng': double.tryParse('${c['longitude'] ?? ''}'),
              };
            }).toList();
            _loading = false;
          });
          return;
        }
      }
    } catch (_) {}
    // Fallback: honest empty state (no fake colonies on the map)
    setState(() {
      _colonies = [];
      _loading = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final filteredColonies = _filter == 'all'
        ? _colonies
        : _colonies.where((c) => c['status'] == _filter).toList();

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.mapTitle),
        backgroundColor: Colors.blue.shade700,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            icon: Icon(_showList ? Icons.map : Icons.list),
            tooltip: _showList ? l10n.mapShowMapView : l10n.mapShowListView,
            onPressed: () => setState(() => _showList = !_showList),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _showList
          ? _buildListView(filteredColonies, l10n)
          : _buildMapView(filteredColonies, l10n),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _showFilterSheet(l10n),
        icon: const Icon(Icons.filter_list),
        label: Text(l10n.mapFilter),
        backgroundColor: Colors.blue.shade700,
        foregroundColor: Colors.white,
      ),
    );
  }

  Widget _buildMapView(List<Map<String, dynamic>> colonies, AppLocalizations l10n) {
    // Markers are positioned from each colony's real latitude/longitude
    // (scaled into the canvas). Colonies without recorded coordinates
    // are not plotted — they remain available in the list view.
    final withCoords = colonies
        .where((c) => c['lat'] != null && c['lng'] != null)
        .toList();
    return LayoutBuilder(
      builder: (context, constraints) {
        final size = Size(constraints.maxWidth, constraints.maxHeight);
        return Stack(
          children: [
            Container(
              color: Colors.grey.shade200,
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.map, size: 120, color: Colors.grey.shade400),
                    const SizedBox(height: 24),
                    Text(
                      l10n.mapColonyLocations,
                      style: TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.bold,
                        color: Colors.grey.shade600,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      withCoords.isEmpty
                          ? l10n.mapNoCoordinates
                          : l10n.mapColoniesOnMap(withCoords.length, colonies.length),
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.grey.shade500),
                    ),
                    const SizedBox(height: 32),
                    ElevatedButton.icon(
                      onPressed: () => setState(() => _showList = true),
                      icon: const Icon(Icons.list),
                      label: Text(l10n.mapShowListView),
                    ),
                  ],
                ),
              ),
            ),
            ..._buildGeoMarkers(withCoords, size),
            if (_selectedColonyId != null)
              Positioned(
                bottom: 80,
                left: 16,
                right: 16,
                child: _buildSelectedColonyCard(colonies, l10n),
              ),
          ],
        );
      },
    );
  }

  List<Widget> _buildGeoMarkers(
      List<Map<String, dynamic>> colonies, Size size) {
    if (colonies.isEmpty) return const [];
    double minLat = double.infinity, maxLat = double.negativeInfinity;
    double minLng = double.infinity, maxLng = double.negativeInfinity;
    for (final c in colonies) {
      final lat = parseDouble(c['lat']);
      final lng = parseDouble(c['lng']);
      if (lat < minLat) minLat = lat;
      if (lat > maxLat) maxLat = lat;
      if (lng < minLng) minLng = lng;
      if (lng > maxLng) maxLng = lng;
    }
    final spanLat = (maxLat - minLat).abs() < 0.0001 ? 0.0001 : (maxLat - minLat).abs();
    final spanLng = (maxLng - minLng).abs() < 0.0001 ? 0.0001 : (maxLng - minLng).abs();
    return colonies.map((colony) {
      final lat = parseDouble(colony['lat']);
      final lng = parseDouble(colony['lng']);
      final isSelected = _selectedColonyId == (colony['id'] as String);
      // Longitude -> x (west..east), latitude -> y (north up).
      final x = 16 +
          ((lng - minLng) / spanLng) * (size.width - 130).clamp(10.0, double.infinity);
      final y = 16 +
          (1 - (lat - minLat) / spanLat) *
              (size.height - 260).clamp(10.0, double.infinity);
      return Positioned(
        left: x.clamp(8.0, size.width - 120),
        top: y.clamp(8.0, size.height - 190),
        child: GestureDetector(
          onTap: () =>
              setState(() => _selectedColonyId = colony['id'] as String),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            transform: isSelected
                ? (Matrix4.identity()..scaleByDouble(1.2, 1.2, 1.2, 1.0))
                : Matrix4.identity(),
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: isSelected ? Colors.blue.shade700 : Colors.white,
                    borderRadius: BorderRadius.circular(8),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.2),
                        blurRadius: 4,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Text(
                    colony['name'] as String,
                    style: TextStyle(
                      color: isSelected ? Colors.white : Colors.black,
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                Icon(
                  Icons.location_on,
                  size: 40,
                  color: isSelected ? Colors.blue.shade700 : Colors.red,
                ),
              ],
            ),
          ),
        ),
      );
    }).toList();
  }

  String _displayPrice(String raw, AppLocalizations l10n) => raw == 'Contact' ? l10n.mapContactPrice : raw;

  Widget _buildSelectedColonyCard(List<Map<String, dynamic>> colonies, AppLocalizations l10n) {
    final colony = colonies.firstWhere(
      (c) => (c['id'] as String) == _selectedColonyId,
      orElse: () => colonies.first,
    );

    return Card(
      elevation: 8,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 80,
                  height: 80,
                  decoration: BoxDecoration(
                    color: Colors.blue.shade100,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(
                    Icons.location_city,
                    size: 40,
                    color: Colors.blue.shade700,
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        colony['name'] as String,
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Row(
                        children: [
                          Icon(
                            Icons.location_on,
                            size: 14,
                            color: Colors.grey.shade600,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            colony['location'] as String,
                            style: TextStyle(color: Colors.grey.shade600),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        _displayPrice((colony['price'] ?? '').toString(), l10n),
                        style: TextStyle(
                          fontWeight: FontWeight.bold,
                          color: Colors.green.shade700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: () =>
                        context.push('/colony-detail/${colony['id']}'),
                    icon: const Icon(Icons.visibility, size: 18),
                    label: Text(l10n.mapViewDetails),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.blue.shade700,
                      foregroundColor: Colors.white,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      final name = '${colony['name'] ?? ''}';
                      final location = '${colony['location'] ?? ''}';
                      final lat = colony['lat'];
                      final lng = colony['lng'];
                      final query = (lat != null && lng != null)
                          ? '$lat,$lng'
                          : Uri.encodeComponent('$name $location Gorakhpur');
                      final url =
                          'https://www.google.com/maps/search/?api=1&query=$query';
                      final uri = Uri.parse(url);
                      if (await canLaunchUrl(uri)) {
                        await launchUrl(
                          uri,
                          mode: LaunchMode.externalApplication,
                        );
                      }
                    },
                    icon: const Icon(Icons.directions, size: 18),
                    label: Text(l10n.mapDirections),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildListView(List<Map<String, dynamic>> colonies, AppLocalizations l10n) {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: colonies.length,
      itemBuilder: (context, index) {
        final colony = colonies[index];
        return Card(
          margin: const EdgeInsets.only(bottom: 12),
          child: InkWell(
            onTap: () {
              setState(() {
                _selectedColonyId = colony['id'] as String?;
                _showList = false;
              });
            },
            borderRadius: BorderRadius.circular(12),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Container(
                    width: 80,
                    height: 80,
                    decoration: BoxDecoration(
                      color: Colors.blue.shade100,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(
                      Icons.location_city,
                      size: 40,
                      color: Colors.blue.shade700,
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          colony['name'] as String,
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Row(
                          children: [
                            Icon(
                              Icons.location_on,
                              size: 14,
                              color: Colors.grey.shade600,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              colony['location'] as String,
                              style: TextStyle(
                                fontSize: 13,
                                color: Colors.grey.shade600,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: Colors.green.shade100,
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Text(
                                _displayPrice((colony['price'] ?? '').toString(), l10n),
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: Colors.green.shade700,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              l10n.mapPlotsCount((colony['plots'] as num?)?.toInt() ?? 0),
                              style: TextStyle(
                                fontSize: 12,
                                color: Colors.grey.shade600,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Icon(Icons.chevron_right, color: Colors.grey.shade400),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  void _showFilterSheet(AppLocalizations l10n) {
    showModalBottomSheet(
      context: context,
      builder: (context) => Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.mapFilterColonies,
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),
            ListTile(
              leading: const Icon(Icons.all_inclusive),
              title: Text(l10n.mapAllColonies),
              trailing: _filter == 'all' ? const Icon(Icons.check) : null,
              onTap: () {
                setState(() => _filter = 'all');
                Navigator.pop(context);
              },
            ),
            ListTile(
              leading: const Icon(Icons.check_circle, color: Colors.green),
              title: Text(l10n.mapActiveProjects),
              trailing: _filter == 'active' ? const Icon(Icons.check) : null,
              onTap: () {
                setState(() => _filter = 'active');
                Navigator.pop(context);
              },
            ),
            ListTile(
              leading: const Icon(Icons.upcoming, color: Colors.orange),
              title: Text(l10n.mapUpcomingProjects),
              trailing: _filter == 'upcoming' ? const Icon(Icons.check) : null,
              onTap: () {
                setState(() => _filter = 'upcoming');
                Navigator.pop(context);
              },
            ),
          ],
        ),
      ),
    );
  }

}
