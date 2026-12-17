import 'package:flutter/material.dart';

/// Amenity name -> icon. Buyers skim icons faster than labels
/// (owner: "bhut log padh nhi payenge par image samjh jayenge").
/// Matching is case-insensitive substring, so "Kids Park",
/// "Park & Green Spaces" and "Temple Zone" all resolve sensibly.
IconData amenityIcon(String name) {
  final n = name.toLowerCase();
  if (n.contains('park') && (n.contains('kid') || n.contains('child') || n.contains('play'))) {
    return Icons.child_care;
  }
  if (n.contains('park') || n.contains('garden') || n.contains('green')) {
    return Icons.park_outlined;
  }
  if (n.contains('temple') || n.contains('spiritual') || n.contains('meditation')) {
    return Icons.self_improvement;
  }
  if (n.contains('hospital') || n.contains('medical') || n.contains('clinic')) {
    return Icons.local_hospital_outlined;
  }
  if (n.contains('school') || n.contains('education')) return Icons.school_outlined;
  if (n.contains('security') || n.contains('guard') || n.contains('cctv')) {
    return Icons.shield_outlined;
  }
  if (n.contains('gated')) return Icons.door_front_door_outlined;
  if (n.contains('road')) return Icons.add_road;
  if (n.contains('drain')) return Icons.water_outlined;
  if (n.contains('light')) return Icons.lightbulb_outline;
  if (n.contains('water') || n.contains('bore')) return Icons.water_drop_outlined;
  if (n.contains('power') || n.contains('electric') || n.contains('solar')) {
    return Icons.bolt_outlined;
  }
  if (n.contains('wifi') || n.contains('internet')) return Icons.wifi;
  if (n.contains('parking')) return Icons.local_parking;
  if (n.contains('pool') || n.contains('swim')) return Icons.pool;
  if (n.contains('gym') || n.contains('fitness')) return Icons.fitness_center;
  if (n.contains('club') || n.contains('community') || n.contains('hall')) {
    return Icons.meeting_room_outlined;
  }
  if (n.contains('commercial') || n.contains('market') || n.contains('shop')) {
    return Icons.storefront_outlined;
  }
  if (n.contains('fire')) return Icons.local_fire_department_outlined;
  if (n.contains('lift') || n.contains('elevator')) return Icons.elevator_outlined;
  return Icons.check_circle_outline;
}

/// Compact amenity pill with an icon + the original label.
class AmenityChip extends StatelessWidget {
  const AmenityChip({super.key, required this.name, this.compact = false});

  final String name;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    const color = Color(0xFF166534);
    return Container(
      padding: EdgeInsets.symmetric(
        horizontal: compact ? 8 : 12,
        vertical: compact ? 4 : 8,
      ),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(compact ? 12 : 24),
        border: Border.all(color: color.withValues(alpha: 0.25)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(amenityIcon(name), size: compact ? 13 : 18, color: color),
          SizedBox(width: compact ? 4 : 8),
          Flexible(
            child: Text(
              name,
              style: TextStyle(
                fontSize: compact ? 10 : 13,
                fontWeight: FontWeight.w600,
                color: const Color(0xFF0B194C),
              ),
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}
