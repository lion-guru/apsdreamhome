<?php

namespace App\Services\AI;

use App\Core\Database\Database;

/**
 * Deterministic live-DB answers shared by every AI chat surface (web
 * SmartAIController + mobile AIAgentApiController): specific-plot price,
 * colony availability counts, colony starting rates, and honest RERA
 * pointers. These facts must come from DB, never from the RAG corpus or
 * an LLM — corpus answers went stale after repricing (B-block quoted
 * Rs.1500 after the Rs.1250 fix).
 */
class LivePlotFacts
{
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Plot/colony live facts. Returns null when the message is not one of
     * those intents (the normal pipeline then handles it).
     */
    public function answer(string $message, int $tid): ?string
    {
        // 1) Specific plot lookup: "B-28", "RN-C-002" style references.
        if (preg_match('/\b(RN-[A-Z]-\d{2,4}|[A-Z]-\d{1,3})\b/i', $message, $m) === 1
            && preg_match('/plot|rate|price|kimat|cost|block/i', $message) === 1) {
            $plotNo = strtoupper(trim($m[1]));
            $sql = "SELECT p.plot_number, p.block, p.area_sqft, p.dimension_label, p.total_price, p.price_per_sqft, p.status, c.name AS colony_name
                    FROM plots p JOIN colonies c ON c.id = p.colony_id AND c.is_active = 1
                    WHERE p.plot_number = ? AND p.is_active = 1";
            $params = [$plotNo];
            if ($tid > 1) {
                $sql .= " AND p.tenant_id = ?";
                $params[] = $tid;
            }
            $sql .= " LIMIT 1";
            $row = $this->db->fetchRow($sql, $params);
            if ($row) {
                $rate = (float) ($row['price_per_sqft'] ?? 0);
                $total = (float) ($row['total_price'] ?? 0);
                $area = (float) ($row['area_sqft'] ?? 0);
                if ($rate <= 0 && $area > 0 && $total > 0) {
                    $rate = $total / $area;
                }
                $dims = trim((string) ($row['dimension_label'] ?? ''));
                if ($dims === '') {
                    $dims = 'Block ' . (string) ($row['block'] ?? '');
                }
                return $row['colony_name'] . ' me Plot ' . $row['plot_number'] . ' (' . $dims . ', ' . number_format($area) . ' sq.ft.) ka current rate Rs.' . number_format($rate) . '/sq.ft. hai, total price Rs.' . number_format($total) . '. Status: ' . $row['status'] . '.';
            }
            return 'Ye plot number ' . $plotNo . ' current listings me nahi mila. Sahi plot number batayein ya colony ka naam batayein, main available plots dikha sakta hoon.';
        }

        // Colony-scoped intents need a named active colony (longest name
        // first so "Suryoday Colony" wins over shorter overlaps).
        $colonies = $this->db->fetchAll(
            "SELECT id, name, starting_price FROM colonies WHERE is_active = 1" . ($tid > 1 ? " AND tenant_id = ?" : "") . " ORDER BY LENGTH(name) DESC",
            $tid > 1 ? [$tid] : []
        ) ?: [];
        $matchedColony = null;
        foreach ($colonies as $cRow) {
            if (stripos($message, (string) $cRow['name']) !== false) {
                $matchedColony = $cRow;
                break;
            }
        }
        if (!$matchedColony) {
            return null;
        }
        $cid = (int) $matchedColony['id'];

        // 2) Availability count.
        if (preg_match('/available|khali|kitne|how many|count|bache/i', $message) === 1) {
            $cntSql = "SELECT COUNT(*) AS c FROM plots WHERE colony_id = ? AND is_active = 1 AND status = 'available'" . ($tid > 1 ? " AND tenant_id = ?" : "");
            $cntParams = $tid > 1 ? [$cid, $tid] : [$cid];
            $avail = (int) ($this->db->fetchRow($cntSql, $cntParams)['c'] ?? 0);
            return $matchedColony['name'] . ' me abhi ' . $avail . ' plots available hain. Kisi specific plot ka rate jaanna hai to plot number batayein, ya main site visit book karne me help karoon?';
        }

        // 3) Colony starting rate.
        if (preg_match('/rate|price|kimat|cost|shuru/i', $message) === 1) {
            $startRate = (float) ($matchedColony['starting_price'] ?? 0);
            if ($startRate > 0) {
                return $matchedColony['name'] . ' me plots Rs.' . number_format($startRate) . '/sq.ft. se shuru hote hain. Exact rate plot-wise alag hota hai — specific plot number batayein to uska current rate bata dunga.';
            }
        }

        return null;
    }

    /**
     * Honest RERA answer for rera/legal-status questions: a real recorded
     * number from DB when one exists, otherwise a verify pointer — never
     * an invented number. Returns null when the message is not about RERA.
     */
    public function reraAnswer(string $message): ?string
    {
        if (stripos($message, 'rera') === false) {
            return null;
        }
        $reraText = 'Colony-wise RERA status up-rera.in par verify karein ya legal desk (+91 70074 44842) se certificate maangein. RERA number hum guess nahi karte — verified number colony page par hi dikhta hai.';
        try {
            $activeColonies = $this->db->fetchAll("SELECT id, name, rera_number FROM colonies WHERE is_active = 1") ?: [];
            $matchedRera = null;
            foreach ($activeColonies as $cRow) {
                if (stripos($message, (string) $cRow['name']) !== false) {
                    $matchedRera = $cRow;
                    break;
                }
            }
            $reraNum = $matchedRera ? trim((string) ($matchedRera['rera_number'] ?? '')) : '';
            if ($matchedRera && $reraNum !== '' && stripos($reraNum, 'PENDING') === false) {
                $reraText = $matchedRera['name'] . ' ka RERA number: ' . $reraNum . ' hai. Verify karein: up-rera.in';
            } elseif ($matchedRera) {
                $reraText = $matchedRera['name'] . ' ka RERA number abhi public record par verified nahi hai (status pending hai). Verification ke liye up-rera.in par check karein ya legal desk (+91 70074 44842) se certificate maangein.';
            }
        } catch (\Throwable $e) {
            error_log('LivePlotFacts RERA error: ' . $e->getMessage());
        }
        return $reraText;
    }
}
